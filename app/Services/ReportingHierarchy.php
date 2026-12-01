<?php

namespace App\Services;

use App\Models\Designation;
use App\Models\EmployeeDetail;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ReportingHierarchy
{
    /**
     * Fetch all active company employees/authorities who can appear in "Reporting To",
     * eager-loading designation and level metadata.
     */
    public static function candidatesForCompany(int $companyId, ?int $excludeUserId = null): Collection
    {
        $conn = (new User)->getConnectionName() ?: config('database.default', 'tenant');
        $hasEmployeeDetails = Schema::connection($conn)->hasTable('employee_details');
        $hasDesignations = Schema::connection($conn)->hasTable('designations');

        $relations = [];
        if ($hasEmployeeDetails) {
            $relations[] = $hasDesignations ? 'employeeDetail.designation' : 'employeeDetail';
        }
        if (Schema::connection($conn)->hasTable('company_staff_roles')) {
            $relations[] = 'companyStaffRole';
        }

        $query = User::query()
            ->when(! empty($relations), fn ($q) => $q->with($relations))
            ->where('company_id', $companyId)
            ->whereRaw("LOWER(COALESCE(role, 'employee')) <> ?", ['client'])
            ->whereNull('archived_at');

        if ($excludeUserId) {
            $query->where('id', '!=', $excludeUserId);
        }

        return $query->orderBy('name')
            ->get()
            ->filter(fn (User $candidate) => $candidate->isWorkforceActive())
            ->sortBy(function (User $candidate) {
                $level = self::effectiveDesignationLevel($candidate);
                $rank = $level !== null
                    ? (100000 - $level)
                    : (self::isTopAuthorityWithoutLowerLevel($candidate) ? -1 : 999999);

                return [$rank, strtolower((string) $candidate->name)];
            })
            ->values();
    }

    /**
     * Resolve a user's numeric designation level (0 = lowest), or null if unset/unleveled.
     */
    public static function effectiveDesignationLevel(User $user): ?int
    {
        $conn = (new Designation)->getConnectionName() ?: config('database.default', 'tenant');
        if (! Schema::connection($conn)->hasTable('employee_details') || ! Schema::connection($conn)->hasTable('designations')) {
            return null;
        }

        $detail = $user->relationLoaded('employeeDetail') ? $user->employeeDetail : $user->employeeDetail()->first();
        if (! $detail || ! $detail->designation_id) {
            return null;
        }

        $designation = $detail->relationLoaded('designation')
            ? $detail->designation
            : Designation::whereKey($detail->designation_id)->first();

        if (! $designation || $designation->level === null || $designation->level === '') {
            return null;
        }

        if ($user->company_id && $designation->company_id && (int) $designation->company_id !== (int) $user->company_id) {
            return null;
        }

        return is_numeric($designation->level) ? (int) $designation->level : null;
    }

    public static function isTopAuthorityWithoutLowerLevel(User $user): bool
    {
        return in_array($user->normalizedRole(), ['admin', 'administrator', 'superadmin'], true)
            && self::effectiveDesignationLevel($user) === null;
    }

    /**
     * Determine whether $candidate can supervise an employee at $subordinateLevel.
     * Lower levels are discarded; same level and higher levels are eligible.
     */
    public static function isEligibleManager(User $candidate, ?int $subordinateLevel): bool
    {
        if ($subordinateLevel === null) {
            return true;
        }

        $candidateLevel = self::effectiveDesignationLevel($candidate);
        if ($candidateLevel !== null) {
            return $candidateLevel >= $subordinateLevel;
        }

        return self::isTopAuthorityWithoutLowerLevel($candidate);
    }

    /**
     * Format employee option label including employee ID, designation name, and designation level.
     */
    public static function formatOptionLabel(User $candidate): string
    {
        $detail = $candidate->relationLoaded('employeeDetail') ? $candidate->employeeDetail : null;
        $designation = $detail?->designation;
        $empCode = trim((string) ($detail?->employee_id ?? ''));
        $level = self::effectiveDesignationLevel($candidate);

        $namePart = $empCode !== '' ? "{$candidate->name} ({$empCode})" : (string) $candidate->name;

        if ($designation) {
            $levelLabel = $level !== null ? "Level {$level}" : 'No Level';
            return "{$namePart} — {$designation->name} ({$levelLabel})";
        }

        $roleLabel = $candidate->companyStaffRole?->name
            ?? ucfirst((string) ($candidate->role ?: 'Employee'));

        $levelLabel = self::isTopAuthorityWithoutLowerLevel($candidate) ? 'Top Authority' : 'No Level';

        return "{$namePart} — {$roleLabel} ({$levelLabel})";
    }

    /**
     * Server-side validation guaranteeing Reporting To is a higher authority and cycle-free.
     */
    public static function validateManagerSelection(
        int $companyId,
        ?int $managerId,
        ?int $subordinateLevel,
        ?int $targetUserId = null
    ): void {
        if (! $managerId) {
            return;
        }

        if ($targetUserId && $managerId === $targetUserId) {
            throw ValidationException::withMessages([
                'reporting_to' => 'Employee cannot report to themselves.',
            ]);
        }

        $manager = User::with('employeeDetail.designation')
            ->where('company_id', $companyId)
            ->whereNull('archived_at')
            ->find($managerId);

        if (! $manager || $manager->normalizedRole() === 'client' || ! $manager->isWorkforceActive()) {
            throw ValidationException::withMessages([
                'reporting_to' => 'Selected Reporting To authority is invalid or inactive.',
            ]);
        }

        if ($targetUserId && self::createsCycle($targetUserId, $managerId)) {
            throw ValidationException::withMessages([
                'reporting_to' => 'Cannot set reporting manager to a subordinate (would create a cycle).',
            ]);
        }

        if ($subordinateLevel !== null && ! self::isEligibleManager($manager, $subordinateLevel)) {
            $managerLevel = self::effectiveDesignationLevel($manager);
            $msg = $managerLevel !== null
                ? "Lower-level employee (Level {$managerLevel}) cannot be assigned as Reporting To for a Level {$subordinateLevel} designation. Please select the same or a higher level."
                : "Selected employee has no higher or equal designation level for Level {$subordinateLevel}.";

            throw ValidationException::withMessages(['reporting_to' => $msg]);
        }
    }

    private static function createsCycle(int $employeeId, int $managerId): bool
    {
        $visited = [$employeeId => true];
        $current = $managerId;

        while ($current) {
            if (isset($visited[$current])) {
                return true;
            }
            $visited[$current] = true;

            $ed = EmployeeDetail::where('user_id', $current)->first();
            $current = ($ed && ! empty($ed->reporting_to)) ? (int) $ed->reporting_to : 0;
        }

        return false;
    }
}
