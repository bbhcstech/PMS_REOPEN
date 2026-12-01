<?php

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\Admin\AppraisalController;
use App\Models\{Appraisal, AppSetting, User};
use App\Services\{AppraisalPolicy, CompanyContext, TenantScope, WorkforceAccess};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Blade, DB, Schema};

config(['database.default' => 'tenant', 'database.connections.tenant' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'app.timezone' => 'Asia/Kolkata']);
DB::purge('tenant');
Carbon::setTestNow(Carbon::parse('2026-10-14 12:00:00', 'Asia/Kolkata'));
$app->instance(CompanyContext::class, new class extends CompanyContext {
    public function current() { return new class { public int $id = 1; public function hasFeature($slug) { return true; } }; }
});

Schema::create('users', function ($t) {
    $t->id();
    $t->integer('company_id');
    $t->string('name');
    $t->string('email');
    $t->string('role');
    $t->boolean('is_active')->default(true);
    $t->boolean('login_allowed')->default(true);
    $t->integer('company_staff_role_id')->nullable();
    $t->string('designation')->nullable();
    $t->date('joining_date')->nullable();
    $t->text('archived_at')->nullable();
    $t->text('profile_image')->nullable();
});
Schema::create('company_staff_roles', function ($t) {
    $t->id();
    $t->integer('company_id');
    $t->string('name');
    $t->string('access_role');
});
DB::table('company_staff_roles')->insert(['id' => 10, 'company_id' => 1, 'name' => 'Tech Lead', 'access_role' => 'employee']);
Schema::create('designations', function ($t) {
    $t->id();
    $t->integer('company_id')->nullable();
    $t->integer('added_by')->nullable();
    $t->string('name');
    $t->integer('level')->nullable();
});
Schema::create('departments', function ($t) { $t->id(); $t->string('name'); });
Schema::create('employee_details', function ($t) {
    $t->id();
    $t->integer('user_id');
    $t->integer('company_id')->nullable();
    $t->integer('reporting_to')->nullable();
    $t->integer('designation_id')->nullable();
    $t->integer('department_id')->nullable();
    $t->date('joining_date')->nullable();
});
Schema::create('modules', function ($t) { $t->id(); $t->string('slug'); $t->boolean('is_active')->default(true); });
DB::table('modules')->insert(['slug' => 'appraisal', 'is_active' => true]);
Schema::create('role_permissions', function ($t) {
    $t->id(); $t->string('role'); $t->integer('module_id');
    foreach (['view', 'create', 'edit', 'delete', 'approve', 'export', 'assign'] as $action) $t->boolean('can_'.$action)->default(false);
    $t->timestamps();
});
Schema::create('app_settings', function ($t) { $t->id(); $t->string('key'); $t->string('value'); $t->timestamps(); });
AppSetting::updateOrCreate(['key' => 'perf_appraisal_cycle'], ['value' => 'Monthly']);
Schema::create('attendances', function ($t) { $t->id(); $t->integer('company_id'); $t->integer('user_id'); $t->date('date'); $t->string('status'); $t->timestamp('archived_at')->nullable(); });
Schema::create('tasks', function ($t) {
    $t->id(); $t->integer('company_id'); $t->integer('project_id')->nullable(); $t->string('assigned_to');
    $t->date('due_date')->nullable(); $t->date('start_date')->nullable(); $t->boolean('is_completed')->default(false);
    $t->string('status'); $t->timestamp('completed_on')->nullable(); $t->timestamps();
});
Schema::create('assigned_task_user', function ($t) { $t->integer('task_id'); $t->integer('user_id'); });
foreach (['2026_08_15_000006_create_appraisals_table.php', '2026_10_08_000004_add_deleted_at_to_appraisals_table.php', '2026_10_14_000002_add_appraisal_policy_snapshot.php'] as $file) {
    (require database_path('migrations/tenant/'.$file))->up();
}

DB::table('users')->insert([
    ['id' => 1, 'company_id' => 1, 'role' => 'admin', 'company_staff_role_id' => null, 'name' => 'Company Admin', 'email' => 'admin@example.test', 'is_active' => 1],
    ['id' => 2, 'company_id' => 1, 'role' => 'hr', 'company_staff_role_id' => null, 'name' => 'HR Lead', 'email' => 'hr@example.test', 'is_active' => 1],
    ['id' => 3, 'company_id' => 1, 'role' => 'employee', 'company_staff_role_id' => null, 'name' => 'Person 3', 'email' => 'p3@example.test', 'is_active' => 1],
    ['id' => 4, 'company_id' => 1, 'role' => 'manager', 'company_staff_role_id' => null, 'name' => 'Person 4', 'email' => 'p4@example.test', 'is_active' => 1],
    ['id' => 7, 'company_id' => 1, 'role' => 'employee', 'company_staff_role_id' => null, 'name' => 'Subordinate One', 'email' => 'sub1@example.test', 'is_active' => 1],
    ['id' => 8, 'company_id' => 1, 'role' => 'developer', 'company_staff_role_id' => null, 'name' => 'Dev Subordinate', 'email' => 'devsub@example.test', 'is_active' => 1],
    ['id' => 9, 'company_id' => 1, 'role' => 'employee', 'company_staff_role_id' => 10, 'name' => 'Custom Role Lead', 'email' => 'lead@example.test', 'is_active' => 1],
    ['id' => 10, 'company_id' => 1, 'role' => 'client', 'company_staff_role_id' => null, 'name' => 'Client User', 'email' => 'client@example.test', 'is_active' => 1],
    ['id' => 11, 'company_id' => 2, 'role' => 'employee', 'company_staff_role_id' => null, 'name' => 'Foreign Sub', 'email' => 'foreign@example.test', 'is_active' => 1],
]);

DB::table('employee_details')->insert([
    ['user_id' => 7, 'company_id' => 1, 'reporting_to' => 3],
    ['user_id' => 8, 'company_id' => 1, 'reporting_to' => 4],
    ['user_id' => 9, 'company_id' => 1, 'reporting_to' => 3],
    ['user_id' => 2, 'company_id' => 1, 'reporting_to' => 3],  // HR excluded even if set
    ['user_id' => 11, 'company_id' => 2, 'reporting_to' => 3], // Foreign tenant excluded
]);

$check = function ($condition, $message) {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};
$denied = function ($call, $status = 403) use ($check) {
    try {
        $call();
        throw new RuntimeException('Unauthorized action succeeded');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
        $check($e->getStatusCode() === $status, "Expected status {$status}, got {$e->getStatusCode()}");
    }
};

// Verify Blade compiles cleanly
token_get_all(app('blade.compiler')->compileString(file_get_contents(resource_path('views/admin/appraisal/under-me.blade.php'))), TOKEN_PARSE);

$controller = new AppraisalController;
$canSeeSidebarLink = function (User $user): bool {
    return app(\App\Services\EmployeeUnderMeService::class)->canAccess($user);
};

// Only HR and Client must NOT see or access Employee Under me
foreach ([2, 10] as $blockedId) {
    $blockedUser = User::findOrFail($blockedId);
    Auth::guard('web')->setUser($blockedUser);
    $check(! $canSeeSidebarLink($blockedUser), "User {$blockedId} ({$blockedUser->role}) must not see Employee Under me in sidebar");
    $denied(fn () => $controller->underMe(Request::create('/employee-under-me', 'GET')));
    $denied(fn () => $controller->saveSubordinateBehaviour(Request::create('/employee-under-me/behaviour', 'POST', [
        'employee_id' => 7, 'appraisal_period' => '2026-10', 'teamwork_score' => 8, 'communication_score' => 8, 'punctuality_score' => 8, 'behaviour_remarks' => 'Test',
    ])));
}

// Admin, employee, manager, developer, custom company staff role MUST see Employee Under me
foreach ([1, 3, 4, 8, 9] as $allowedId) {
    $u = User::findOrFail($allowedId);
    $check($canSeeSidebarLink($u), "User {$allowedId} ({$u->role}) must see Employee Under me in sidebar");
}

// Verify Admin (user 1) can access underMe cleanly
Auth::guard('web')->setUser(User::findOrFail(1));
$adminUnderMe = $controller->underMe(Request::create('/employee-under-me', 'GET', ['period' => '2026-10']))->getData();
$check(isset($adminUnderMe['treePayload']) && isset($adminUnderMe['availableLevels']), 'Admin workspace has access to Employee Under me with treePayload & designation levels');

// Employee Lead (user 3) sees ONLY active same-company non-HR subordinates reporting to user 3 (7 and 9, NOT 8, 2, 11)
$lead3 = User::findOrFail(3);
Auth::guard('web')->setUser($lead3);
$viewData3 = $controller->underMe(Request::create('/employee-under-me', 'GET', ['period' => '2026-10']))->getData();
$check($viewData3['employees']->pluck('id')->all() === [9, 7], 'User 3 Employee Under me shows only subordinates reporting to User 3 in same company (excluding HR & other company)');

// User 3 cannot rate non-subordinate (8), self (3), HR (2), or foreign user (11)
foreach ([8, 3, 2, 11] as $forbiddenTarget) {
    $denied(fn () => $controller->saveSubordinateBehaviour(Request::create('/employee-under-me/behaviour', 'POST', [
        'employee_id' => $forbiddenTarget,
        'appraisal_period' => '2026-10',
        'teamwork_score' => 8,
        'communication_score' => 8,
        'punctuality_score' => 8,
        'behaviour_remarks' => 'Should be denied.',
    ])));
}

// User 3 submits Cultural Behavioural appraisal for Subordinate One (7)
$controller->saveSubordinateBehaviour(Request::create('/employee-under-me/behaviour', 'POST', [
    'employee_id' => 7,
    'appraisal_period' => '2026-10',
    'teamwork_score' => 9,
    'communication_score' => 8,
    'punctuality_score' => 10,
    'behaviour_remarks' => 'Strong collaboration and timely communication.',
]));

// Manager (user 4) sees developer subordinate (8) and submits Cultural Behavioural appraisal
Auth::guard('web')->setUser(User::findOrFail(4));
$viewData4 = $controller->underMe(Request::create('/employee-under-me', 'GET', ['period' => '2026-10']))->getData();
$check($viewData4['employees']->pluck('id')->all() === [8], 'User 4 Employee Under me shows Dev Subordinate');
$controller->saveSubordinateBehaviour(Request::create('/employee-under-me/behaviour', 'POST', [
    'employee_id' => 8,
    'appraisal_period' => '2026-10',
    'teamwork_score' => 7,
    'communication_score' => 8,
    'punctuality_score' => 9,
    'behaviour_remarks' => 'Consistent sprint teamwork and conduct.',
]));

// Verify Cultural Behaviour Table under Appraisal fetches both ratings for Admin and HR
foreach ([1, 2] as $reviewerId) {
    Auth::guard('web')->setUser(User::findOrFail($reviewerId));
    $appraisalData = $controller->index(Request::create('/admin/hr/appraisal', 'GET', ['period' => '2026-10']))->getData();
    $behaviourHtml = Blade::render("@include('admin.appraisal.behaviour-table') @stack('appraisal-behaviour-modals')", $appraisalData);
    $check(str_contains($behaviourHtml, 'Subordinate One') && str_contains($behaviourHtml, '90.0 / 100') && str_contains($behaviourHtml, 'Strong collaboration and timely communication.') && str_contains($behaviourHtml, 'Rated by: Person 3'), "Cultural Behaviour Table shows Subordinate One rating for reviewer {$reviewerId}");
    $check(str_contains($behaviourHtml, 'Dev Subordinate') && str_contains($behaviourHtml, '80.0 / 100') && str_contains($behaviourHtml, 'Consistent sprint teamwork and conduct.') && str_contains($behaviourHtml, 'Rated by: Person 4'), "Cultural Behaviour Table shows Dev Subordinate rating for reviewer {$reviewerId}");
}

// Once Admin approves employee 7's appraisal, User 3 cannot alter approved scores from Employee Under me
Auth::guard('web')->setUser(User::findOrFail(1));
Appraisal::where('company_id', 1)->where('employee_id', 7)->where('appraisal_period', '2026-10')->update(['status' => 'approved']);
Auth::guard('web')->setUser($lead3);
$denied(fn () => $controller->saveSubordinateBehaviour(Request::create('/employee-under-me/behaviour', 'POST', [
    'employee_id' => 7,
    'appraisal_period' => '2026-10',
    'teamwork_score' => 5,
    'communication_score' => 5,
    'punctuality_score' => 5,
    'behaviour_remarks' => 'Attempt after approval.',
])), 422);

// Verify Designation-levelwise tree, level search, project stats, and project navigation
Schema::create('projects', function ($t) {
    $t->id();
    $t->integer('company_id');
    $t->integer('project_manager_id')->nullable();
    $t->string('name');
    $t->string('project_code')->nullable();
    $t->string('status')->default('in progress');
    $t->date('deadline')->nullable();
    $t->integer('completion_percent')->nullable();
    $t->timestamp('deleted_at')->nullable();
    $t->timestamps();
});
Schema::create('project_user', function ($t) {
    $t->id();
    $t->integer('project_id');
    $t->integer('user_id');
    $t->string('role')->nullable();
    $t->timestamps();
});
DB::table('designations')->insert([
    ['id' => 20, 'company_id' => 1, 'name' => 'Lead Architect', 'level' => 4],
    ['id' => 21, 'company_id' => 1, 'name' => 'Junior Engineer', 'level' => 1],
]);
DB::table('employee_details')->where('user_id', 9)->update(['designation_id' => 20]);
DB::table('employee_details')->where('user_id', 7)->update(['designation_id' => 21]);
DB::table('projects')->insert([
    ['id' => 101, 'company_id' => 1, 'name' => 'Alpha Portal', 'project_code' => 'PRJ-101', 'status' => 'in progress'],
    ['id' => 102, 'company_id' => 1, 'name' => 'Beta Migration', 'project_code' => 'PRJ-102', 'status' => 'completed'],
]);
DB::table('project_user')->insert([
    ['project_id' => 101, 'user_id' => 7],
    ['project_id' => 102, 'user_id' => 7],
]);

Auth::guard('web')->setUser($lead3);
$fullData = $controller->underMe(Request::create('/employee-under-me', 'GET', ['period' => '2026-10']))->getData();
$check($fullData['employees']->pluck('id')->all() === [9, 7], 'Employees ordered designation-levelwise (Level 4 before Level 1)');
$sub7Node = collect($fullData['treePayload']['nodes'])->firstWhere('id', 7);
$check($sub7Node && $sub7Node['projects_total'] === 2 && $sub7Node['projects_active'] === 1 && $sub7Node['projects_completed'] === 1, 'Tree node includes accurate associated, active, and completed project counts');
$check(str_contains($sub7Node['projects'][0]['url'] ?? '', route('projects.show', 101, false)) || str_contains($sub7Node['projects'][1]['url'] ?? '', route('projects.show', 101, false)), 'Project items link to Work > Projects > View Details (projects.show)');

$levelFiltered = $controller->underMe(Request::create('/employee-under-me', 'GET', ['period' => '2026-10', 'designation_level' => '4']))->getData();
$check($levelFiltered['employees']->pluck('id')->all() === [9], 'Search/filter by designation_level=4 returns only Level 4 employee');

$subProject101 = \App\Models\Project::findOrFail(101);
$check(app(\App\Services\EmployeeUnderMeService::class)->userCanViewSubordinateProject($lead3, $subProject101), 'Supervisor can open subordinate project View Details page');

// Verify updated Blade compiles cleanly
token_get_all(app('blade.compiler')->compileString(file_get_contents(resource_path('views/admin/appraisal/under-me.blade.php'))), TOKEN_PARSE);

Carbon::setTestNow();
echo "PASS: Employee Under me sidebar & route rules (Admin + all non-HR workspaces), reporting_to subtree, designation-levelwise tree & search, project stats & navigation, and Cultural Behaviour Table sync.\n";
