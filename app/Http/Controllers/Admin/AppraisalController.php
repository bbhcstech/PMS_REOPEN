<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Appraisal, User};
use App\Services\{AppraisalMetrics, AppraisalPolicy, TenantScope, WorkforceAccess};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};

class AppraisalController extends Controller
{
    private function actor(): User
    {
        $actor = auth()->user();
        abort_unless($actor && $actor->company_id, 403);
        return $actor;
    }

    private function authorizeEmployee(User $actor, User $employee, string $action): void
    {
        abort_unless(app(AppraisalPolicy::class)->canEvaluate($actor, $employee), 403,
            'Only company administrators can evaluate HR. HR may evaluate other employees and managers in their own company.');
        abort_unless($actor->hasModulePermission('appraisal', $action), 403, 'You do not have permission to perform this appraisal action.');
    }

    public function index(Request $request)
    {
        $actor = $this->actor();
        $policy = app(AppraisalPolicy::class);
        $canManage = $policy->canManage($actor);
        $selectedPeriod = (string) $request->get('period', $policy->currentPeriod());
        $policy->periodDates($selectedPeriod);
        $periods = $policy->periods();
        if (!in_array($selectedPeriod, $periods, true)) $selectedPeriod = $policy->currentPeriod();
        $search = $request->get('search');
        $employeesQuery = $policy->staffQuery($actor);
        if (!$canManage) $employeesQuery->whereKey($actor->id);
        if ($search) $employeesQuery->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('designation', 'like', '%'.$search.'%'));
        $employees = $employeesQuery->orderBy('name')->get();
        $query = Appraisal::with(['employee', 'evaluator'])->where('company_id', $actor->company_id)
            ->whereHas('employee', fn ($query) => $query->where('company_id', $actor->company_id))->where('appraisal_period', $selectedPeriod);
        if (!$canManage) $query->where('employee_id', $actor->id);
        if ($actor->normalizedRole() === 'hr') $query->whereHas('employee', fn ($q) => $q->whereRaw('LOWER(role) <> ?', ['hr'])->orWhere('id', $actor->id));
        if ($search) $query->whereHas('employee', fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('designation', 'like', '%'.$search.'%'));
        // GET is read-only: it never creates, restores or changes appraisals.
        $appraisals = $query->get();
        $evaluated = $appraisals->whereIn('status', ['submitted', 'approved']);
        if ($appraisals->isNotEmpty() && !$appraisals->first()->getRawOriginal('status')) $evaluated = $appraisals;
        $avgScore = $evaluated->avg('overall_score') ?? 0;
        $topPerformersCount = $evaluated->where('overall_score', '>=', 80)->count();
        $totalEvaluated = $evaluated->count();
        $needsImpCount = $evaluated->where('overall_score', '<', 70)->count();
        $editableEmployeeIds = $employees->filter(fn ($employee) => $policy->canEvaluate($actor, $employee))->pluck('id')->all();
        $editableAppraisalIds = $appraisals->filter(fn ($record) => $record->employee && $policy->canEvaluate($actor, $record->employee))->pluck('id')->all();
        $settings = $policy->settings();
        $canCreate = $canManage && $actor->hasModulePermission('appraisal', 'create');
        $canEdit = $canManage && $actor->hasModulePermission('appraisal', 'edit');
        $canDelete = $canManage && $actor->hasModulePermission('appraisal', 'delete');
        return view('admin.appraisal.index', compact('appraisals', 'employees', 'selectedPeriod', 'avgScore', 'topPerformersCount', 'totalEvaluated', 'needsImpCount',
            'canManage', 'canCreate', 'canEdit', 'canDelete', 'editableEmployeeIds', 'editableAppraisalIds', 'settings', 'periods'));
    }

    public function update(Request $request, int $id)
    {
        $actor = $this->actor();
        $record = Appraisal::where('company_id', $actor->company_id)->findOrFail($id);
        $request->merge(['employee_id' => $record->employee_id, 'appraisal_period' => $record->appraisal_period]);
        return $this->store($request);
    }

    private function authorizeUnderMeActor(): User
    {
        $actor = $this->actor();
        abort_unless(
            app(\App\Services\EmployeeUnderMeService::class)->canAccess($actor),
            403,
            'This workspace does not have access to Employee Under me.'
        );

        return $actor;
    }

    private function subordinatesQuery(User $actor)
    {
        return app(\App\Services\EmployeeUnderMeService::class)->directSubordinatesQuery($actor);
    }

    private function resolvedPeriod(AppraisalPolicy $policy, Request $request): array
    {
        $selectedPeriod = (string) $request->get('period', $policy->currentPeriod());
        $policy->periodDates($selectedPeriod);
        $periods = $policy->periods();
        if (!in_array($selectedPeriod, $periods, true)) {
            $selectedPeriod = $policy->currentPeriod();
        }

        return [$selectedPeriod, $periods];
    }

    public function underMe(Request $request)
    {
        $actor = $this->authorizeUnderMeActor();
        $underMeService = app(\App\Services\EmployeeUnderMeService::class);
        $policy = app(AppraisalPolicy::class);
        [$selectedPeriod, $periods] = $this->resolvedPeriod($policy, $request);
        $settings = $policy->settings();
        $search = trim((string) $request->get('search', ''));
        $selectedLevel = trim((string) $request->get('designation_level', ''));

        $subtree = $underMeService->subtreeForActor($actor);
        $allEmployees = $subtree['employees'];
        $directIds = $subtree['directIds'];
        $directSet = array_flip($directIds);

        $allEmployeeIds = $allEmployees->pluck('id')->all();
        $allAppraisals = $allEmployeeIds
            ? Appraisal::with(['employee', 'evaluator'])
                ->where('company_id', $actor->company_id)
                ->whereIn('employee_id', $allEmployeeIds)
                ->where('appraisal_period', $selectedPeriod)
                ->get()
            : collect();

        $projectsByUser = $underMeService->projectsByUser((int) $actor->company_id, $allEmployeeIds);
        $treePayload = $underMeService->buildTreePayload($actor, $allEmployees, $directIds, $projectsByUser, $allAppraisals);

        $employees = $allEmployees->filter(function (User $emp) use ($search, $selectedLevel, $underMeService) {
            $lvl = $underMeService->designationLevel($emp);
            $lvlKey = $lvl !== null ? (string) $lvl : 'none';
            if ($selectedLevel !== '' && $lvlKey !== $selectedLevel) {
                return false;
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $desigName = (string) ($emp->employeeDetail?->designation?->name ?? $emp->designation ?? '');
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $emp->name,
                    $emp->email,
                    $emp->employeeDetail?->employee_id ?? '',
                    $desigName,
                    $lvl !== null ? ('level ' . $lvl . ' l' . $lvl) : 'no level',
                ])));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        $employeeIds = $employees->pluck('id')->all();
        $appraisals = $allAppraisals->whereIn('employee_id', $employeeIds)->values();
        $availableLevels = $treePayload['levels'];

        return view('admin.appraisal.under-me', compact(
            'actor',
            'employees',
            'directIds',
            'directSet',
            'appraisals',
            'selectedPeriod',
            'periods',
            'settings',
            'projectsByUser',
            'treePayload',
            'availableLevels',
            'selectedLevel'
        ));
    }

    public function saveSubordinateBehaviour(Request $request)
    {
        $actor = $this->authorizeUnderMeActor();
        $policy = app(AppraisalPolicy::class);
        $data = $this->validateBehaviourInput($request, $policy);

        $employee = $this->subordinatesQuery($actor)->whereKey($data['employee_id'])->first();
        abort_unless($employee, 403, 'You can only submit cultural behavioural appraisals for employees reporting to you.');

        $this->persistBehaviourRatings($actor, $employee, $data, $policy, null, true);

        return back()->with('success', 'Cultural behavioural appraisal saved and synced to Appraisal.');
    }

    private function validateBehaviourInput(Request $request, AppraisalPolicy $policy): array
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer'], 'appraisal_period' => ['required', 'string', 'max:30'],
            'teamwork_score' => ['required', 'numeric', 'between:1,10'],
            'communication_score' => ['required', 'numeric', 'between:1,10'],
            'punctuality_score' => ['required', 'numeric', 'between:1,10'],
            'behaviour_remarks' => ['required', 'string', 'max:5000'],
        ]);
        $policy->periodDates($data['appraisal_period']);

        return $data;
    }

    private function persistBehaviourRatings(
        User $actor,
        User $employee,
        array $data,
        AppraisalPolicy $policy,
        ?callable $authorizeRecord = null,
        bool $lockApproved = false
    ): Appraisal {
        $settings = $policy->settings();
        $behaviour = $policy->behaviourScore([
            $data['teamwork_score'],
            $data['communication_score'],
            $data['punctuality_score'],
        ], $settings);

        return DB::connection('tenant')->transaction(function () use ($actor, $employee, $data, $policy, $settings, $behaviour, $authorizeRecord, $lockApproved) {
            User::where('company_id', $actor->company_id)->whereKey($employee->id)->lockForUpdate()->firstOrFail();
            $record = Appraisal::withTrashed()->where('company_id', $actor->company_id)
                ->where('employee_id', $employee->id)->where('appraisal_period', $data['appraisal_period'])->first();
            if ($authorizeRecord) {
                $authorizeRecord($record);
            }
            abort_if($record?->trashed(), 422, 'This appraisal was deleted. Restore it through the full appraisal evaluation before editing ratings.');
            abort_if($lockApproved && $record?->status === 'approved', 422, 'This appraisal has already been approved and cannot be modified here.');
            // Existing work/attendance evidence is preserved. New rows use recorded metrics.
            $record ??= new Appraisal(array_merge(app(AppraisalMetrics::class)->calculate($employee, $data['appraisal_period']), [
                'company_id' => $actor->company_id, 'employee_id' => $employee->id,
                'appraisal_period' => $data['appraisal_period'],
            ]));
            $record->fill(collect($data)->only(['teamwork_score', 'communication_score', 'punctuality_score', 'behaviour_remarks'])->all());
            $record->fill([
                'behaviour_score' => $behaviour,
                'overall_score' => $policy->score((float) $record->project_score, (float) $record->attendance_score, $behaviour, $settings),
                'overall_grade' => 'Pending', 'status' => 'draft', 'evaluated_by' => $actor->id,
                'recommended_increment_percent' => null, 'policy_snapshot' => $settings,
                'recommendation' => 'Complete the appraisal review before approval.',
            ])->save();

            return $record;
        });
    }

    public function saveBehaviour(Request $request)
    {
        $actor = $this->actor();
        $policy = app(AppraisalPolicy::class);
        abort_unless($policy->canManage($actor), 403, 'Only appraisal reviewers may enter ratings.');
        $data = $this->validateBehaviourInput($request, $policy);
        $employee = User::where('company_id', $actor->company_id)->findOrFail($data['employee_id']);

        $this->persistBehaviourRatings(
            $actor,
            $employee,
            $data,
            $policy,
            fn (?Appraisal $record) => $this->authorizeEmployee($actor, $employee, $record ? 'edit' : 'create')
        );

        return back()->with('appraisal_tab', 'behaviour')->with('success', 'Behaviour ratings saved. Complete and approve the appraisal review to finalize the overall grade and salary recommendation.');
    }

    public function store(Request $request)
    {
        $actor = $this->actor();
        abort_unless(app(AppraisalPolicy::class)->canManage($actor), 403);
        $request->validate(['employee_id' => ['required', 'integer'], 'appraisal_period' => ['required', 'string', 'max:30']]);
        $employee = User::where('company_id', $actor->company_id)->findOrFail($request->integer('employee_id'));
        $existing = Appraisal::withTrashed()->where('company_id', $actor->company_id)->where('employee_id', $employee->id)->where('appraisal_period', $request->appraisal_period)->first();
        $this->authorizeEmployee($actor, $employee, $existing ? 'edit' : 'create');
        $data = $request->validate([
            'project_score' => ['required', 'numeric', 'between:0,100'], 'attendance_score' => ['required', 'numeric', 'between:0,100'],
            'teamwork_score' => ['required', 'numeric', 'between:1,10'], 'communication_score' => ['required', 'numeric', 'between:1,10'],
            'punctuality_score' => ['required', 'numeric', 'between:1,10'],
            'project_remarks' => ['nullable', 'string', 'max:5000'], 'attendance_remarks' => ['nullable', 'string', 'max:5000'],
            'behaviour_remarks' => ['required', 'string', 'max:5000'], 'recommendation' => ['nullable', 'string', 'max:255'],
        ]);
        $policy = app(AppraisalPolicy::class);
        $metrics = app(AppraisalMetrics::class)->calculate($employee, $request->appraisal_period);
        foreach (['project' => 'project_score', 'attendance' => 'attendance_score'] as $criterion => $field) {
            if (abs((float) $data[$field] - (float) $metrics[$field]) > 0.01 && empty(trim($data[$criterion.'_remarks'] ?? ''))) {
                throw \Illuminate\Validation\ValidationException::withMessages([$criterion.'_remarks' => 'Explain why the '.$criterion.' score differs from recorded metrics.']);
            }
            if (empty(trim($data[$criterion.'_remarks'] ?? ''))) $data[$criterion.'_remarks'] = $metrics[$criterion.'_remarks'];
        }
        $settings = $policy->settings();
        $behaviour = $policy->behaviourScore([$data['teamwork_score'], $data['communication_score'], $data['punctuality_score']], $settings);
        $overall = $policy->score((float) $data['project_score'], (float) $data['attendance_score'], $behaviour, $settings);
        $grade = Appraisal::computeGrade($overall);
        $status = $settings['admin_approval_required'] === '1' && !WorkforceAccess::isAdmin($actor) ? 'submitted' : 'approved';
        if ($status === 'approved') abort_unless($actor->hasModulePermission('appraisal', 'approve'), 403, 'Approval permission is required to finalize an appraisal.');
        DB::connection('tenant')->transaction(function () use ($existing, $metrics, $data, $employee, $actor, $request, $behaviour, $overall, $grade, $settings, $policy, $status) {
            User::where('company_id', $actor->company_id)->whereKey($employee->id)->lockForUpdate()->firstOrFail();
            $current = Appraisal::withTrashed()->where('company_id', $actor->company_id)->where('employee_id', $employee->id)
                ->where('appraisal_period', $request->appraisal_period)->first();
            $this->authorizeEmployee($actor, $employee, $current ? 'edit' : 'create');
            if ($current?->trashed()) $current->restore();
            Appraisal::updateOrCreate(['company_id' => $actor->company_id, 'employee_id' => $employee->id, 'appraisal_period' => $request->appraisal_period],
                array_merge($metrics, $data, [
                    'behaviour_score' => $behaviour, 'overall_score' => $overall, 'overall_grade' => $grade,
                    'recommendation' => ($data['recommendation'] ?? null) ?: $this->recommendation($overall),
                    'recommended_increment_percent' => $policy->increment($grade, $settings), 'policy_snapshot' => $settings,
                    'status' => $status, 'evaluated_by' => $actor->id,
                ]));
        });
        return back()->with('success', $status === 'submitted' ? 'Appraisal submitted for administrator approval.' : 'Appraisal approved. Salary increase recommendation recorded.');
    }

    public function autoCalculate(Request $request)
    {
        $actor = $this->actor();
        $policy = app(AppraisalPolicy::class);
        abort_unless($policy->canManage($actor), 403);
        $request->validate(['employee_ids' => ['required_if:selected_staff_calculation,1', 'array', 'min:1', 'max:500'], 'employee_ids.*' => ['required', 'integer', 'distinct']]);
        $period = (string) $request->get('period', $policy->currentPeriod());
        $policy->periodDates($period);
        $settings = $policy->settings();
        $employeesQuery = $policy->staffQuery($actor);
        if ($request->has('employee_ids')) $employeesQuery->whereIn('id', $request->input('employee_ids'));
        $employees = $employeesQuery->get();
        if ($request->has('employee_ids')) {
            abort_unless($employees->count() === count($request->input('employee_ids'))
                && $employees->every(fn ($employee) => $policy->canEvaluate($actor, $employee)), 403, 'Select only staff you are permitted to appraise.');
        }
        $count = 0;
        DB::connection('tenant')->transaction(function () use ($employees, $actor, $policy, $period, $settings, &$count) {
            foreach ($employees as $employee) {
                if (!$policy->canEvaluate($actor, $employee)) continue;
                User::where('company_id', $actor->company_id)->whereKey($employee->id)->lockForUpdate()->firstOrFail();
                $record = Appraisal::withTrashed()->where('company_id', $actor->company_id)->where('employee_id', $employee->id)->where('appraisal_period', $period)->first();
                if ($record && ($record->trashed() || in_array($record->status, ['submitted', 'approved'], true))) continue;
                $this->authorizeEmployee($actor, $employee, $record ? 'edit' : 'create');
                $metrics = app(AppraisalMetrics::class)->calculate($employee, $period);
                $behaviourData = $record && $record->teamwork_score >= 1 && $record->communication_score >= 1 && $record->punctuality_score >= 1
                    ? $record->only(['teamwork_score', 'communication_score', 'punctuality_score', 'behaviour_score', 'behaviour_remarks', 'evaluated_by'])
                    : [
                    'teamwork_score' => 0, 'communication_score' => 0, 'punctuality_score' => 0, 'behaviour_score' => 0,
                    'behaviour_remarks' => 'Awaiting reviewer feedback on teamwork, communication and professional conduct.',
                    'evaluated_by' => null,
                ];
                if ($behaviourData['teamwork_score'] >= 1) $behaviourData['behaviour_score'] = $policy->behaviourScore([
                    $behaviourData['teamwork_score'], $behaviourData['communication_score'], $behaviourData['punctuality_score'],
                ], $settings);
                Appraisal::updateOrCreate(['company_id' => $actor->company_id, 'employee_id' => $employee->id, 'appraisal_period' => $period], array_merge($metrics, $behaviourData, [
                    'overall_score' => $behaviourData['teamwork_score'] >= 1 ? $policy->score($metrics['project_score'], $metrics['attendance_score'], $behaviourData['behaviour_score'], $settings) : 0,
                    'overall_grade' => 'Pending', 'recommendation' => 'Reviewer evaluation required',
                    'status' => 'draft', 'recommended_increment_percent' => null, 'policy_snapshot' => $settings,
                ]));
                $count++;
            }
        });
        return back()->with('success', $count.' appraisal drafts calculated using the company policy. Add behaviour ratings and complete the review. Protected HR records, deleted reviews and submitted/approved evaluations were left unchanged.');
    }

    public function destroy(int $id)
    {
        $actor = $this->actor();
        $record = Appraisal::where('company_id', $actor->company_id)->findOrFail($id);
        $employee = User::where('company_id', $actor->company_id)->findOrFail($record->employee_id);
        $this->authorizeEmployee($actor, $employee, 'delete');
        $record->delete();
        return back()->with('success', 'Appraisal entry deleted successfully.');
    }

    private function recommendation(float $score): string
    {
        return match (true) {
            $score >= 90 => 'Promote & Merit Increment', $score >= 80 => 'Salary Increment & Role Growth',
            $score >= 70 => 'Standard Bonus & Continuation', $score >= 60 => 'Role Maintenance & Skill Mentoring',
            default => 'Performance Improvement Plan (PIP)',
        };
    }
}
