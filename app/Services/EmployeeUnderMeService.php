<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Builds the scoped reporting subtree, designation-levelwise hierarchy,
 * and associated project metrics for the Employee Under me workspace section.
 */
class EmployeeUnderMeService
{
    public function canAccess(?User $actor): bool
    {
        if (! $actor || ! $actor->company_id) {
            return false;
        }

        return ! TenantScope::isPlatformAdmin()
            && ! WorkforceAccess::isHr($actor)
            && $actor->normalizedRole() !== 'client'
            && ! $actor->archived_at
            && $actor->is_active !== false
            && $actor->login_allowed !== false;
    }

    public function eligibleStaffQuery(User $actor): Builder
    {
        $conn = 'tenant';
        $hasStaffRoleCol = Schema::connection($conn)->hasColumn('users', 'company_staff_role_id');

        $query = User::where('company_id', $actor->company_id)
            ->where('id', '!=', $actor->id)
            ->whereRaw("LOWER(COALESCE(role, '')) NOT IN (?, ?)", ['hr', 'client'])
            ->where(fn ($q) => $q->where('is_active', true)->orWhereNull('is_active'));

        if ($hasStaffRoleCol) {
            $query->where(fn ($q) => $q->whereNotNull('company_staff_role_id')
                ->orWhereRaw("LOWER(COALESCE(role, '')) NOT IN (?, ?, ?)", ['admin', 'administrator', 'superadmin']));
        } else {
            $query->whereRaw("LOWER(COALESCE(role, '')) NOT IN (?, ?, ?)", ['admin', 'administrator', 'superadmin']);
        }

        if (Schema::connection($conn)->hasColumn('users', 'archived_at')) {
            $query->whereNull('archived_at');
        }

        return $query;
    }

    public function directSubordinatesQuery(User $actor): Builder
    {
        return $this->eligibleStaffQuery($actor)
            ->whereHas('employeeDetail', fn ($detail) => $detail->where('reporting_to', $actor->id));
    }

    /**
     * Resolve the actor's reporting subtree (direct + indirect subordinates), sorted
     * designation-levelwise (highest level first, then name ascending).
     *
     * @return array{employees: Collection<int, User>, directIds: array<int, int>}
     */
    public function subtreeForActor(User $actor): array
    {
        $hasParentDept = Schema::connection('tenant')->hasColumn('departments', 'parent_dpt_id');
        $hasDetailParentDept = Schema::connection('tenant')->hasColumn('employee_details', 'parent_dpt_id');
        $relations = [
            'employeeDetail.designation' => fn ($designation) => $designation->withoutGlobalScope('designation_company'),
            $hasParentDept ? 'employeeDetail.department.parent' : 'employeeDetail.department',
            'employeeDetail.reportingTo:id,name,company_id',
        ];
        if ($hasDetailParentDept) {
            $relations[] = 'employeeDetail.parentDepartment';
        }

        $allEligible = $this->eligibleStaffQuery($actor)
            ->whereHas('employeeDetail', fn ($detail) => $detail->whereNotNull('reporting_to'))
            ->with($relations)
            ->get();

        $byManager = [];
        foreach ($allEligible as $member) {
            $managerId = (int) ($member->employeeDetail?->reporting_to ?? 0);
            if ($managerId > 0) {
                $byManager[$managerId][] = $member;
            }
        }

        $directIds = [];
        $collected = collect();
        $visited = [(int) $actor->id => true];
        $queue = [(int) $actor->id];

        while ($queue !== []) {
            $currentManagerId = array_shift($queue);
            foreach ($byManager[$currentManagerId] ?? [] as $child) {
                $childId = (int) $child->id;
                if (isset($visited[$childId])) {
                    continue;
                }
                $visited[$childId] = true;
                if ($currentManagerId === (int) $actor->id) {
                    $directIds[] = $childId;
                }
                $collected->push($child);
                $queue[] = $childId;
            }
        }

        $sorted = $collected->sort(function (User $a, User $b) {
            $la = $this->designationLevel($a) ?? -1;
            $lb = $this->designationLevel($b) ?? -1;
            if ($lb !== $la) {
                return $lb <=> $la;
            }

            return strcmp(mb_strtolower((string) $a->name), mb_strtolower((string) $b->name));
        })->values();

        return [
            'employees' => $sorted,
            'directIds' => $directIds,
        ];
    }

    public function designationLevel(User $user): ?int
    {
        $raw = $user->employeeDetail?->designation?->level;
        $level = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        return $level === false ? null : $level;
    }

    /**
     * Collect associated, active, and completed project summaries per employee in bulk.
     *
     * @param  array<int, int>  $userIds
     * @return array<int, array{total: int, active: int, completed: int, items: array<int, array<string, mixed>>}>
     */
    public function projectsByUser(int $companyId, array $userIds): array
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        $empty = [];
        foreach ($userIds as $uid) {
            $empty[$uid] = ['total' => 0, 'active' => 0, 'completed' => 0, 'items' => []];
        }

        $conn = 'tenant';
        if ($userIds === [] || ! Schema::connection($conn)->hasTable('projects')) {
            return $empty;
        }

        $projectCols = array_flip(Schema::connection($conn)->getColumnListing('projects'));
        $selectCols = array_values(array_intersect(
            ['id', 'company_id', 'name', 'project_code', 'status', 'project_manager_id', 'deadline', 'completion_percent'],
            array_keys($projectCols)
        ));

        $projectsQuery = Project::withoutGlobalScopes()->where('company_id', $companyId);
        if (isset($projectCols['deleted_at'])) {
            $projectsQuery->whereNull('deleted_at');
        }
        $projects = $projectsQuery->get($selectCols)->keyBy('id');
        if ($projects->isEmpty()) {
            return $empty;
        }

        $userSet = array_flip($userIds);
        $userProjectIds = [];
        foreach ($userIds as $uid) {
            $userProjectIds[$uid] = [];
        }

        // 1. Project Manager associations
        if (isset($projectCols['project_manager_id'])) {
            foreach ($projects as $project) {
                $pmId = (int) ($project->project_manager_id ?? 0);
                if ($pmId && isset($userSet[$pmId])) {
                    $userProjectIds[$pmId][$project->id] = true;
                }
            }
        }

        // 2. Direct project membership (project_user)
        if (Schema::connection($conn)->hasTable('project_user')) {
            $memberships = DB::connection($conn)->table('project_user')
                ->whereIn('user_id', $userIds)
                ->whereIn('project_id', $projects->keys()->all())
                ->get(['project_id', 'user_id']);
            foreach ($memberships as $row) {
                $uid = (int) $row->user_id;
                $pid = (int) $row->project_id;
                if (isset($userSet[$uid], $projects[$pid])) {
                    $userProjectIds[$uid][$pid] = true;
                }
            }
        }

        // 3. Task assignments (assigned_task_user + tasks.assigned_to)
        if (Schema::connection($conn)->hasTable('tasks')) {
            $tasks = DB::connection($conn)->table('tasks')
                ->whereIn('project_id', $projects->keys()->all())
                ->get(['id', 'project_id', 'assigned_to']);

            $taskProjectMap = [];
            foreach ($tasks as $task) {
                $pid = (int) ($task->project_id ?? 0);
                if (! $pid || ! isset($projects[$pid])) {
                    continue;
                }
                $taskProjectMap[(int) $task->id] = $pid;
                if (! empty($task->assigned_to)) {
                    foreach (explode(',', (string) $task->assigned_to) as $rawAssignee) {
                        $uid = (int) trim($rawAssignee);
                        if ($uid && isset($userSet[$uid])) {
                            $userProjectIds[$uid][$pid] = true;
                        }
                    }
                }
            }

            if ($taskProjectMap !== [] && Schema::connection($conn)->hasTable('assigned_task_user')) {
                $taskLinks = DB::connection($conn)->table('assigned_task_user')
                    ->whereIn('user_id', $userIds)
                    ->whereIn('task_id', array_keys($taskProjectMap))
                    ->get(['task_id', 'user_id']);
                foreach ($taskLinks as $link) {
                    $uid = (int) $link->user_id;
                    $pid = $taskProjectMap[(int) $link->task_id] ?? null;
                    if ($pid && isset($userSet[$uid], $projects[$pid])) {
                        $userProjectIds[$uid][$pid] = true;
                    }
                }
            }
        }

        $result = $empty;
        foreach ($userProjectIds as $uid => $pidMap) {
            $items = [];
            $active = 0;
            $completed = 0;
            foreach (array_keys($pidMap) as $pid) {
                $project = $projects[$pid];
                $rawStatus = strtolower(trim((string) ($project->status ?? 'pending')));
                $isCompleted = in_array($rawStatus, ['completed', 'finished', 'done'], true);
                $isCancelled = in_array($rawStatus, ['cancelled', 'canceled'], true);
                $isActive = ! $isCompleted && ! $isCancelled;

                if ($isCompleted) {
                    $completed++;
                } elseif ($isActive) {
                    $active++;
                }

                $items[] = [
                    'id' => (int) $project->id,
                    'name' => (string) $project->name,
                    'code' => $project->project_code ? (string) $project->project_code : null,
                    'status' => $rawStatus,
                    'status_label' => ucwords($rawStatus ?: 'pending'),
                    'is_completed' => $isCompleted,
                    'is_active' => $isActive,
                    'url' => route('projects.show', $project->id),
                ];
            }

            usort($items, fn ($a, $b) => [($a['is_completed'] ? 1 : 0), mb_strtolower($a['name'])] <=> [($b['is_completed'] ? 1 : 0), mb_strtolower($b['name'])]);

            $result[$uid] = [
                'total' => count($items),
                'active' => $active,
                'completed' => $completed,
                'items' => $items,
            ];
        }

        return $result;
    }

    public function userCanViewSubordinateProject(User $viewer, Project $project): bool
    {
        if (! $this->canAccess($viewer) || (int) $viewer->company_id !== (int) $project->company_id) {
            return false;
        }

        $subIds = $this->subtreeForActor($viewer)['employees']->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($subIds === []) {
            return false;
        }

        $projects = $this->projectsByUser((int) $viewer->company_id, $subIds);
        foreach ($projects as $summary) {
            foreach ($summary['items'] as $item) {
                if ((int) $item['id'] === (int) $project->id) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Build designation-levelwise tree nodes, level options, and employee inspector records.
     *
     * @param  Collection<int, User>  $employees
     * @param  array<int, int>  $directIds
     * @param  array<int, array<string, mixed>>  $projectsByUser
     * @param  Collection<int, mixed>  $appraisals
     * @return array<string, mixed>
     */
    public function buildTreePayload(
        User $actor,
        Collection $employees,
        array $directIds,
        array $projectsByUser,
        Collection $appraisals
    ): array {
        $hasParentDept = Schema::connection('tenant')->hasColumn('departments', 'parent_dpt_id');
        $hasDetailParentDept = Schema::connection('tenant')->hasColumn('employee_details', 'parent_dpt_id');
        $actorRelations = [
            'employeeDetail.designation' => fn ($designation) => $designation->withoutGlobalScope('designation_company'),
            $hasParentDept ? 'employeeDetail.department.parent' : 'employeeDetail.department',
        ];
        if ($hasDetailParentDept) {
            $actorRelations[] = 'employeeDetail.parentDepartment';
        }
        $actor->loadMissing($actorRelations);
        $directSet = array_flip($directIds);
        $subtreeIds = $employees->pluck('id')->map(fn ($id) => (int) $id)->flip()->all();

        $nodes = [];
        $actorLevel = $this->designationLevel($actor);
        $actorDesig = $actor->employeeDetail?->designation?->name ?? $actor->designation ?? ucfirst((string) ($actor->role ?? 'Leader'));
        $actorDept = $actor->employeeDetail?->department?->name
            ?? ($hasDetailParentDept ? $actor->employeeDetail?->parentDepartment?->dpt_name : null);
        $actorParentDept = ($hasParentDept ? $actor->employeeDetail?->department?->parent?->dpt_name : null)
            ?? ($hasDetailParentDept ? $actor->employeeDetail?->parentDepartment?->dpt_name : null);
        $nodes[(int) $actor->id] = [
            'id' => (int) $actor->id,
            'parent' => null,
            'is_self' => true,
            'is_direct' => false,
            'name' => (string) $actor->name,
            'email' => (string) $actor->email,
            'photo' => ! empty($actor->profile_image) ? asset($actor->profile_image) : null,
            'initials' => strtoupper(mb_substr(trim((string) $actor->name) ?: 'U', 0, 2)),
            'employee_code' => $actor->employeeDetail?->employee_id,
            'designation' => (string) $actorDesig,
            'level' => $actorLevel,
            'level_label' => $actorLevel !== null ? 'Level ' . $actorLevel : 'Top Authority',
            'department' => $actorDept,
            'parent_department' => $actorParentDept,
            'role' => ucfirst((string) ($actor->role ?? 'employee')),
            'mobile' => $actor->mobile ?: $actor->employeeDetail?->mobile,
            'joining_date' => null,
            'tenure' => null,
            'skills' => $actor->employeeDetail?->skills,
            'reporting_to_name' => null,
            'projects_total' => 0,
            'projects_active' => 0,
            'projects_completed' => 0,
            'projects' => [],
            'appraisal' => null,
            'directs' => 0,
            'total' => 0,
        ];

        $levelBuckets = [];
        foreach ($employees as $employee) {
            $id = (int) $employee->id;
            $detail = $employee->employeeDetail;
            $designation = $detail?->designation;
            $level = $this->designationLevel($employee);
            $department = $detail?->department;
            $joining = ($detail?->joining_date ?? $employee->joining_date) ? Carbon::parse($detail?->joining_date ?? $employee->joining_date) : null;
            $proj = $projectsByUser[$id] ?? ['total' => 0, 'active' => 0, 'completed' => 0, 'items' => []];
            $rec = $appraisals->firstWhere('employee_id', $id);
            $hasRatings = $rec && $rec->teamwork_score >= 1 && $rec->communication_score >= 1 && $rec->punctuality_score >= 1;

            $managerId = (int) ($detail?->reporting_to ?? $actor->id);
            $parentId = ($managerId === (int) $actor->id || isset($subtreeIds[$managerId])) ? $managerId : (int) $actor->id;

            $levelKey = $level !== null ? (string) $level : 'none';
            $levelLabel = $level !== null ? 'Level ' . $level : 'No Level';
            $levelBuckets[$levelKey] = [
                'value' => $levelKey,
                'sort' => $level ?? -1,
                'label' => $levelLabel,
                'count' => ($levelBuckets[$levelKey]['count'] ?? 0) + 1,
            ];

            $nodes[$id] = [
                'id' => $id,
                'parent' => $parentId,
                'is_self' => false,
                'is_direct' => isset($directSet[$id]),
                'name' => (string) $employee->name,
                'email' => (string) $employee->email,
                'photo' => ! empty($employee->profile_image) ? asset($employee->profile_image) : null,
                'initials' => strtoupper(mb_substr(trim((string) $employee->name) ?: 'E', 0, 2)),
                'employee_code' => $detail?->employee_id,
                'designation' => (string) ($designation?->name ?? $employee->designation ?? ucfirst((string) ($employee->role ?? 'Employee'))),
                'level' => $level,
                'level_key' => $levelKey,
                'level_label' => $levelLabel,
                'department' => $department?->name ?: ($hasDetailParentDept ? $detail?->parentDepartment?->dpt_name : null),
                'parent_department' => ($hasParentDept ? $department?->parent?->dpt_name : null) ?: ($hasDetailParentDept ? $detail?->parentDepartment?->dpt_name : null),
                'role' => ucfirst((string) ($employee->role ?? 'employee')),
                'mobile' => $employee->mobile ?: $detail?->mobile,
                'joining_date' => $joining?->format('d M Y'),
                'tenure' => $joining ? $this->formatTenure($joining) : null,
                'skills' => $detail?->skills,
                'reporting_to_name' => $detail?->reportingTo?->name ?? $actor->name,
                'projects_total' => (int) $proj['total'],
                'projects_active' => (int) $proj['active'],
                'projects_completed' => (int) $proj['completed'],
                'projects' => $proj['items'],
                'appraisal' => [
                    'has_ratings' => $hasRatings,
                    'is_approved' => (bool) ($rec && $rec->status === 'approved'),
                    'behaviour_score' => $hasRatings ? number_format((float) $rec->behaviour_score, 1) : null,
                    'behaviour_remarks' => $hasRatings ? (string) $rec->behaviour_remarks : null,
                    'evaluator_name' => $hasRatings && $rec->evaluator ? (string) $rec->evaluator->name : null,
                ],
                'directs' => 0,
                'total' => 0,
            ];
        }

        // Accumulate branch counts cleanly
        foreach ($nodes as $id => $node) {
            $parent = $node['parent'];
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

        usort($levelBuckets, fn ($a, $b) => $b['sort'] <=> $a['sort']);

        return [
            'root_id' => (int) $actor->id,
            'nodes' => array_values($nodes),
            'levels' => array_values($levelBuckets),
        ];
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
