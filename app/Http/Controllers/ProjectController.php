<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Client;
use App\Models\Department;
use App\Models\Designation;
use App\Models\ParentDepartment;
use App\Models\EmployeeDetail;

use App\Models\Currency;
use App\Models\Country;
use App\Models\User;
use App\Models\Task;
use App\Models\ProjectActivity;
use App\Models\UserActivity;
use App\Models\ProjectCategory;
use App\Models\ProjectUpdate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Leave; // if you have this model; required by updatePaidStatus

class ProjectController extends Controller
{
   public function index(Request $request)
{
    $request->validate([
        'start_date' => 'nullable|date',
        'end_date' => $request->filled('start_date')
            ? 'nullable|date|after_or_equal:start_date'
            : 'nullable|date',
    ], [
        'end_date.after_or_equal' => 'The end date must be equal to or later than the start date.',
    ]);

    $viewer = auth()->user();
    $roleLower = strtolower((string) $viewer?->role);
    $isEmployee = in_array($roleLower, ['employee', 'developer', 'dev'], true);

    $query = Project::with([
        'client',
        'projectManager',
        'users.employeeDetail',
        'latestUpdate.employee',
    ])->withCount('tasks')->whereNull('deleted_at');

    if ($viewer?->company_id) {
        $query->where('company_id', $viewer->company_id);
    }

    // The list's task modal is rendered only for employee/developer roles.
    if ($isEmployee) {
        $query->with(['tasks' => function ($q) use ($viewer, $isEmployee) {
            if ($isEmployee) {
                $q->where(function ($taskScope) use ($viewer) {
                    $taskScope->whereHas('assignees', fn ($assignees) => $assignees->where('users.id', $viewer->id))
                        ->orWhereRaw('FIND_IN_SET(?, assigned_to)', [$viewer->id]);
                });
            }
            $q->orderBy('title');
        }]);
    }

    if ($isEmployee) {
        $query->where(function ($q) use ($viewer) {
            $q->whereHas('users', fn ($user) => $user->where('users.id', $viewer->id))
              ->orWhere('project_manager_id', $viewer->id)
              ->orWhereHas('tasks', function ($t) use ($viewer) {
                  $t->where(function ($taskScope) use ($viewer) {
                      $taskScope->whereHas('assignees', fn ($assignees) => $assignees->where('users.id', $viewer->id))
                          ->orWhereRaw('FIND_IN_SET(?, assigned_to)', [$viewer->id]);
                  });
              });
        });
    } elseif ($viewer && ! $this->canManageProjects()) {
        $visibleUserIds = $viewer->visibleEmployeeIds()->push($viewer->id)->unique()->values();
        $query->whereHas('users', fn ($user) => $user->whereIn('users.id', $visibleUserIds));
    }

    if ($request->filled('search')) {
        $search = trim((string) $request->search);
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', '%' . $search . '%')
                ->orWhere('project_code', 'like', '%' . $search . '%')
                ->orWhereHas('client', function ($client) use ($search) {
                    $client->where('name', 'like', '%' . $search . '%')
                        ->orWhere('company_name', 'like', '%' . $search . '%');
                });
        });
    }

    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    if ($request->filled('priority')) {
        $query->where('priority', $request->priority);
    }

    if (! $isEmployee && $request->filled('employee_id')) {
        $query->whereHas('users', fn ($user) => $user->where('users.id', $request->employee_id));
    }

    if ($request->filled('deadline_state') && $request->deadline_state === 'delayed') {
        $query->whereNotNull('deadline')
            ->whereDate('deadline', '<', Carbon::today())
            ->whereNotIn('status', ['completed']);
    }

    if (! $isEmployee && $request->filled('client_id')) {
        $query->where('client_id', $request->client_id);
    }

    if ($request->filled('start_date')) {
        $query->whereDate('start_date', '>=', $request->start_date);
    }

    if ($request->filled('end_date')) {
        $query->whereDate('deadline', '<=', $request->end_date);
    }

    if ($request->filled('progress')) {
        $query->where(function($q) use ($request) {
            $progressItems = is_array($request->progress) ? $request->progress : explode(',', (string)$request->progress);
            foreach ($progressItems as $range) {
                if (is_string($range) && str_contains($range, '-')) {
                    [$min, $max] = explode('-', $range);
                    $q->orWhereBetween('completion_percent', [(int)$min, (int)$max]);
                } elseif (is_numeric($range)) {
                    $q->orWhere('completion_percent', (int)$range);
                }
            }
        });
    }

    $projects = $query->orderBy('created_at', 'desc')->get();

    // ensure the users collection used for filters/UI also includes employeeDetail
    $users = User::with('employeeDetail')->select('id','name')->where('role', 'employee')->orderBy('name')->get();

    $departments = Department::with('parent')->latest()->get();
    $clients = $isEmployee ? collect() : Client::all();

    return view('admin.projects.index', compact('projects','users','departments','clients'));
}


public function create(Request $request)
{
    \App\Services\ClientPortalSchema::ensure();
    abort_unless($this->canManageProjects(), 403);

    $selectedClientId = $request->query('client_id');
    $selectedClient   = $selectedClientId ? Client::find($selectedClientId) : null;
    $isClientFixed    = $selectedClient !== null;

    $clients        = Client::all();
    $users = User::with('employeeDetail')
        ->select('users.id', 'users.name', 'users.role', 'users.status', 'users.login_allowed', 'users.archived_at', 'employee_details.employee_id', 'employee_details.resignation_date')
        ->join('employee_details', 'employee_details.user_id', '=', 'users.id')
        ->where('users.company_id', auth()->user()->company_id)
        ->whereRaw('LOWER(users.role) <> ?', ['client'])
        ->whereNull('users.archived_at')
        ->orderBy('users.name')
        ->get()
        ->filter->isWorkforceActive()
        ->values();
    $managers = User::where('company_id', auth()->user()->company_id)
        ->whereRaw('LOWER(role) <> ?', ['client'])
        ->whereNull('archived_at')
        ->orderBy('name')
        ->get()
        ->filter->isWorkforceActive()
        ->values();


    $categories     = ProjectCategory::all();
    $departments    = Department::with('parent')->latest()->get();
    $designations   = Designation::all();
    $countries      = Country::forForms();
    $employee       = null;
    $currency       = Currency::orderBy('currency_name')->get();
    $prtdepartments = ParentDepartment::latest()->get();

    // preview next project code like TASK_005
    $now  = Carbon::now();
    $year = (int) $now->format('Y');

    // same FY logic as store(): Apr–Mar
    $fyStart = $now->month >= 4 ? $year : $year - 1;
    $fyEnd   = $fyStart + 1;

    $fyString = substr($fyStart, -2) . '-' . substr($fyEnd, -2);
    $prefix   = 'bit' . $fyString . '/';

    $last = null;
    $projectConn = (new Project)->getConnection();
    if ($projectConn->getSchemaBuilder()->hasTable('projects') && $projectConn->getSchemaBuilder()->hasColumn('projects', 'project_code')) {
        $last = $projectConn->table('projects')
            ->where('project_code', 'like', $prefix.'%')
            ->orderBy('id', 'desc')
            ->value('project_code');
    }

    $lastNum = 0;
    if ($last && preg_match('/\/(\d{4})$/', $last, $m)) {
        $lastNum = (int) $m[1];
    }

    $nextNum        = $lastNum + 1;
    $nextProjectCode = $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

    \Log::debug('Project create departments', $departments->pluck('dpt_name','id')->toArray());

    return view('admin.projects.create', compact(
        'clients',
        'users',
        'managers',
        'categories',
        'departments',
        'designations',
        'countries',
        'employee',
        'prtdepartments',
        'currency',
        'nextProjectCode',
        'selectedClientId',
        'selectedClient',
        'isClientFixed'
    ));
}

public function store(Request $request)
{
    \App\Services\ClientPortalSchema::ensure();
    abort_unless($this->canManageProjects(), 403);

    Log::info('Project Request:', $request->all());

    $projectType = $request->input('project_type', 'client') === 'home' ? 'home' : 'client';

    $rules = [
        'project_type' => 'nullable|in:client,home',
        'name' => 'required|string|max:255',
        'start_date' => 'nullable|date',
        'without_deadline' => 'nullable',
        'employee_ids'   => 'required|array|min:1',
        'employee_ids.*' => 'integer|exists:users,id',
        'department_ids'   => 'required|array|min:1',
        'department_ids.*' => 'integer|exists:departments,id',
        'project_manager_id' => ['nullable', 'integer', Rule::exists('tenant.users', 'id')->where('company_id', auth()->user()->company_id)],
        'currency_id' => 'nullable|integer|exists:tenant.currencies,id',
        'project_budget' => 'nullable|numeric',
        'hours_allocated' => 'nullable|numeric',
        'priority' => 'nullable|in:low,medium,high,critical',
        'completion_percent' => 'nullable|integer|min:0|max:100',
        'remarks' => 'nullable|string|max:3000',
    ];

    if ($projectType === 'client') {
        $rules['client_id'] = 'required|exists:clients,id';
    } else {
        $rules['client_id'] = 'nullable';
    }

    if (!$request->boolean('without_deadline')) {
        $rules['deadline'] = $request->filled('start_date')
            ? 'required|date|after_or_equal:start_date'
            : 'required|date';
    }

    if ($request->input('shortcode_option') === 'manual') {
        $rules['shortcode_manual'] = ['required','string','max:100', Rule::unique('projects','project_code')];
    }

    $request->validate($rules);

    // generate project code
    $projectCode = null;
    if ($request->input('shortcode_option') === 'manual') {
        $projectCode = $request->input('shortcode_manual');
    } else {
        try {
            $now = Carbon::now();
            $year = (int) $now->format('Y');
            $fyStart = $now->month >= 4 ? $year : $year - 1;
            $fyEnd = $fyStart + 1;
            $fyString = substr($fyStart, -2) . '-' . substr($fyEnd, -2);

            $prefix = 'bit' . $fyString . '/';
            $like = $prefix . '%';

            $last = Project::where('project_code', 'like', $like)
                ->orderBy('id', 'desc')
                ->value('project_code');

            $lastNum = 0;
            if ($last && preg_match('/\/(\d{4})$/', $last, $m)) {
                $lastNum = (int) $m[1];
            }

            $nextNum = $lastNum + 1;
            $projectCode = $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
        } catch (\Exception $e) {
            Log::error('Shortcode generation failed: ' . $e->getMessage());
            return back()->withInput()->withErrors(['shortcode' => 'Failed to generate project code.']);
        }
    }

    $connection = (new Project())->getConnection();
    $transactionLevel = $connection->transactionLevel();
    try {
        $connection->beginTransaction();
        $authUserId = auth()->id() ?: (User::first()?->id ?? null);
        $project = Project::create([
            'project_type' => $projectType,
            'client_id' => $projectType === 'client' ? $request->client_id : null,
            'created_by' => $authUserId,
            'name' => $request->name,
            'project_code' => $projectCode,
            'category_id' => $request->category_id ?: (ProjectCategory::first()?->id ?? 1),
            'department_id' => collect($request->input('department_ids', []))->first() ?: $request->input('department_id'),
            'notes' => $request->notes,
            'remarks' => $request->remarks,
            'priority' => $request->input('priority', 'medium') ?: 'medium',
            'public_gantt_chart' => $request->has('public_gantt_chart') ? 'enable' : 'disable',
            'public_taskboard' => $request->has('public_taskboard') ? 'enable' : 'disable',
            'client_access' => $request->has('client_access') ? 1 : 0,
            'need_approval_by_admin' => $request->has('need_approval_by_admin') ? '1' : '0',
            'public' => $request->has('public') ? '1' : '0',
            'description' => $request->description,
            'start_date' => $request->start_date,
            'deadline' => $request->boolean('without_deadline') ? null : $request->deadline,
            'without_deadline' => $request->boolean('without_deadline'),
            'currency_id' => $request->currency_id,
            'project_budget' => $request->project_budget,
            'hours_allocated' => $request->hours_allocated,
            // A new project always starts at 0%; progress is updated after creation.
            'completion_percent' => 0,
            'enable_miroboard' => $request->has('enable_miroboard') ? 1 : 0,
            'allow_client_notification' => $request->has('allow_client_notification') ? 1 : 0,
            'manual_timelog' => $request->has('manual_timelog') ? 1 : 0,
            'project_manager_id' => $request->filled('project_manager_id') ? (int) $request->input('project_manager_id') : null,
        ]);

        if ($project->project_manager_id) {
            $pmUser = User::where('company_id', auth()->user()->company_id)->findOrFail($project->project_manager_id);
            if (! $pmUser->isWorkforceActive()) {
                throw new \InvalidArgumentException('Selected Project Manager is inactive or resigned.');
            }
            \App\Models\ProjectManagerAssignment::create([
                'company_id' => $project->company_id,
                'project_id' => $project->id,
                'project_manager_id' => $pmUser->id,
                'assigned_by' => auth()->id(),
                'reassignment_reason' => 'Initial Project Manager assignment',
                'is_active' => true,
                'assigned_at' => now(),
            ]);
        }

        // file upload
        if ($request->hasFile('project_file')) {
            $file = $request->file('project_file');
            $fileName = time() . '-' . $file->getClientOriginalName();
            $file->move(public_path('admin/uploads/project-files'), $fileName);
            $project->project_file = 'admin/uploads/project-files/' . $fileName;
            $project->save();
        }

        ProjectActivity::create([
            'project_id' => $project->id,
            'activity' => auth()->user()->name . ' created a new project: ' . $project->name,
        ]);

        UserActivity::create([
            'company_id' => auth()->user()->company_id ?? 1,
            'user_id' => auth()->id(),
            'activity' => 'Created a new project: ' . $project->name,
        ]);

        // sync members from form (employee_ids)
        $this->syncProjectAssignments($project, $request->input('employee_ids', []));
        if ($request->has('department_ids')) {
            $project->departments()->sync($request->input('department_ids', []));
        }

        // load users for log verification
        $project->load(['users', 'departments']);
        $this->recordProjectUpdate($project, $project->status, (int) ($project->completion_percent ?? 0), $project->remarks, auth()->id());
        Log::info('Project created with users:', ['project' => $project->toArray(), 'users' => $project->users->pluck('id','name')->toArray()]);

        $connection->commit();

        return redirect()->route('projects.index')->with('success', 'Project created successfully.');
    } catch (\Throwable $e) {
        if ($connection->transactionLevel() > $transactionLevel) {
            $connection->rollBack($transactionLevel);
        }
        Log::error('Project create failed: ' . $e->getMessage(), ['exception' => $e]);
        return back()->withInput()->withErrors(['general' => 'Failed to create project.']);
    }
}



public function edit($id)
{
    \App\Services\ClientPortalSchema::ensure();
    abort_unless($this->canManageProjects(), 403);

    $project = Project::with(['users', 'projectManager'])->findOrFail($id);
    \App\Services\TenantScope::authorizeCompany($project->company_id);

    $clients        = Client::all();
    // eager-load employeeDetail to avoid N+1
    $users = User::with('employeeDetail')
        ->select('users.id', 'users.name', 'users.role', 'users.status', 'users.login_allowed', 'users.archived_at', 'employee_details.employee_id', 'employee_details.resignation_date')
        ->join('employee_details', 'employee_details.user_id', '=', 'users.id')
        ->where('users.company_id', auth()->user()->company_id)
        ->whereRaw('LOWER(users.role) <> ?', ['client'])
        ->whereNull('users.archived_at')
        ->orderBy('users.name')
        ->get()
        ->filter->isWorkforceActive()
        ->values();
    $managers = User::where('company_id', auth()->user()->company_id)
        ->whereRaw('LOWER(role) <> ?', ['client'])
        ->whereNull('archived_at')
        ->orderBy('name')
        ->get()
        ->filter->isWorkforceActive()
        ->values();

    $categories     = ProjectCategory::all();
    $departments    = Department::with('parent')->latest()->get();
    $designations   = Designation::all();
    $countries      = Country::forForms();
    $employee       = null;
    $currency       = Currency::orderBy('currency_name')->get();
    $prtdepartments = ParentDepartment::latest()->get();

    return view('admin.projects.edit', compact(
        'project',
        'clients',
        'users',
        'managers',
        'categories',
        'departments',
        'designations',
        'countries',
        'employee',
        'prtdepartments',
        'currency'
    ));
}



 public function update(Request $request, $id)
{
    abort_unless($this->canManageProjects(), 403);

    Log::info('Project Update Request:', $request->all());

    $project = Project::findOrFail($id);

    $projectType = $request->input('project_type', $project->project_type ?? ($project->client_id ? 'client' : 'home'));

    $rules = [
        'project_type'    => 'nullable|in:client,home',
        'name'            => 'required|string|max:255',
        'project_code'    => ['nullable','string','max:50', Rule::unique('projects','project_code')->ignore($project->id)],
        'description'     => 'nullable|string',
        'start_date'      => 'nullable|date',
        'without_deadline'=> 'nullable',
        'employee_ids'    => 'sometimes|array',
        'employee_ids.*'  => 'integer|exists:users,id',
        'department_ids'   => 'sometimes|array|min:1',
        'department_ids.*' => 'integer|exists:departments,id',
        'currency_id'     => 'nullable|integer|exists:tenant.currencies,id',
        'project_manager_id' => ['nullable', 'integer', Rule::exists('tenant.users', 'id')->where('company_id', auth()->user()->company_id)],
        'project_budget'  => 'nullable|numeric',
        'hours_allocated' => 'nullable|numeric',
        'priority'        => 'nullable|in:low,medium,high,critical',
        'completion_percent' => 'nullable|integer|min:0|max:100',
        'remarks'         => 'nullable|string|max:3000',
    ];

    if ($projectType === 'client') {
        $rules['client_id'] = 'required|exists:clients,id';
    } else {
        $rules['client_id'] = 'nullable';
    }

    if (! $request->boolean('without_deadline')) {
        $rules['deadline'] = $request->filled('start_date')
            ? 'required|date|after_or_equal:start_date'
            : 'required|date';
    }

    $validated = $request->validate($rules);

    DB::beginTransaction();

    try {
        // Use fill + save to avoid mass-assignment surprises. Make sure Project::$fillable includes these fields.
        $project->fill([
            'project_type' => $projectType,
            'client_id' => $projectType === 'client' ? ($validated['client_id'] ?? $request->client_id) : null,
            'name' => $validated['name'],
            'project_code' => $validated['project_code'] ?? $project->project_code,
            'category_id' => $request->input('category_id'),
            'department_id' => collect($request->input('department_ids', []))->first() ?: $request->input('department_id'),
            'notes' => $request->input('notes'),
            'remarks' => $request->input('remarks'),
            'priority' => $request->input('priority', $project->priority ?? 'medium'),
            'public_gantt_chart' => $request->has('public_gantt_chart') ? 1 : 0,
            'public_taskboard' => $request->has('public_taskboard') ? 1 : 0,
            'client_access' => $request->has('client_access') ? 1 : 0,
            'need_approval_by_admin' => $request->has('need_approval_by_admin') ? 1 : 0,
            'public' => $request->has('public') ? 1 : 0,
            'description' => $request->input('description'),
            'start_date' => $request->input('start_date'),
            'deadline' => $request->boolean('without_deadline') ? null : $request->input('deadline'),
            'without_deadline' => $request->boolean('without_deadline'),
            'currency_id' => $request->input('currency_id'),
            'project_budget' => $request->input('project_budget'),
            'hours_allocated' => $request->input('hours_allocated'),
            'completion_percent' => (int) $request->input('completion_percent', $project->completion_percent ?? 0),
            'enable_miroboard' => $request->has('enable_miroboard') ? 1 : 0,
            'allow_client_notification' => $request->has('allow_client_notification') ? 1 : 0,
            'manual_timelog' => $request->has('manual_timelog') ? 1 : 0,
        ]);

        $project->save();

        if ($request->hasFile('project_file')) {
            try {
                if ($project->project_file && file_exists(public_path($project->project_file))) {
                    @unlink(public_path($project->project_file));
                }

                $file = $request->file('project_file');
                $fileName = time() . '-' . preg_replace('/\s+/', '_', $file->getClientOriginalName());
                $file->move(public_path('admin/uploads/project-files'), $fileName);
                $project->project_file = 'admin/uploads/project-files/' . $fileName;
                $project->save();
            } catch (\Throwable $ex) {
                // don't let file issues silently break everything - log and rethrow so transaction rolls back
                Log::error('Project file upload failed: ' . $ex->getMessage(), ['trace' => $ex->getTraceAsString()]);
                throw $ex;
            }
        }

        ProjectActivity::create([
            'project_id' => $project->id,
            'activity' => (auth()->user()->name ?? 'System') . ' updated the project: ' . $project->name,
        ]);

        UserActivity::create([
            'company_id' => auth()->user()->company_id ?? 1,
            'user_id' => auth()->id(),
            'activity' => 'Updated the project: ' . $project->name,
        ]);

        // Sync only if employee_ids present in request. This avoids unintentional clearing.
        if ($request->has('employee_ids')) {
            $this->syncProjectAssignments($project, $request->input('employee_ids', []));
        }

        if ($request->has('department_ids')) {
            $project->departments()->sync($request->input('department_ids', []));
        }

        if ($request->has('project_manager_id')) {
            $newPmId = $request->filled('project_manager_id') ? (int) $request->input('project_manager_id') : null;
            if ($newPmId && $newPmId !== (int) $project->project_manager_id) {
                app(\App\Services\ProjectReopeningService::class)->assignProjectManager(
                    $project,
                    auth()->user(),
                    $newPmId,
                    null,
                    'Updated from Project Edit'
                );
            } elseif ($newPmId === null) {
                $project->project_manager_id = null;
                $project->save();
            }
        }

        $project->load(['users', 'departments']);
        $this->recordProjectUpdate($project, $project->status, (int) ($project->completion_percent ?? 0), $project->remarks, auth()->id());

        Log::info('Project updated with users:', [
            'project' => $project->toArray(),
            'users' => $project->users->pluck('id','name')->toArray()
        ]);

        DB::commit();

        return redirect()->route('projects.index')->with('success', 'Project updated successfully.');
    } catch (\Throwable $e) {
        DB::rollBack();
        Log::error('Project update failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString(), 'request' => $request->all()]);
        return back()->withInput()->withErrors(['general' => 'Failed to update project. Check logs for details.']);
    }
}


    public function destroy($id)
    {
        abort_unless($this->canManageProjects(), 403);
        Project::destroy($id);
        return redirect()->route('projects.index')->with('success', 'Project deleted successfully.');
    }

    public function show($id)
    {
        \App\Services\ClientPortalSchema::ensure();
        $project = Project::with([
            'client',
            'projectManager',
            'users.employeeDetail.designation',
            'tasks.assignees',
            'milestones',
            'files.uploadedBy',
            'updates.employee',
            'expenses',
            'projectNotes',
            'discussions.user',
            'timelogs.user',
            'tickets.forwardedPm',
            'reopenings.ticket',
            'reopenings.approver',
            'managerAssignments.projectManager',
        ])->findOrFail($id);

        $this->authorizeProjectAccess($project);

        $stats = [
            'total_tasks' => $project->tasks->count(),
            'completed_tasks' => $project->tasks->where('status', 'Completed')->count(),
            'pending_tasks' => $project->tasks->where('status', '!=', 'Completed')->count(),
            'total_hours' => round((float) $project->timelogs->sum('total_hours'), 2),
            'total_expenses' => (float) $project->expenses->sum('price'),
            'milestones_count' => $project->milestones->count(),
            'files_count' => $project->files->count(),
            'members_count' => $project->users->count(),
        ];

        return view('admin.projects.show', compact('project', 'stats'));
    }

    public function ganttChart($projectId)
    {
        $project = Project::with(['tasks.assignees', 'milestones'])->findOrFail($projectId);
        $this->authorizeProjectAccess($project);

        $min = $project->tasks->whereNotNull('start_date')->min('start_date');
        $max = $project->tasks->whereNotNull('due_date')->max('due_date');
        $startDate = Carbon::parse($min ?? $project->start_date ?? now())->startOfWeek();
        $endDate = Carbon::parse($max ?? $project->deadline ?? now()->addMonths(2))->endOfWeek();
        if ($endDate->lt($startDate->copy()->addWeeks(4))) {
            $endDate = $startDate->copy()->addWeeks(6)->endOfWeek();
        }
        $totalDays = max(1, $startDate->diffInDays($endDate) + 1);

        return view('admin.projects.gantt', compact('project', 'startDate', 'endDate', 'totalDays'));
    }

    public function getGanttTasks($projectId)
    {
        $project = Project::with(['tasks.assignees'])->findOrFail($projectId);
        $this->authorizeProjectAccess($project);

        $tasks = $project->tasks
            ->map(function ($task) use ($project) {
                $start = $task->start_date ? Carbon::parse($task->start_date) : ($project->start_date ? Carbon::parse($project->start_date) : now());
                $end = $task->due_date ? Carbon::parse($task->due_date) : ($project->deadline ? Carbon::parse($project->deadline) : $start->copy()->addDays(7));
                if ($end->lte($start)) {
                    $end = $start->copy()->addDay();
                }
                $isCompleted = strtolower((string)$task->status) === 'completed' || (bool)$task->is_completed;
                $progress = $isCompleted ? 100 : max(0, min(100, (int)($task->progress ?? 0)));
                $statusKey = strtolower((string)$task->status ?: 'to do');

                $customClass = match(true) {
                    $isCompleted => 'bar-complete',
                    $statusKey === 'doing' || $statusKey === 'in progress' || $progress > 0 => 'bar-progress',
                    $statusKey === 'waiting for approval' => 'bar-waiting',
                    default => 'bar-todo'
                };

                $assigneeNames = $task->assignees->pluck('name')->implode(', ');
                $firstAssignee = $task->assignees->first();

                return [
                    'id' => (string) $task->id,
                    'name' => $task->title,
                    'code' => $task->task_short_code ?: 'TASK-' . str_pad($task->id, 4, '0', STR_PAD_LEFT),
                    'start' => $start->format('Y-m-d'),
                    'end' => $end->format('Y-m-d'),
                    'progress' => $progress,
                    'status' => $task->status ?: 'To Do',
                    'priority' => ucfirst($task->priority ?? 'Medium'),
                    'assignees' => $assigneeNames ?: 'Unassigned',
                    'assignee_avatar' => $firstAssignee?->profile_image ? asset($firstAssignee->profile_image) : null,
                    'assignee_initial' => $firstAssignee ? strtoupper(mb_substr($firstAssignee->name, 0, 1)) : null,
                    'dependencies' => $task->parent_id ? (string) $task->parent_id : '',
                    'custom_class' => $customClass,
                    'url' => route('tasks.show', $task->id)
                ];
            });

        return response()->json($tasks->values());
    }

    public function burndown(Request $request, $projectId)
    {
        $start = Carbon::parse($request->start_date ?? now()->subDays(7))->startOfDay();
        $end = Carbon::parse($request->end_date ?? now())->endOfDay();

        $labels = [];
        $actual = [];
        $ideal = [];

        $tasks = Task::where('project_id', $projectId);
        $totalTasks = (clone $tasks)->count();
        $days = $start->diffInDays($end) + 1;

        if ($totalTasks > 0 && $days > 0) {
            $dates = [];
            for ($i = 0; $i < $days; $i++) {
                $date = $start->copy()->addDays($i);
                $dates[] = $date->toDateString();
                $labels[] = $date->format('d-m-Y');

                // Ideal line
                $ideal[] = $days > 1
                    ? round($totalTasks - ($totalTasks / ($days - 1)) * $i, 2)
                    : $totalTasks;
            }

            $completedByDate = (clone $tasks)->where('status', 'Completed')
                ->whereDate('updated_at', '<=', $dates[array_key_last($dates)])
                ->toBase()
                ->selectRaw('DATE(updated_at) AS completed_date, COUNT(*) AS completed_count')
                ->groupBy('completed_date')
                ->orderBy('completed_date')
                ->get();

            $completed = 0;
            $position = 0;
            foreach ($dates as $date) {
                while (isset($completedByDate[$position]) && $completedByDate[$position]->completed_date <= $date) {
                    $completed += (int) $completedByDate[$position]->completed_count;
                    $position++;
                }
                $actual[] = $totalTasks - $completed;
            }
        }

        $project = Project::with('tasks')->findOrFail($projectId);
        return view('admin.projects.burndown', compact('labels', 'actual', 'ideal', 'start', 'end', 'project'));
    }

    public function categorystore(Request $request)
    {
        $request->validate([
            'category_name' => 'required|string|max:255'
        ]);

        $cat = ProjectCategory::create([
            'category_name' => $request->category_name
        ]);

        return response()->json([
            'status' => 'success',
            'cat' => $cat
        ]);
    }

    public function categorydestroy($id)
    {
        $cat = ProjectCategory::findOrFail($id);
        $cat->delete();

        return response()->json(['status' => 'success']);
    }

public function clientstore(Request $request)
{
    $request->validate([
        'name'  => 'required|string|max:255',
        'email' => [
            'nullable',      // or 'required' if you want email mandatory
            'email',
            'max:255',
            Rule::unique('clients', 'email'),
        ],
        'company_name'  => 'nullable|string|max:255',
        'login_allowed' => 'required|boolean',
    ]);

    $client = Client::create([
        'name'          => $request->name,
        'email'         => $request->email,
        'company_name'  => $request->company_name,
        'login_allowed' => $request->login_allowed,
        'password'      => Hash::make($request->input('password', '123456789')),
    ]);

    return response()->json([
        'status' => 'success',
        'client' => $client
    ]);
}


    public function duplicate(Request $request, $id)
    {
        abort_unless($this->canManageProjects(), 403);

        $request->validate([
            'project_name' => 'required|string|max:255',
            'start_date'   => 'required|date',
            'deadline'     => 'nullable|date|after_or_equal:start_date',
            'department_id'=> 'nullable|array',
            'user_id'      => 'nullable|array'
        ]);

        $project = Project::with(['tasks.subTasks', 'users', 'milestones', 'files'])->findOrFail($id);

        $newProject = $project->replicate();
        $newProject->name         = $request->project_name ?? $project->name . ' (Copy)';
        $newProject->project_code = $request->project_code ?? null;
        $newProject->status       = 'not started';
        $newProject->start_date   = $request->start_date;
        $newProject->deadline = $request->boolean('without_deadline') ? null : $request->deadline;
        $newProject->client_id = $request->client_id;
        $newProject->public    = $request->boolean('public');

        // Generate project code inline and save within a transaction to avoid collisions.
        $newProject = DB::transaction(function () use ($newProject) {

            $prefix = 'bit';
            $now = now();
            $y = (int) $now->format('Y');
            $m = (int) $now->format('n');

            if ($m >= 4) {
                $start = $y % 100;
                $end = ($y + 1) % 100;
            } else {
                $start = ($y - 1) % 100;
                $end = $y % 100;
            }

            $fy = sprintf('%02d-%02d', $start, $end);
            $like = $prefix . $fy . '/%';

            $last = DB::table('projects')
                ->where('project_code', 'like', $like)
                ->lockForUpdate()
                ->orderBy('id', 'desc')
                ->value('project_code');

            $lastNum = 0;
            if ($last && preg_match('/\/(\d{4})$/', $last, $m)) {
                $lastNum = (int) $m[1];
            }

            $next = str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);
            if (empty($newProject->project_code) || Project::where('project_code', $newProject->project_code)->exists()) {
                $newProject->project_code = $prefix . $fy . '/' . $next;
            }

            $newProject->save();

            return $newProject;
        });

        // attach members if provided
        if ($request->filled('user_id')) {
            $newProject->users()->sync($request->user_id);
        }

        // duplicate tasks if requested
        if ($request->has('task')) {
            foreach ($project->tasks as $task) {
                $newTask = $task->replicate();
                $newTask->project_id = $newProject->id;
                $newTask->save();

                if ($request->has('same_assignee') && $task->users->count()) {
                    $newTask->users()->sync($task->users->pluck('id')->toArray());
                }

                if ($request->has('sub_task')) {
                    foreach ($task->subTasks as $subTask) {
                        $newSubTask = $subTask->replicate();
                        $newSubTask->task_id = $newTask->id;
                        $newSubTask->save();
                    }
                }
            }
        }

        // duplicate milestones
        if ($request->has('milestone')) {
            foreach ($project->milestones as $milestone) {
                $newMilestone = $milestone->replicate();
                $newMilestone->project_id = $newProject->id;
                $newMilestone->save();
            }
        }

        // duplicate files
        if ($request->has('file')) {
            foreach ($project->files as $file) {
                $newFile = $file->replicate();
                $newFile->project_id = $newProject->id;
                $newFile->save();
            }
        }

        return redirect()->route('projects.index')->with('success', 'Project duplicated successfully!');
    }

    public function publicGantt($projectId)
    {
        $project = Project::with('tasks')->findOrFail($projectId);
        $this->authorizeProjectAccess($project);

        return view('admin.projects.gantt-public', compact('project'));
    }

    // Show archived projects
    public function archive()
    {
        $projects = Project::onlyTrashed()->get();
        return view('admin.projects.archive', compact('projects'));
    }

    public function bulkArchive(Request $request)
    {
        abort_unless($this->canManageProjects(), 403);
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|distinct',
        ]);

        $count = (new Project())->getConnection()->transaction(function () use ($validated) {
            $projects = Project::whereIn('id', $validated['ids'])->lockForUpdate()->get();
            abort_unless($projects->count() === count($validated['ids']), 422, 'Some selected projects are unavailable. Refresh the list and try again.');
            foreach ($projects as $project) {
                $project->delete();
            }
            return $projects->count();
        });

        return response()->json(['success' => true, 'archived' => $count]);
    }

    // Archive a project (soft delete)
    public function archiveProject(Project $project)
    {
        $project->delete();
        return redirect()->route('projects.index')->with('success', 'Project archived successfully!');
    }

    public function projectCalendar()
    {
        $projects = Project::all();

        $events = $projects->map(function ($p) {
            return [
                'title' => $p->project_name ?? $p->name,
                'start' => $p->start_date,
                'end' => $p->deadline ?? $p->start_date,
                'url' => route('projects.show', $p->id),
            ];
        })->values();

        return view('admin.projects.calendar', compact('events'));
    }

    // Restore a project
    public function restore($id)
    {
        $project = Project::withTrashed()->findOrFail($id);

        if($project->trashed()){
            $project->restore();
            return redirect()->route('projects.index')->with('success', 'Project restored successfully!');
        }

        return redirect()->route('projects.index')->with('info', 'Project was not archived.');
    }

    public function updatePaidStatus(Request $request)
    {
        $request->validate([
            'leave_id' => 'required|exists:leaves,id',
            'paid' => 'required|in:0,1',
        ]);

        $leave = Leave::findOrFail($request->leave_id);
        $leave->paid = $request->paid;
        $leave->save();

        return response()->json([
            'success' => true,
            'message' => 'Leave status updated successfully!',
            'paid_status' => $leave->paid == 1 ? 'Paid' : 'Unpaid'
        ]);
    }

  public function bulkStatus(Request $request)
{
    abort_unless($this->canManageProjects(), 403);

    $request->validate([
        'ids' => 'required|array',
        'ids.*' => 'integer|exists:projects,id',
        'status' => 'required|string|max:50'
    ]);

    $ids = $request->ids;
    $status = $request->status;

    DB::beginTransaction();
    try {
        $projects = Project::whereIn('id', $ids)->get();

        foreach ($projects as $project) {
            $old = $project->status;
            $project->status = $status;
            $project->save();
            $this->recordProjectUpdate($project, $status, (int) ($project->completion_percent ?? 0), $project->remarks, auth()->id());

            ProjectActivity::create([
                'project_id' => $project->id,
                'activity' => auth()->user()->name . ' changed project status from ' . ($old ?? 'n/a') . ' to ' . $status,
            ]);

            UserActivity::create([
                'company_id' => auth()->user()->company_id ?? 1,
                'user_id' => auth()->id(),
                'activity' => 'Bulk status update: project ' . $project->name . ' -> ' . $status,
            ]);
        }

        DB::commit();

        return response()->json([
            'success' => true,
            'updated' => $projects->count(),
            'status' => $status
        ]);
    } catch (\Throwable $e) {
        DB::rollBack();
        Log::error('bulkStatus failed: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Bulk update failed'
        ], 500);
    }
}
    
    
public function toggleStatus(Request $request, $id)
{
    if (! auth()->check()) {
        return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
    }

    $raw = (string) $request->input('status', '');

    // canonical DB enum values (exact)
    $allowed = [
        'pending',
        'not started',
        'in progress',
        'on hold',
        'completed',
        'reopened',
        'delayed',
    ];

    // map incoming variants to canonical DB enum values
    $map = [
        // not started
        'pending' => 'pending',
        'not started' => 'not started',
        'notstarted'  => 'not started',
        'not-started' => 'not started',
        'not_started' => 'not started',

        // in progress
        'in progress' => 'in progress',
        'inprogress'  => 'in progress',
        'in-progress' => 'in progress',
        'in_progress' => 'in progress',

        // on hold
        'on hold' => 'on hold',
        'onhold'  => 'on hold',
        'on-hold' => 'on hold',
        'on_hold' => 'on hold',

        // completed / finished
        'completed' => 'completed',
        'complete'  => 'completed',
        'finished'  => 'completed',
        'done'      => 'completed',
        'reopened'  => 'reopened',
        'delayed'   => 'delayed',
        'delay'     => 'delayed',

        // canceled/cancelled -> map to on hold (DB has no cancelled/canceled)
        'canceled'  => 'on hold',
        'cancelled' => 'on hold',
        'cancel'    => 'on hold',

        // common UI extras -> map sensibly
        'active'    => 'in progress', // active -> in progress
        'inactive'  => 'on hold',     // inactive -> on hold
    ];

    $key = strtolower(trim(preg_replace('/\s+/', ' ', $raw)));

    if ($key === '') {
        return response()->json([
            'success' => false,
            'message' => 'Status is required.',
            'errors' => ['status' => ['Status is required.']],
        ], 422);
    }

    if (! isset($map[$key])) {
        return response()->json([
            'success' => false,
            'message' => 'Invalid status value.',
            'errors' => ['status' => ['Invalid status. Allowed: ' . implode(', ', $allowed)]],
        ], 422);
    }

    $status = $map[$key]; // mapped canonical DB value

    DB::beginTransaction();
    try {
        $project = Project::with('users:id')->findOrFail($id);
        $this->authorizeProjectAccess($project);

        $oldStatus = $project->status;

        if ($oldStatus === $status) {
            DB::rollBack();
            return response()->json([
                'success' => true,
                'message' => 'Status unchanged.',
                'status' => $project->status,
            ]);
        }

        $project->status = $status;
        $project->save();
        $this->recordProjectUpdate($project, $status, (int) ($project->completion_percent ?? 0), $project->remarks, auth()->id());

        // explicit activity logging to avoid mass assignment issues
        $pa = new ProjectActivity();
        $pa->project_id = $project->id;
        $pa->activity = (auth()->user()->name ?? 'System') .
                        ' changed project status from "' . ($oldStatus ?? 'N/A') . '" to "' . $project->status . '"';
        $pa->save();

        $ua = new UserActivity();
        $ua->company_id = auth()->user()->company_id ?? 1;
        $ua->user_id = auth()->id();
        $ua->activity = 'Changed status of project "' . ($project->name ?? $project->id) . '" to "' . $project->status . '"';
        $ua->save();

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Project status updated.',
            'status' => $project->status,
        ]);
    } catch (\Throwable $e) {
        DB::rollBack();
        Log::error('Failed to update project status: ' . $e->getMessage(), [
            'project_id' => $id,
            'user_id' => auth()->id(),
            'attempted_status_raw' => $raw,
            'mapped_status' => $status ?? null,
        ]);

        return response()->json(['success' => false, 'message' => 'Failed to update project status. See server logs for details.'], 500);
    }
}

public function storeUpdate(Request $request, Project $project)
{
    $this->authorizeProjectAccess($project);

    $user = auth()->user();
    $isEmployee = strtolower((string) $user?->role) === 'employee';

    if ($isEmployee) {
        $project->loadMissing('users:id');
        abort_unless($project->users->contains('id', $user->id), 403);
    } else {
        abort_unless($user && $this->canManageProjects(), 403);
    }

    $validated = $request->validate([
        'status' => ['required', Rule::in(['pending', 'not started', 'in progress', 'on hold', 'completed', 'delayed'])],
        'progress' => ['required', 'integer', 'min:0', 'max:100'],
        'remarks' => ['nullable', 'string', 'max:3000'],
    ]);

    DB::transaction(function () use ($project, $validated, $user) {
        $project->forceFill([
            'status' => $validated['status'],
            'completion_percent' => $validated['progress'],
            'remarks' => $validated['remarks'] ?? $project->remarks,
        ])->save();

        $this->recordProjectUpdate($project, $validated['status'], (int) $validated['progress'], $validated['remarks'] ?? null, $user->id);

        ProjectActivity::create([
            'project_id' => $project->id,
            'activity' => $user->name . ' updated project status to ' . $validated['status'] . ' with ' . $validated['progress'] . '% progress.',
        ]);
    });

    return back()->with('success', 'Project update saved successfully.');
}



public function bulkDelete(Request $request)
{
    abort_unless($this->canManageProjects(), 403);

    $ids = $request->input('ids', []);

    if (empty($ids)) {
        return response()->json([
            'success' => false,
            'message' => 'No project ids provided.',
        ], 422);
    }

    $deletedCount = Project::whereIn('id', $ids)->forceDelete(); // <- HARD delete

    return response()->json([
        'success' => true,
        'deleted' => $deletedCount,
    ]);
}

private function canManageProjects(?Project $project = null): bool
{
    $user = auth()->user();
    if (! $user || ! $user->company_id) {
        return false;
    }
    if (in_array(strtolower((string) $user->role), ['admin', 'hr', 'manager'], true)) {
        return true;
    }
    return $project
        && (int) $project->project_manager_id === (int) $user->id
        && $user->isWorkforceActive();
}

public function closeReopened(Request $request, $id)
{
    \App\Services\ClientPortalSchema::ensure();
    $project = Project::findOrFail($id);
    \App\Services\TenantScope::authorizeCompany($project->company_id);
    abort_unless($this->canManageProjects($project), 403, 'Only Admin, HR, or the active Project Manager can re-close a reopened project.');

    $validated = $request->validate([
        'closure_notes' => 'nullable|string|max:1500',
    ]);

    try {
        app(\App\Services\ProjectReopeningService::class)->closeReopenedProject(
            $project,
            auth()->user(),
            $validated['closure_notes'] ?? null
        );
    } catch (\DomainException $e) {
        return redirect()->back()->with('error', $e->getMessage());
    }

    return redirect()->back()->with('success', 'Reopened project verified and marked Completed.');
}

private function authorizeProjectAccess(Project $project): void
{
    $user = auth()->user();

    if (! $user || ! $user->company_id) {
        abort(403);
    }

    \App\Services\TenantScope::authorizeCompany($project->company_id);

    if ($this->canManageProjects($project)) {
        return;
    }

    if (in_array(strtolower((string) $user->role), ['employee', 'developer', 'dev'], true)) {
        $project->loadMissing('users:id', 'tasks.assignees:id');
        $inUsers = $project->users->contains('id', $user->id);
        $inTasks = $project->tasks->contains(fn ($task) => $task->assignees->contains('id', $user->id)
            || in_array((string) $user->id, explode(',', (string) $task->assigned_to), true));
        abort_unless($inUsers || $inTasks, 403);
        return;
    }

    abort(403);
}

private function syncProjectAssignments(Project $project, array $employeeIds): void
{
    $existingIds = $project->users()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
    $sync = [];

    foreach (collect($employeeIds)->filter()->unique() as $employeeId) {
        $employeeId = (int) $employeeId;
        if (! in_array($employeeId, $existingIds, true)) {
            $candidate = User::where('company_id', $project->company_id)->find($employeeId);
            if (! $candidate || strtolower((string) $candidate->role) === 'client' || ! $candidate->isWorkforceActive()) {
                throw new \InvalidArgumentException('Inactive or resigned employees cannot be newly assigned to a project.');
            }
        }
        $sync[$employeeId] = [
            'assigned_by' => auth()->id(),
            'assigned_at' => now(),
            'role' => 'Project Member',
        ];
    }

    $project->users()->sync($sync);
}

private function recordProjectUpdate(Project $project, ?string $status, int $progress, ?string $remarks, ?int $updatedBy): void
{
    ProjectUpdate::create([
        'project_id' => $project->id,
        'employee_id' => auth()->user()?->role === 'employee' ? auth()->id() : null,
        'status' => $status,
        'progress' => max(0, min(100, $progress)),
        'remarks' => $remarks,
        'updated_by' => $updatedBy,
    ]);
}

public function import(Request $request)
{
    abort_unless($this->canManageProjects(), 403);

    $request->validate([
        'project_import' => ['required', 'file', 'mimes:csv,txt', 'max:4096'],
    ]);

    $handle = fopen($request->file('project_import')->getRealPath(), 'r');
    if (! $handle) {
        return back()->withErrors(['project_import' => 'Unable to read the uploaded CSV file.']);
    }

    $header = fgetcsv($handle);
    if (! $header) {
        fclose($handle);
        return back()->withErrors(['project_import' => 'CSV file is empty.']);
    }

    $columns = array_map(fn ($value) => strtolower(trim((string) $value)), $header);
    $created = 0;
    $allowedStatuses = ['not started', 'in progress', 'on hold', 'completed'];

    DB::beginTransaction();
    try {
        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($columns, array_pad($row, count($columns), null));
            $name = trim((string) ($data['name'] ?? $data['project name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $status = strtolower(trim((string) ($data['status'] ?? 'not started')));
            if (! in_array($status, $allowedStatuses, true)) {
                $status = 'not started';
            }

            $projectCode = trim((string) ($data['project_code'] ?? $data['code'] ?? ''));
            if ($projectCode !== '' && Project::where('project_code', $projectCode)->exists()) {
                $projectCode = null;
            }

            Project::create([
                'name' => $name,
                'project_code' => $projectCode ?: null,
                'client_id' => filled($data['client_id'] ?? null) ? (int) $data['client_id'] : null,
                'description' => $data['description'] ?? null,
                'start_date' => filled($data['start_date'] ?? null) ? $data['start_date'] : null,
                'deadline' => filled($data['deadline'] ?? null) ? $data['deadline'] : null,
                'status' => $status,
                'completion_percent' => max(0, min(100, (int) ($data['completion_percent'] ?? $data['progress'] ?? 0))),
            ]);

            $created++;
        }

        fclose($handle);
        DB::commit();

        return redirect()->route('projects.index')->with('success', $created . ' project(s) imported successfully.');
    } catch (\Throwable $e) {
        fclose($handle);
        DB::rollBack();
        Log::error('Project import failed: ' . $e->getMessage());

        return back()->withErrors(['project_import' => 'Project import failed. Please check the CSV format.']);
    }
}
}
