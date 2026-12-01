<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Project;
use App\Models\User;
use App\Models\TaskLabel;
use App\Models\TaskCategory;
use App\Models\TaskUpdate;
use App\Models\Country;
use App\Models\Department;
use App\Models\Designation;
use App\Models\ParentDepartment;
use App\Models\ProjectMilestone;
use App\Models\TaskNote;
use App\Notifications\TaskAssignedNotification;
use App\Models\UserActivity;
use App\Services\SystemNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB; // Add this line to import DB facade
use Carbon\Carbon;

class TaskController extends Controller
{
  


public function index(Request $request, ?Project $project = null) 
{
    \App\Services\TaskPrioritySchema::ensure();
    $query = Task::with(['project', 'assignees', 'subTasks.assignee', 'timers', 'finishedTimers', 'latestUpdate.user'])
        ->whereNull('parent_id');
    $user = auth()->user();
    $canManageTasks = $this->canCreateWorkItems();

    if ($user && ! $canManageTasks) {
        $visibleUserIds = $user->visibleEmployeeIds()->push($user->id)->unique()->values();
        $query->where(function ($taskScope) use ($visibleUserIds) {
            $taskScope->whereHas('assignees', function ($assignees) use ($visibleUserIds) {
                $assignees->whereIn('users.id', $visibleUserIds);
            });

            foreach ($visibleUserIds as $visibleUserId) {
                $taskScope->orWhereRaw('FIND_IN_SET(?, assigned_to)', [$visibleUserId]);
            }
        });
    }

    // Filter by project
    if ($project) {
        $query->where('project_id', $project->id);
    }

    // Search filter
    if ($request->filled('search')) {
        $query->where(function ($q) use ($request) {
            $q->where('title', 'like', '%' . $request->search . '%')
              ->orWhere('id', $request->search)
              ->orWhere('task_short_code', $request->search)
              ->orWhere('description', 'like', '%' . $request->search . '%');
        });
    }

    // Status filter
    if ($request->filled('status')) {
        if ($request->status === 'pending') {
            $query->where('status', '!=', 'Completed');
        } else {
            $query->where('status', $request->status);
        }
    }

    // Date filters
    if ($request->filled('start_date') && $request->filled('end_date')) {
        // Range filter
        $query->whereBetween('due_date', [
            $request->start_date,
            $request->end_date
        ]);
    } elseif ($request->filled('start_date') && !$request->filled('end_date')) {
        // Exact match if only start_date provided
        $query->whereDate('due_date', $request->start_date);
    } elseif ($request->filled('end_date') && !$request->filled('start_date')) {
        // Exact match if only end_date provided
        $query->whereDate('due_date', $request->end_date);
    }

    // Exclude completed tasks
    if ($request->boolean('exclude_completed')) {
        $query->where('status', '!=', 'Completed');
    }

    if ($request->filled('employee_id')) {
        $query->whereHas('assignees', function ($assignees) use ($request) {
            $assignees->where('users.id', $request->employee_id);
        });
    }

    if (! $project && $request->filled('project_id')) {
        $query->where('project_id', $request->project_id);
    }

    if ($request->filled('priority')) {
        $query->where('priority', $request->priority);
    }

    $tasks = $query->orderBy('created_at', 'desc')->get();
    $employees = User::where('role', 'employee')->orderBy('name')->get();
    $projects = Project::orderBy('name')->get();

    return view('admin.tasks.index', compact('tasks', 'project', 'employees', 'projects'));
}



public function getAssignedToUsersAttribute()
{
    if (!$this->assigned_to) return collect(); // return empty collection if null

    $ids = explode(',', $this->assigned_to);
    return \App\Models\User::whereIn('id', $ids)->get();
}
public function create(Request $request)
{
    \App\Services\ClientPortalSchema::ensure();

    $duplicateTask = null;
    $assignedUserIds = [];

    $projects = Project::when(auth()->user()?->company_id, fn ($q) => $q->where('company_id', auth()->user()->company_id))->get();
    $labels = TaskLabel::with('project')->get();
    $taskCategories = TaskCategory::all();
    $milestones = ProjectMilestone::all();

    $project = null;

    // If coming from a specific project page
    if ($request->filled('project_id')) {
        $project = Project::find($request->project_id);
        if ($project) {
            \App\Services\TenantScope::authorizeCompany($project->company_id);
        }
    }

    abort_unless($this->canCreateWorkItems($project), 403);

    $selectedTicketId = $request->query('ticket_id');
    $projectTickets = \App\Models\Ticket::where('company_id', auth()->user()?->company_id)
        ->when($project, fn ($q) => $q->where('project_id', $project->id))
        ->latest()
        ->get();

    // Handle duplication
    if ($request->has('duplicate_id')) {
        $duplicateTask = Task::with(['assignees', 'task_labels'])->findOrFail($request->duplicate_id);

        $project = $duplicateTask->project ?? null;
        $assignedUserIds = $duplicateTask->assignees()->pluck('users.id')->toArray();
    }

    // Load available tasks for dependency dropdown
    $tasks = Task::whereNull('parent_id')
        ->when($project, function ($query) use ($project, $duplicateTask) {
            $query->where('project_id', $project->id);
            if ($duplicateTask) {
                $query->where('id', '!=', $duplicateTask->id); // exclude itself
            }
        })
        ->get();

    // departments, designations, countries, etc.
    $departments = Department::with('parent')->latest()->get();
    $designations = Designation::all();
    $users = User::where('company_id', auth()->user()?->company_id)
        ->whereRaw('LOWER(role) IN (?, ?, ?)', ['employee', 'developer', 'dev'])
        ->whereNull('archived_at')
        ->orderBy('name')
        ->get()
        ->filter->isWorkforceActive()
        ->values();
    $countries = Country::forForms();
    $employee = null;
    $prtdepartments = ParentDepartment::latest()->get();

    // Generate next task code (use duplicateTask code if duplicating)
    if ($duplicateTask && !empty($duplicateTask->task_short_code)) {
        $generatedTaskCode = $duplicateTask->task_short_code;
    } else {
        // get next auto-increment for tasks table
        $row = DB::select("SHOW TABLE STATUS LIKE 'tasks'");
        $nextId = $row && isset($row[0]->Auto_increment) ? $row[0]->Auto_increment : (Task::max('id') + 1);
        $generatedTaskCode = 'TASK_' . str_pad($nextId, 3, '0', STR_PAD_LEFT);
    }

    return view('admin.tasks.create', compact(
        'projects',
        'users',
        'tasks',
        'project',
        'projectTickets',
        'selectedTicketId',
        'labels',
        'taskCategories',
        'milestones',
        'duplicateTask',
        'assignedUserIds',
        'departments','designations','countries','employee','prtdepartments',
        'generatedTaskCode'      // <-- pass to view
    ));
}



//     public function create(Request $request)
// {
//     $projects = Project::all();
//     $users = User::all();
//     $tasks = Task::whereNull('parent_id')->get();
//     $labels = TaskLabel::with('project')->get();
//     $taskCategories =TaskCategory::all();
//     $milestones = ProjectMilestone::all();

//     $project = null;
//     if ($request->has('project_id')) {
//         $project = Project::find($request->project_id);
//         $tasks = Task::where('project_id', $project->id)->whereNull('parent_id')->get();
//     }

//     return view('admin.tasks.create', compact('projects', 'users', 'tasks', 'project','labels','taskCategories','milestones'));
// }

 public function store(Request $request)
{
   $user = auth()->user();
   $role = strtolower((string) $user?->role);
   $hasStaticRole = in_array($role, ['admin', 'hr', 'manager', 'administrator', 'superadmin'], true)
       || \Illuminate\Support\Facades\Auth::guard('super_admin')->check();
   if (! $hasStaticRole && (! $user || ! $user->company_id || ! $user->isWorkforceActive())) {
       abort(403);
   }
   $this->validateTaskDates($request);
   \App\Services\ClientPortalSchema::ensure();
   $project = $request->filled('project_id') ? Project::find($request->project_id) : null;
   if ($project) {
       \App\Services\TenantScope::authorizeCompany($project->company_id);
   }
   abort_unless($this->canCreateWorkItems($project), 403);
   \App\Services\TaskFormSchema::ensure();
   \App\Services\TaskPrioritySchema::ensure();
   \App\Services\TaskLabelsSchema::ensure();

    if ($request->has('assigned_to') && !is_array($request->assigned_to)) {
        $request->merge(['assigned_to' => array_filter(explode(',', (string) $request->assigned_to))]);
    }

    if (! $request->filled('task_short_code')) {
        $row = DB::select("SHOW TABLE STATUS LIKE 'tasks'");
        $nextId = $row && isset($row[0]->Auto_increment) ? $row[0]->Auto_increment : (Task::max('id') + 1);
        $request->merge(['task_short_code' => 'TASK_' . str_pad($nextId, 3, '0', STR_PAD_LEFT)]);
    }

    $request->validate([
        'task_short_code'  => 'required|string|max:255',
        'title'             => 'required|string|max:255',
        'project_id'        => 'required|exists:projects,id',
        'start_date'        => 'nullable|date',
        'due_date'          => $request->boolean('without_due_date') ? 'nullable' : 'nullable|date',
        'assigned_to'       => 'required|array|min:1',
        'assigned_to.*'     => 'required|integer|exists:users,id',
        'description'       => 'nullable|string',
        'task_labels'       => 'nullable|array',
        'task_labels.*'     => 'exists:task_label_list,id',
        'milestone_id'      => 'nullable|integer',
        'board_column_id'   => 'nullable|integer',
        'is_private'        => 'nullable',
        'billable'          => 'nullable',
        'repeat'            => 'nullable',
        'estimate_hours'    => 'nullable|integer|min:0',
        'estimate_minutes'  => 'nullable|integer|min:0',
        'repeat_complete'   => 'nullable|boolean',
        'repeat_count'      => 'nullable|integer',
        'repeat_type'       => 'nullable|in:day,week,month,year',
        'repeat_cycles'     => 'nullable|integer',
        'dependent_task_id' => 'nullable|integer',
        'priority'          => 'nullable|in:low,medium,high',
        'progress'          => 'nullable|integer|min:0|max:100',
        'remarks'           => 'nullable|string|max:2000',
        'category_id'       => 'nullable|integer',
        'parent_id'         => 'nullable|integer',
        'ticket_id'         => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('tenant.tickets', 'id')->where('company_id', auth()->user()?->company_id)],
        'status'            => 'nullable|in:Waiting for Approval,To Do,Doing,Incomplete,Completed',
        'image_url' => [
            'nullable',
            'file',
            'mimes:jpg,jpeg,png,pdf,docx,xlsx,txt,zip',
            function ($attribute, $value, $fail) {
                $extension = strtolower($value->getClientOriginalExtension());
                if (in_array($extension, ['exe', 'sql'])) {
                    $fail("Files with the .$extension extension are not allowed.");
                }
            },
        ]
    ]);

    if ($request->filled('ticket_id')) {
        $linkedTicket = \App\Models\Ticket::where('company_id', auth()->user()?->company_id)->findOrFail($request->ticket_id);
        abort_unless((int) $linkedTicket->project_id === (int) $request->project_id, 422, 'Ticket must belong to the selected project.');
    }

    $assigneeIds = collect((array) $request->assigned_to)->map(fn ($id) => (int) $id)->filter()->unique()->values();
    foreach ($assigneeIds as $assigneeId) {
        $assigneeUser = User::where('company_id', auth()->user()?->company_id)->findOrFail($assigneeId);
        abort_if(strtolower((string) $assigneeUser->role) === 'client', 422, 'Clients cannot be assigned internal tasks.');
        abort_unless($assigneeUser->isWorkforceActive(), 422, "Cannot assign task to inactive/resigned employee: {$assigneeUser->name}");
    }

    $profileImagePath = null;

    // Handle profile image upload
    if ($request->hasFile('image_url')) {
        $image = $request->file('image_url');
        $imageName = time() . '-' . $image->getClientOriginalName();
        $targetDir = public_path('admin/uploads/task-files');
        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }
        $image->move($targetDir, $imageName);
        $profileImagePath = 'admin/uploads/task-files/' . $imageName;
    }

    $task = Task::create([
        'task_short_code'   => $request->task_short_code,
        'company_id'        => auth()->user()?->company_id,
        'title'             => $request->title,
        'project_id'        => $request->project_id,
        'start_date'        => $request->start_date,
        'due_date'          => $request->boolean('without_due_date') ? null : $request->due_date,
        'assigned_to'       => $request->filled('assigned_to') ? (int) collect($request->assigned_to)->first() : null,
        'created_by'        => auth()->id(),
        'description'       => $request->description,
        'remarks'           => $request->remarks,
        'task_labels'       => $request->has('task_labels') ? implode(',', (array)$request->task_labels) : null,
        'milestone_id'      => $request->milestone_id,
        'board_column_id'   => $request->board_column_id ?? $this->boardColumnForStatus($request->status ?? 'To Do'),
        'is_private'        => $request->has('is_private'),
        'billable'          => $request->has('billable'),
        'estimate_hours'    => $request->estimate_hours,
        'estimate_minutes'  => $request->estimate_minutes,
        'repeat'            => $request->has('repeat'),
        'repeat_complete'   => $request->has('repeat_complete'),
        'repeat_count'      => $request->repeat_count,
        'repeat_type'       => $request->repeat_type ?? 'day',
        'repeat_cycles'     => $request->repeat_cycles,
        'dependent_task_id' => $request->dependent_task_id,
        'image_url'         => $profileImagePath,
        'priority'          => $request->priority ?? 'medium',
        'progress'          => 0,
        'category_id'       => $request->category_id,
        'parent_id'         => $request->parent_id,
        'ticket_id'         => $request->ticket_id,
        'status'            => 'To Do',
        'is_completed'      => 0,
    ]);

    if ($task->ticket_id) {
        \App\Models\TicketActivity::create([
            'ticket_id' => $task->ticket_id,
            'project_id' => $task->project_id,
            'user_id' => auth()->id(),
            'assigned_to' => $task->assigned_to,
            'type' => 'Task Linked',
            'content' => (auth()->user()->name ?? 'PM') . ' created linked task: ' . $task->title,
            'is_client_visible' => true,
        ]);
    }

    try {
        UserActivity::create([
            'company_id' => auth()->user()?->company_id,
            'user_id'    => auth()->id(),
            'activity'   => 'Updated task: ' . $task->title,
        ]);
    } catch (\Throwable $e) {
        \Log::warning('UserActivity failed: ' . $e->getMessage());
    }

    if ($request->has('assigned_to')) {
        try {
            $this->syncTaskAssignees($task, (array) $request->assigned_to);
            if ($project) {
                $existingMemberIds = $project->users()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
                $attachData = [];
                foreach ((array) $request->assigned_to as $memberId) {
                    $memberId = (int) $memberId;
                    if (! in_array($memberId, $existingMemberIds, true)) {
                        $attachData[$memberId] = [
                            'assigned_by' => auth()->id(),
                            'assigned_at' => now(),
                            'role' => 'Project Member',
                        ];
                    }
                }
                if (! empty($attachData)) {
                    $project->users()->attach($attachData);
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('syncTaskAssignees failed: ' . $e->getMessage());
        }

        // 🔔 Send notification to each assigned user
        try {
            foreach ((array) $request->assigned_to as $userId) {
                $user = User::find($userId);
                if ($user) {
                    $user->notify(new TaskAssignedNotification($task, auth()->user(), 'employee'));
                }
            }

            SystemNotificationService::notifyAllRoles(
                'Task Assigned',
                auth()->user()->name . ' assigned task "' . $task->title . '".',
                route('tasks.show', $task->id),
                ['task_id' => $task->id, 'project_id' => $task->project_id, 'type' => 'task_assigned', 'icon' => 'fa-tasks', 'color' => 'primary']
            );
        } catch (\Throwable $e) {
            \Log::warning('Task notification failed: ' . $e->getMessage());
        }
    }

    // Redirect based on button clicked
    if ($request->input('action') === 'save_add_more') {
        return redirect()->back()->with('success', 'Task created. Add another.');
    }

    if ($request->boolean('embedded_task_form')) {
        $request->session()->flash('success', 'Task created successfully.');
        return response()->view('admin.tasks.partials.created');
    }

    // Redirect to project board if coming from board
    if ($request->has('redirect_to_board') && $request->input('redirect_to_board') == 'yes') {
        return redirect()->route('projects.tasks.board', $request->project_id)
                         ->with('success', 'Task created successfully.');
    }

    return redirect()->route('tasks.index')->with('success', 'Task created successfully.');
}

  public function edit(Task $task)
{
    \App\Services\ClientPortalSchema::ensure();
    abort_unless($this->canCreateWorkItems($task->project), 403);
    $task->load(['assignees']); // eager load to avoid null

    $projects = Project::all();
    $labels = TaskLabel::with('project')->get();
    $taskCategories = TaskCategory::all();
    $milestones = ProjectMilestone::all();
    $project = $task->project ?? null;
    

    $tasks = Task::whereNull('parent_id')
    ->where('id', '!=', $task->id)
    ->when($project, function ($query) use ($project) {
        $query->where('project_id', $project->id);
    })
    ->get();
    $assignedUserIds = $task->assignees()->pluck('users.id')->toArray();
    
        $designations = Designation::all();
         $departments = Department::with('parent')->latest()->get();
        $users = User::where('company_id', auth()->user()?->company_id)
            ->whereRaw('LOWER(role) IN (?, ?, ?)', ['employee', 'developer', 'dev'])
            ->whereNull('archived_at')
            ->orderBy('name')
            ->get()
            ->filter->isWorkforceActive()
            ->values();
       $countries = Country::forForms();
       $employee = null;
       $prtdepartments = ParentDepartment::latest()->get();

    return view('admin.tasks.edit', compact(
        'task',
        'projects',
        'users',
        'labels',
        'taskCategories',
        'tasks',
        'project',
        'milestones', 'assignedUserIds',
        'departments','designations','countries','employee','prtdepartments'
    ));
}


public function update(Request $request, Task $task)
{
    $user = auth()->user();
    $role = strtolower((string) $user?->role);
    $hasStaticRole = in_array($role, ['admin', 'hr', 'manager', 'administrator', 'superadmin'], true)
        || \Illuminate\Support\Facades\Auth::guard('super_admin')->check();
    if (! $hasStaticRole && (! $user || ! $user->company_id || ! $user->isWorkforceActive())) {
        abort(403);
    }
    $this->validateTaskDates($request);
    \App\Services\ClientPortalSchema::ensure();
    abort_unless($this->canCreateWorkItems($task->project), 403);
    \App\Services\TaskFormSchema::ensure();
    \App\Services\TaskPrioritySchema::ensure();
    \App\Services\TaskLabelsSchema::ensure();
    // Only employees change status here (see $newStatus below); for others it is ignored, so not validated.
    $statusEditable = strtolower((string) auth()->user()?->role) === 'employee';

    $request->validate([
        'task_short_code'  => 'required|string|max:255',
        'title'             => 'required|string|max:255',
        'project_id'        => 'required|exists:projects,id',
        'start_date'        => 'nullable|date',
        'due_date' => $request->boolean('without_due_date') ? 'nullable' : 'nullable|date',
        'assigned_to'       => 'required|array|min:1',
        'assigned_to.*'     => 'required|integer|exists:users,id',
        'description'       => 'nullable|string',
        'task_labels'       => 'nullable|array',
        'task_labels.*'     => 'exists:task_label_list,id',
        'milestone_id'      => 'nullable|integer',
        'board_column_id'   => 'nullable|integer',
        'is_private'        => 'nullable',
        'billable'          => 'nullable',
        'repeat'            => 'nullable',
        'estimate_hours'    => 'nullable|integer|min:0',
        'estimate_minutes'  => 'nullable|integer|min:0',
        'repeat_complete'   => 'nullable|boolean',
        'repeat_count'      => 'nullable|integer',
        'repeat_type'       => 'nullable|in:day,week,month,year',
        'repeat_cycles'     => 'nullable|integer',
        'dependent_task_id' => 'nullable|integer',
        'priority'          => 'nullable|in:low,medium,high',
        'progress'          => 'nullable|integer|min:0|max:100',
        'remarks'           => 'nullable|string|max:2000',
        'category_id'       => 'nullable|integer',
        'parent_id'         => 'nullable|integer',
        'status'            => $statusEditable ? 'nullable|in:Waiting for Approval,To Do,Doing,Incomplete,Completed' : 'nullable',
        'image_url' => [
            'nullable',
            'file',
            'mimes:jpg,jpeg,png,pdf,docx,xlsx,txt,zip', // allowed file types
            function ($attribute, $value, $fail) {
                $extension = strtolower($value->getClientOriginalExtension());
                if (in_array($extension, ['exe', 'sql'])) {
                    $fail("Files with the .$extension extension are not allowed.");
                }
            },
        ]

    ]);

    // Handle file update
    $profileImagePath = $task->image_url;

    if ($request->hasFile('image_url')) {
        // Delete old file
        if ($task->image_url && file_exists(public_path($task->image_url))) {
            unlink(public_path($task->image_url));
        }

        $image = $request->file('image_url');
        $imageName = time() . '-' . $image->getClientOriginalName();
        $image->move(public_path('admin/uploads/task-files'), $imageName);
        $profileImagePath = 'admin/uploads/task-files/' . $imageName;
    }

    // Ensure newly added assignees are active same-company workforce
    $existingAssigneeIds = $task->assignees()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
    foreach (collect((array) $request->assigned_to)->map(fn ($id) => (int) $id)->filter()->unique() as $assigneeId) {
        if (! in_array($assigneeId, $existingAssigneeIds, true)) {
            $assigneeUser = User::where('company_id', auth()->user()?->company_id)->findOrFail($assigneeId);
            abort_if(strtolower((string) $assigneeUser->role) === 'client', 422, 'Clients cannot be assigned internal tasks.');
            abort_unless($assigneeUser->isWorkforceActive(), 422, "Cannot assign task to inactive/resigned employee: {$assigneeUser->name}");
        }
    }

    $isEmployee = in_array(strtolower((string) auth()->user()?->role), ['employee', 'developer', 'dev'], true);
    $newStatus = $isEmployee ? ($request->status ?? $task->status) : $task->status;
    $newProgress = $isEmployee ? $request->integer('progress', (int) ($task->progress ?? 0)) : (int) ($task->progress ?? 0);
    $newBoardColumn = $isEmployee ? ($request->board_column_id ?? $this->boardColumnForStatus($newStatus)) : $task->board_column_id;
    $isCompleted = $newStatus === 'Completed' ? 1 : 0;
    $completedOn = $newStatus === 'Completed' ? ($task->completed_on ?: now()) : null;

    $task->update([
        'task_short_code'  => $request->task_short_code,
        'title'             => $request->title,
        'project_id'        => $request->project_id,
        'start_date'        => $request->start_date,
        'due_date'          => $request->boolean('without_due_date') ? null : $request->due_date,
        'assigned_to'       => $request->filled('assigned_to') ? (int) collect($request->assigned_to)->first() : null,
        'description'       => $request->description,
        'remarks'           => $request->remarks,
        'task_labels'       => $request->has('task_labels') ? implode(',', $request->task_labels) : null,
        'milestone_id'      => $request->milestone_id,
        'board_column_id'   => $newBoardColumn,
        'is_private'        => $request->has('is_private'),
        'billable'          => $request->has('billable'),
        'estimate_hours'    => $request->estimate_hours,
        'estimate_minutes'  => $request->estimate_minutes,
        'repeat'            => $request->has('repeat'),
        'repeat_complete'   => $request->has('repeat_complete'),
        'repeat_count'      => $request->repeat_count,
        'repeat_type'       => $request->repeat_type ?? ($task->repeat_type ?: 'day'),
        'repeat_cycles'     => $request->repeat_cycles,
        'dependent_task_id' => $request->dependent_task_id,
        'image_url'         => $profileImagePath,
        'priority'          => $request->priority ?? 'medium',
        'progress'          => $newProgress,
        'category_id'       => $request->category_id,
        'parent_id'         => $request->parent_id,
        'status'            => $newStatus,
        'is_completed'      => $isCompleted,
        'completed_on'      => $completedOn,
    ]);
    
    UserActivity::create([
    'company_id' => auth()->user()->company_id,
    'user_id' => auth()->id(),
    'activity' => 'Updated task: ' . $task->title,
]);


    // Sync assigned users
    if ($request->has('assigned_to')) {
    $this->syncTaskAssignees($task, $request->assigned_to);

    try {
        foreach ($request->assigned_to as $userId) {
            $user = User::find($userId);
            if ($user) {
                $user->notify(new TaskAssignedNotification($task, auth()->user(), 'employee'));
            }
        }

        SystemNotificationService::notifyAllRoles(
            'Task Updated',
            auth()->user()->name . ' updated task "' . $task->title . '".',
            route('tasks.show', $task->id),
            ['task_id' => $task->id, 'project_id' => $task->project_id, 'type' => 'task_updated', 'icon' => 'fa-tasks', 'color' => 'info']
        );
    } catch (\Throwable $e) {
        \Log::warning('Task update notification failed: ' . $e->getMessage());
    }
}


    return redirect()->route('projects.tasks.index', $task->project_id)
                     ->with('success', 'Task updated successfully.');
}


    public function destroy(Task $task)
    {
        abort_unless($this->canCreateWorkItems(), 403);

        $task->delete();
        return redirect()->route('tasks.index')->with('success', 'Task deleted successfully.');
    }

    private function checkAndCompleteParentTask(Task $subTask)
    {
        if ($subTask->parent_id) {
            $parent = Task::find($subTask->parent_id);
            if ($parent) {
                $allSubTasksCompleted = Task::where('parent_id', $parent->id)
                    ->where('is_completed', false)
                    ->doesntExist();

                if ($allSubTasksCompleted) {
                    $parent->is_completed = true;
                    $parent->save();
                }
            }
        }
    }

    private function uncompleteParentTaskIfNeeded(Task $subTask)
    {
        if ($subTask->parent_id) {
            $parent = Task::find($subTask->parent_id);
            if ($parent && $parent->is_completed) {
                $parent->is_completed = false;
                $parent->save();
            }
        }
    }

public function getTasksByProject($projectId)
{
    // Fetch only tasks (and sub-tasks if needed) for the given project
    $tasks = Task::where('project_id', $projectId)
    ->with('subTasks') // if subTasks() relation exists in Task model
    ->get();


    return response()->json($tasks);
}

// taskoard
public function taskBoard(Project $project)
{
    $tasks = Task::with(['assignee']) // no nesting needed
                 ->where('project_id', $project->id);

    if (strtolower((string) auth()->user()?->role) === 'employee') {
        $this->applyEmployeeTaskScope($tasks, auth()->user());
    }

    $tasks = $tasks->get(); // get all tasks (main, sub, sub-sub)

    $users = User::all();

    return view('admin.tasks.board', compact('tasks', 'project', 'users'));
}


public function updateStatus(Request $request, Task $task)
{
    \Log::info("TASK UPDATE", ['task_id' => $task->id, 'new_status' => $request->status]);

    $currentUser = auth()->user();
    if (! $currentUser) {
        return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
    }

    if (in_array(strtolower((string) $currentUser->role), ['admin', 'manager', 'hr'], true)) {
        return response()->json([
            'success' => false,
            'message' => 'Progress and status of tasks can only be updated by the assigned employee.',
        ], 403);
    }

    $isAssigned = $task->assignees()->where('users.id', $currentUser->id)->exists()
        || collect(explode(',', (string) $task->assigned_to))->contains((string) $currentUser->id);

    if (! $isAssigned) {
        return response()->json([
            'success' => false,
            'message' => 'You are not assigned to this task.',
        ], 403);
    }

    $request->validate([
        'status' => 'required|in:Waiting for Approval,To Do,Doing,Incomplete,Completed',
        'progress' => 'nullable|integer|min:0|max:100',
        'remarks' => 'nullable|string|max:2000',
    ]);

    // ❗ Rule: If marking a parent task as 'Completed', check all sub-tasks
    if ($request->status === 'Completed') {
        // Sub-task completion lives in sub_tasks.status ("incomplete" / "complete"); there is no is_completed column.
        $pendingSubTasks = $task->subTasks()
            ->whereRaw("LOWER(COALESCE(status, '')) NOT IN ('complete', 'completed', 'done')")
            ->count();

        if ($pendingSubTasks) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot mark this task as Completed while ' . $pendingSubTasks . ' sub-task' . ($pendingSubTasks === 1 ? ' is' : 's are')
                    . ' still pending. Mark ' . ($pendingSubTasks === 1 ? 'it' : 'them') . ' complete in the Sub Tasks tab first.',
            ], 422);
        }
    }

    // ✅ Sync completion
    $this->applyTaskStatus($task, $request->status, $request->has('progress') ? $request->integer('progress') : null, $request->remarks);
    $this->recordTaskUpdate($task, $request->status, $task->progress, $request->remarks);

    SystemNotificationService::notifyAllRoles(
        'Task Status Updated',
        auth()->user()->name . ' changed task "' . $task->title . '" to ' . $task->status . ' (' . ($task->progress ?? 0) . '% progress)',
        route('tasks.show', $task->id),
        ['task_id' => $task->id, 'project_id' => $task->project_id, 'type' => 'task_status_updated', 'icon' => 'fa-tasks', 'color' => 'info']
    );

    $project = $task->project;
    if ($project) {
        $project->recalculateProgressAndStatus();
        $project->refresh();
    }

    if ($task->status === 'Completed') {
        $this->notifyTicketManagerOnTaskCompletion($task);
    }

    return response()->json([
        'success' => true,
        'status' => $task->status,
        'progress' => (int) ($task->progress ?? 0),
        'completed_on' => $task->completed_on ? Carbon::parse($task->completed_on)->format('M d, Y') : '--',
        'remarks' => $task->remarks,
        'project_id' => $project?->id,
        'project_progress' => (int) ($project?->completion_percent ?? 0),
        'project_status' => $project?->status,
        'message' => 'Task updated successfully to ' . $task->status . ' (' . ($task->progress ?? 0) . '%)',
    ]);
}

public function togglePin(Task $task)
{
    $this->authorizeTaskAccess($task);

    $task->forceFill(['is_pinned' => ! (bool) $task->is_pinned])->save();

    return response()->json([
        'success' => true,
        'is_pinned' => (bool) $task->is_pinned,
    ]);
}




public function storeLabel(Request $request)
{
    $request->validate([
        'label_name' => 'required|string|max:255',
        'color_code' => 'required|string|max:7', // e.g. #FF0000
        'description' => 'nullable|string',
        'project_id' => 'nullable|exists:projects,id',
    ]);

    $label = new TaskLabel();
    $label->name = $request->label_name;
    $label->color_code = $request->color_code;
    $label->description = $request->description;
    $label->project_id = $request->project_id;
    $label->save();

    return response()->json([
        'status' => 'success',
        'label' => $label
    ]);
}

// public function show(Task $task)
// {
//     $task->load(['project', 'assignee', 'parent','notes.user',
//     'activityLogs.user','subTasks.assignee','tasktimeLogs.user','activityLogs.subTask']);
//     return view('admin.tasks.show', compact('task'));
// }

public function show(Task $task)
{
    $this->authorizeTaskAccess($task);

    $task->load([
        'project', 'ticket', 'assignee', 'assignees', 'createdBy', 'latestUpdate.user', 'updates.user', 'parent',
        'notes.user',
        'activityLogs.user',
        'subTasks.assignee',
        'tasktimeLogs.user', // from task_timers
         'category'
    ]);

    // Merge and sort both logs manually
    $history = collect();

    // Add task_history entries
    foreach ($task->activityLogs as $log) {
        $history->push([
            'type' => 'history',
            'user' => $log->user->name ?? 'System',
            'description' => $log->details ?? $log->description,
            'subtask' => optional($log->subTask)->title,
            'created_at' => $log->created_at,
        ]);
    }

    // Add task_timer entries
    foreach ($task->tasktimeLogs as $log) {
        if ($log->start_time) {
            $history->push([
                'type' => 'timer',
                'user' => $log->user->name ?? 'Unknown',
                'description' => 'Timer started',
                'created_at' => $log->start_time,
            ]);
        }

        if ($log->pause_time) {
            $history->push([
                'type' => 'timer',
                'user' => $log->user->name ?? 'Unknown',
                'description' => 'Timer paused',
                'created_at' => $log->pause_time,
            ]);
        }

        if ($log->end_time) {
            $history->push([
                'type' => 'timer',
                'user' => $log->user->name ?? 'Unknown',
                'description' => 'Timer stopped',
                'created_at' => $log->end_time,
            ]);
        }
    }

    // Sort all by time (desc)
    $history = $history->sortByDesc('created_at');

    return view('admin.tasks.show', compact('task', 'history'));
}


public function markComplete(Task $task)
{
    $this->authorizeTaskAccess($task);
    $this->applyTaskStatus($task, 'Completed', 100, null);
    $this->recordTaskUpdate($task, 'Completed', 100, null);
    $this->notifyTicketManagerOnTaskCompletion($task);

    return redirect()->back()->with('success', 'Task marked as completed.');
}


public function uploadFile(Request $request, Task $task)
{
    $request->validate([
        'attachment' => 'required|file|max:2048', // max 2MB
    ]);

    if ($request->hasFile('attachment')) {
        // Delete old file if exists
        if ($task->image_url && file_exists(public_path($task->image_url))) {
            unlink(public_path($task->image_url));
        }

        // Upload new file to public/admin/uploads/task-files
        $file = $request->file('attachment');
        $fileName = time() . '-' . $file->getClientOriginalName();
        $file->move(public_path('admin/uploads/task-files'), $fileName);

        // Save to DB
        $task->image_url = 'admin/uploads/task-files/' . $fileName;
        $task->save();

        return redirect()->back()->with('success', 'File uploaded successfully.');
    }

    return redirect()->back()->with('error', 'No file was uploaded.');
}

public function deleteFile(Task $task)
{
    if ($task->image_url && file_exists(public_path($task->image_url))) {
        unlink(public_path($task->image_url));
        $task->image_url = null;
        $task->save();
    }

    return redirect()->back()->with('success', 'File deleted.');
}



public function storeNote(Request $request, $taskId)
{
    $request->validate([
        'note' => 'required|string|max:2000',
    ]);

    TaskNote::create([
        'task_id' => $taskId,
        'user_id' => auth()->id(),
        'note' => $request->note,
        'added_by' => auth()->id(),
        'last_updated_by' => auth()->id(),
    ]);

    return back()->with('success', 'Note added successfully.');
}

public function calendarView(Request $request)
{
    $query = Task::with(['project', 'assignee']);

    if (strtolower((string) auth()->user()?->role) === 'employee') {
        $this->applyEmployeeTaskScope($query, auth()->user());
    }

    // ✅ Status filter
    if ($request->filled('status') && $request->status !== 'all') {
        if ($request->status === 'not finished') {
            $query->where('status', '!=', 'Completed');
        } else {
            $query->where('status', $request->status);
        }
    }

    // ✅ Project filter
    if ($request->filled('project_id') && $request->project_id !== 'all') {
        $query->where('project_id', $request->project_id);
    }

    // ✅ Search filter
    if ($request->filled('search')) {
        $query->where('title', 'like', '%' . $request->search . '%');
    }

    $tasks = $query->get()->map(function ($task) {
        return [
            'title' => $task->title,
            'start' => $task->start_date ?? $task->due_date,
            'end'   => $task->due_date,
            'url'   => route('tasks.show', $task->id),
            'color' => $task->status === 'Completed' ? '#198754' : '#0d6efd',
        ];
    });

    return view('admin.tasks.calendar', [
        'tasks' => $tasks,
        'projects' => Project::all(), // for project dropdown
    ]);
}

public function userTaskBoard(Request $request, ?User $user = null)
{
    $query = Task::with(['assignee']);
    $currentUser = auth()->user();
    $user = $user ?: $currentUser;

    // Filter by assigned user
    // $query->where('assigned_to', $user->id);
    if ($currentUser && strtolower((string) $currentUser->role) === 'employee') {
        $user = $currentUser;
        $this->applyEmployeeTaskScope($query, $currentUser);
    }

    // Optional filters
    if ($request->filled('search')) {
        $query->where(function($q) use ($request) {
            $q->where('title', 'like', '%'.$request->search.'%')
              ->orWhere('description', 'like', '%'.$request->search.'%');
        });
    }

    if ($request->filled('start_date') && $request->filled('end_date')) {
        $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
    }

    $tasks = $query->get();
    $users = User::all();

    // ✅ Define board columns (statuses)
    $statuses = ['Incomplete', 'To Do', 'Doing', 'Completed', 'Waiting for Approval'];

    return view('admin.tasks.user-board', compact('tasks', 'user', 'users', 'statuses'));
}
// TaskController.php

public function waitingApproval(Request $request)
{
    $query = Task::with(['project', 'assignee']);

    // Project filter
    // if ($request->filled('project_id')) {
    //     $query->where('project_id', $request->project_id);
    // }

    // Assigned to filter
    // if ($request->filled('assigned_to')) {
    //     $query->where('assigned_to', $request->assigned_to);
    // }

    // Duration filter (start_date to end_date)
    if ($request->filled('duration')) {
        $dates = explode(' to ', $request->duration);
        if(count($dates) == 2) {
            $query->whereBetween('start_date', [$dates[0], $dates[1]]);
        }
    }

    // Search filter
    if ($request->filled('search')) {
        $query->where('title', 'like', '%' . $request->search . '%');
    }

    // Only waiting for approval
    $tasks = $query->where('status', 'Waiting for Approval')->get();

    // Pass projects & employees for filters
    $projects = Project::all();
    $employees = User::all();

    return view('admin.tasks.waiting-approval', compact('tasks', 'projects', 'employees'));
}

public function bulkStatusUpdate(Request $request)
{
    abort_unless($this->canCreateWorkItems(), 403);

    $request->validate([
        'ids' => 'required|array',
        'ids.*' => 'integer|exists:tasks,id',
        'status' => 'required|in:Waiting for Approval,To Do,Doing,Incomplete,Completed',
    ]);

    Task::whereIn('id', $request->ids)->get()->each(function (Task $task) use ($request) {
        $this->applyTaskStatus($task, $request->status, $request->status === 'Completed' ? 100 : null, null);
        $this->recordTaskUpdate($task, $request->status, $task->progress, null);
    });

    return response()->json(['success' => true]);
}
public function bulkDelete(Request $request)
{
    abort_unless($this->canCreateWorkItems(), 403);

    $request->validate([
        'ids'   => 'required|array',
        'ids.*' => 'integer|exists:tasks,id',
    ]);

    $ids = $request->ids;

    $deleted = Task::whereIn('id', $ids)->delete(); // number of deleted rows

    // If called via AJAX (Bulk Delete button)
    if ($request->ajax()) {
        return response()->json([
            'success' => true,
            'deleted' => $deleted,
        ]);
    }

    // Fallback if you ever call it via normal form submit
    if ($deleted === 0) {
        return back()->with('error', 'No tasks deleted.');
    }

    return back()->with('success', 'Selected tasks deleted successfully.');
}

private function validateTaskDates(Request $request): void
{
    if ($request->boolean('without_due_date')) {
        $request->merge(['due_date' => null]);
    }

    $request->validate([
        'start_date' => 'nullable|date',
        'due_date' => $request->filled('start_date')
            ? 'nullable|date|after_or_equal:start_date'
            : 'nullable|date',
    ], [
        'due_date.after_or_equal' => 'The due date must be equal to or later than the start date.',
    ]);
}

private function canCreateWorkItems(?Project $project = null): bool
{
    $user = auth()->user();
    if (! $user) {
        return \Illuminate\Support\Facades\Auth::guard('super_admin')->check();
    }
    $role = strtolower((string) $user->role);
    if (in_array($role, ['admin', 'hr', 'manager', 'administrator', 'superadmin'], true)
        || \Illuminate\Support\Facades\Auth::guard('super_admin')->check()) {
        return true;
    }
    if (! $user->company_id || ! $user->isWorkforceActive()) {
        return false;
    }
    if ($project) {
        return (int) $project->project_manager_id === (int) $user->id;
    }
    return Project::where('company_id', $user->company_id)
        ->where('project_manager_id', $user->id)
        ->exists();
}

private function notifyTicketManagerOnTaskCompletion(Task $task): void
{
    if (! $task->ticket_id) {
        return;
    }
    $ticket = \App\Models\Ticket::with(['project.projectManager', 'forwardedPm'])->find($task->ticket_id);
    if (! $ticket) {
        return;
    }

    \App\Models\TicketActivity::create([
        'ticket_id' => $ticket->id,
        'project_id' => $ticket->project_id,
        'user_id' => auth()->id(),
        'assigned_to' => $ticket->agent_id,
        'status' => $ticket->status,
        'priority' => $ticket->priority,
        'type' => 'Task Completed',
        'content' => (auth()->user()->name ?? 'Developer') . ' completed task "' . $task->title . '". Ready for PM review.',
        'is_client_visible' => true,
    ]);

    $recipients = collect();
    if ($ticket->forwardedPm && $ticket->forwardedPm->isWorkforceActive()) {
        $recipients->push($ticket->forwardedPm);
    } elseif ($ticket->project?->resolvedActiveProjectManager()) {
        $recipients->push($ticket->project->resolvedActiveProjectManager());
    }
    $recipients = $recipients->merge(SystemNotificationService::admins((int) $ticket->company_id))->unique('id');
    if ($recipients->isNotEmpty()) {
        SystemNotificationService::notifyUser(
            $recipients,
            'Ticket Task Completed: ' . $ticket->reference_code,
            (auth()->user()->name ?? 'Developer') . ' completed task "' . $task->title . '" on ticket ' . $ticket->reference_code . '.',
            route('tickets.show', $ticket->id),
            ['ticket_id' => $ticket->id, 'project_id' => $ticket->project_id, 'type' => 'ticket_task_completed', 'icon' => 'fa-check']
        );
    }
}

private function boardColumnForStatus(?string $status): int
{
    return [
        'Incomplete' => 1,
        'To Do' => 2,
        'Doing' => 3,
        'Completed' => 4,
        'Waiting for Approval' => 5,
    ][$status ?: 'To Do'] ?? 2;
}

private function syncTaskAssignees(Task $task, array $userIds): void
{
    $syncData = collect($userIds)
        ->filter()
        ->unique()
        ->mapWithKeys(fn ($userId) => [
            (int) $userId => [
                'assigned_by' => auth()->id(),
                'assigned_at' => now(),
            ],
        ])
        ->all();

    $task->assignees()->sync($syncData);
}

private function applyTaskStatus(Task $task, string $status, ?int $progress = null, ?string $remarks = null): void
{
    $task->status = $status;
    $task->board_column_id = $this->boardColumnForStatus($status);
    $task->is_completed = $status === 'Completed' ? 1 : 0;
    $task->completed_on = $status === 'Completed' ? ($task->completed_on ?: now()) : null;

    if ($progress !== null) {
        $task->progress = max(0, min(100, $progress));
    } elseif ($status === 'Completed') {
        $task->progress = 100;
    }

    if ($remarks !== null) {
        $task->remarks = $remarks;
    }

    $task->save();
}

private function recordTaskUpdate(Task $task, ?string $status, ?int $progress, ?string $remarks): void
{
    TaskUpdate::create([
        'task_id' => $task->id,
        'user_id' => auth()->id(),
        'status' => $status,
        'progress' => $progress ?? (int) ($task->progress ?? 0),
        'remarks' => $remarks,
    ]);
}

private function authorizeTaskAccess(Task $task): void
{
    if ($this->canCreateWorkItems($task->project)) {
        return;
    }

    $user = auth()->user();

    abort_unless(
        $user && (
            $task->assignees()->where('users.id', $user->id)->exists()
            || collect(explode(',', (string) $task->assigned_to))->contains((string) $user->id)
        ),
        403
    );
}

private function applyEmployeeTaskScope($query, User $user): void
{
    $query->where(function ($employeeTasks) use ($user) {
        $employeeTasks->whereHas('assignees', function ($assignees) use ($user) {
            $assignees->where('users.id', $user->id);
        })->orWhereRaw('FIND_IN_SET(?, assigned_to)', [$user->id]);
    });
}

}
