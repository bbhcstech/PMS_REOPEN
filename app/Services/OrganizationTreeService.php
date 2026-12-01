<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Shared service for fetching active Employee section records and building
 * a cycle-safe, company-isolated, designation-aware hierarchical organization tree.
 */
class OrganizationTreeService
{
    public function fetchEmployees(?User $viewer, ?int $selectedCompanyId = null): Collection
    {
        return $this->employeeQuery($viewer, $selectedCompanyId)->with([
            'company',
            'employeeDetail.designation' => fn ($designation) => $designation->withoutGlobalScope('designation_company')->with('addedBy:id,company_id'),
            'employeeDetail.department.parent',
            'employeeDetail.reportingTo:id,name,company_id',
        ])->orderBy('users.id')->get();
    }

    private function employeeQuery(?User $viewer, ?int $selectedCompanyId): Builder
    {
        $platformAdmin = TenantScope::isPlatformAdmin();
        abort_unless($viewer || $platformAdmin, 403);

        if ($selectedCompanyId === null) {
            $selectedCompanyId = TenantScope::companyFilter(null);
        } elseif (! $platformAdmin && $viewer?->normalizedRole() !== 'superadmin') {
            abort_unless($viewer?->company_id, 403);
            abort_if($selectedCompanyId !== (int) $viewer->company_id, 403);
            $selectedCompanyId = (int) $viewer->company_id;
        }

        $isAdminOrHr = $platformAdmin || in_array($viewer?->normalizedRole(), ['admin', 'superadmin', 'administrator', 'hr'], true);

        $query = User::where(function ($staff) {
                $staff->whereIn('role', ['employee', 'hr', 'manager', 'developer', 'dev'])
                    ->orWhere(function ($leaders) {
                        $leaders->whereIn('role', ['admin', 'administrator'])
                            ->where(function ($adminMatch) {
                                $adminMatch->whereHas('employeeDetail')
                                    ->orWhereExists(function ($sub) {
                                        $sub->select(\Illuminate\Support\Facades\DB::raw(1))
                                            ->from('employee_details')
                                            ->whereColumn('employee_details.reporting_to', 'users.id');
                                    });
                            });
                    });
            })
            ->whereNull('archived_at');

        if ($selectedCompanyId) {
            $query->where('users.company_id', $selectedCompanyId);
        } elseif ($viewer?->company_id && ! $platformAdmin) {
            $query->where('users.company_id', $viewer->company_id);
        }

        if ($viewer && ! $isAdminOrHr) {
            $query->whereIn('users.id', $viewer->visibleEmployeeIds());
        }

        // Keep parity with Employee section: exclude inactive, notice, and probation records using a single schema lookup.
        $connection = $query->getModel()->getConnectionName() ?: config('database.default');
        $detailColumns = array_flip(Schema::connection($connection)->getColumnListing('employee_details'));

        if (isset($detailColumns['status']) || isset($detailColumns['notice_end_date']) || isset($detailColumns['probation_end_date'])) {
            $query->whereDoesntHave('employeeDetail', function ($q) use ($detailColumns) {
                $q->where(function ($sub) use ($detailColumns) {
                    if (isset($detailColumns['status'])) {
                        $sub->whereIn('status', ['notice', 'probation', 'inactive', 'Inactive']);
                    }
                    if (isset($detailColumns['notice_end_date'])) {
                        $sub->orWhereNotNull('notice_end_date');
                    }
                    if (isset($detailColumns['probation_end_date'])) {
                        $sub->orWhereNotNull('probation_end_date');
                    }
                });
            });
        }

        return $query;
    }

    public function buildProfile(?User $viewer, ?int $selectedCompanyId, int $employeeId): array
    {
        $employee = $this->employeeQuery($viewer, $selectedCompanyId)->with('employeeDetail')->findOrFail($employeeId);
        $detail = $employee->employeeDetail;
        $sections = [
            'Work profile' => [
                'Business address' => $detail?->business_address,
                'Language' => $detail?->language,
                'About' => $detail?->directory_about ?: $detail?->about,
            ],
        ];

        if (TenantScope::isPlatformAdmin() || ($viewer && ((int) $viewer->id === (int) $employee->id || in_array($viewer->normalizedRole(), ['admin', 'hr'], true)))) {
            $sections['Personal information'] = [
                'Date of birth' => $detail?->dob?->format('d M Y'),
                'Marital status' => $detail?->marital_status,
            ];
            $sections['Account and employment record'] = [
                'Hourly rate' => $detail?->hourly_rate,
                'Login allowed' => $detail?->login_allowed === null ? null : ($detail->login_allowed ? 'Yes' : 'No'),
                'Email notifications' => $detail?->email_notifications === null ? null : ($detail->email_notifications ? 'Enabled' : 'Disabled'),
                'Profile created' => $employee->created_at?->format('d M Y, h:i A'),
                'Profile updated' => $employee->updated_at?->format('d M Y, h:i A'),
            ];
        }

        return ['id' => (int) $employee->id, 'sections' => $sections];
    }

    public function buildPayload(?User $viewer, ?int $selectedCompanyId = null): array
    {
        $employees = $this->fetchEmployees($viewer, $selectedCompanyId);
        $nodes = $this->buildNodes($employees);

        $resolvedCompanyId = $selectedCompanyId ?: $viewer?->company_id;
        $company = $employees->first(fn ($emp) => $emp->company && (! $resolvedCompanyId || (int) $emp->company_id === (int) $resolvedCompanyId))?->company
            ?? ($resolvedCompanyId ? Company::find($resolvedCompanyId) : $viewer?->company);

        return [
            'company' => [
                'name' => $company?->display_name ?: ($company?->name ?? 'Organization'),
                'logo' => $company?->logo ? asset($company->logo) : null,
            ],
            'nodes' => array_values($nodes),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Build flat node records with resolved parent IDs, company/level isolation, and direct/total counts.
     */
    public function buildNodes(iterable $employees): array
    {
        $nodes = [];
        $topAuthority = [];

        foreach ($employees as $employee) {
            $detail = $employee->employeeDetail;
            $designation = $detail?->designation;
            $department = $detail?->department;
            $companyId = (int) $employee->company_id;
            if ($designation && $companyId && (int) ($designation->company_id ?? $designation->addedBy?->company_id) !== $companyId) {
                $designation = null;
            }
            $level = filter_var($designation?->level, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            $joining = $detail?->joining_date ? Carbon::parse($detail->joining_date) : null;
            $manager = $detail?->reportingTo;
            $nodeId = (int) $employee->id;
            $resolvedLevel = $level === false ? null : $level;
            $topAuthority[$nodeId] = in_array($employee->normalizedRole(), ['admin', 'administrator', 'superadmin'], true)
                && $resolvedLevel === null;

            $nodes[$nodeId] = [
                'id' => $nodeId,
                'parent' => null,
                'placement' => 'root',
                'name' => (string) $employee->name,
                'email' => (string) $employee->email,
                'photo' => ! empty($employee->profile_image) ? asset($employee->profile_image) : null,
                'initials' => strtoupper(mb_substr(trim((string) $employee->name) ?: 'E', 0, 2)),
                'employee_code' => $detail?->employee_id,
                'designation_id' => $designation?->id ? (int) $designation->id : null,
                'designation' => $designation?->name,
                'level' => $resolvedLevel,
                'department_id' => $department?->id ? (int) $department->id : null,
                'department' => $department?->name ?: null,
                'parent_department_id' => $department?->parent_dpt_id
                    ? (int) $department->parent_dpt_id
                    : ($detail?->parent_dpt_id ? (int) $detail->parent_dpt_id : null),
                'parent_department' => $department?->parent?->dpt_name ?: null,
                'role' => ucfirst((string) ($employee->role ?? 'employee')),
                'status' => $detail?->status ?: 'Active',
                'mobile' => $detail?->mobile,
                'gender' => $detail?->gender ? ucfirst((string) $detail->gender) : null,
                'country' => $detail?->country,
                'address' => $detail?->address,
                'employment_type' => $detail?->employment_type
                    ? ucwords(str_replace(['_', '-'], ' ', (string) $detail->employment_type))
                    : null,
                'joining_date' => $joining?->format('d M Y'),
                'tenure' => $joining ? $this->formatTenure($joining) : null,
                'skills' => $detail?->skills,
                'company' => $employee->company?->name,
                'company_id' => $companyId,
                'reporting_to_id' => $detail?->reporting_to ? (int) $detail->reporting_to : null,
                'reporting_to_name' => $manager && (int) $manager->company_id === $companyId ? $manager->name : null,
                'show_url' => route('employees.show', $employee->id),
                'edit_url' => route('employees.edit', $employee->id),
                'directs' => 0,
                'total' => 0,
            ];
        }

        $ordered = array_values($nodes);
        usort($ordered, fn ($a, $b) => [$a['level'] ?? -1, $a['id']] <=> [$b['level'] ?? -1, $b['id']]);
        $groups = [];
        foreach ($ordered as $node) {
            if ($node['level'] !== null) {
                foreach ($this->treeGroups($node) as $key) {
                    $groups[$key][] = $node;
                }
            }
        }

        foreach ($ordered as $node) {
            $id = $node['id'];
            $managerId = $node['reporting_to_id'];
            $manager = $nodes[$managerId] ?? null;
            $eligibleManagerLevel = $manager && $manager['company_id'] === $node['company_id'] && (
                ! empty($topAuthority[$managerId])
                || (($manager['level'] ?? -1) >= ($node['level'] ?? -1))
            );
            if ($eligibleManagerLevel && ! $this->hasReportingCycle($id, $nodes)) {
                $nodes[$id]['parent'] = $managerId;
                $nodes[$id]['placement'] = 'reporting';
                continue;
            }
            if (! empty($topAuthority[$id])) {
                $nodes[$id]['parent'] = null;
                $nodes[$id]['placement'] = 'root';
                continue;
            }
            $superior = $this->closestSuperior($node, $groups);
            if ($superior) {
                $nodes[$id]['parent'] = $superior;
                $nodes[$id]['placement'] = 'level';
            }
        }

        // Break any residual mixed reporting/level cycle so the hierarchy is always a valid forest with at least one root.
        foreach (array_keys($nodes) as $id) {
            $seen = [$id => true];
            $cursor = $nodes[$id]['parent'];
            while ($cursor !== null && isset($nodes[$cursor])) {
                if (isset($seen[$cursor])) {
                    $nodes[$id]['parent'] = null;
                    $nodes[$id]['placement'] = 'root';
                    break;
                }
                $seen[$cursor] = true;
                $cursor = $nodes[$cursor]['parent'];
            }
        }

        // Accumulate direct and total branch counts safely for both cross-level and same-level reporting chains.
        foreach (array_keys($nodes) as $id) {
            $parent = $nodes[$id]['parent'];
            if ($parent !== null && isset($nodes[$parent])) {
                $nodes[$parent]['directs']++;
            }
            $seen = [$id => true];
            $cursor = $parent;
            while ($cursor !== null && isset($nodes[$cursor]) && ! isset($seen[$cursor])) {
                $seen[$cursor] = true;
                $nodes[$cursor]['total']++;
                $cursor = $nodes[$cursor]['parent'];
            }
        }

        return $nodes;
    }

    private function hasReportingCycle(int $startId, array $nodes): bool
    {
        $seen = [$startId => true];
        $cursor = $nodes[$startId]['reporting_to_id'] ?? null;

        while ($cursor !== null && isset($nodes[$cursor])) {
            if (isset($seen[$cursor])) {
                return true;
            }
            $seen[$cursor] = true;
            $cursor = $nodes[$cursor]['reporting_to_id'] ?? null;
        }

        return false;
    }

    private function treeGroups(array $node): array
    {
        $company = (string) $node['company_id'];
        $keys = [];
        if ($node['department_id']) {
            $keys[] = $company . ':department:' . $node['department_id'];
        }
        if ($node['parent_department_id']) {
            $keys[] = $company . ':division:' . $node['parent_department_id'];
        }
        $keys[] = $company;

        return $keys;
    }

    /** Nearest employee one or more levels above within the same company (department, division, then company). */
    private function closestSuperior(array $node, array $groups): ?int
    {
        $level = $node['level'] ?? -1;
        foreach ($this->treeGroups($node) as $key) {
            $candidates = $groups[$key] ?? [];
            $start = 0;
            $end = count($candidates);
            while ($start < $end) {
                $middle = intdiv($start + $end, 2);
                if ($candidates[$middle]['level'] <= $level) {
                    $start = $middle + 1;
                } else {
                    $end = $middle;
                }
            }
            if (isset($candidates[$start])) {
                return $candidates[$start]['id'];
            }
        }

        return null;
    }

    private function formatTenure(Carbon $joining): string
    {
        if ($joining->isFuture()) {
            return 'Starts ' . $joining->format('d M Y');
        }
        $years = (int) $joining->diffInYears(now());
        $months = (int) $joining->copy()->addYears($years)->diffInMonths(now());
        if ($years > 0) {
            return $years . ' yr' . ($years === 1 ? '' : 's') . ($months ? ' ' . $months . ' mo' : '');
        }
        if ($months > 0) {
            return $months . ' mo' . ($months === 1 ? '' : 's');
        }
        $days = (int) $joining->diffInDays(now());

        return $days . ' day' . ($days === 1 ? '' : 's');
    }
}
