<?php

require dirname(__DIR__, 2) . '/vendor/autoload.php';
$app = require dirname(__DIR__, 2) . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\Admin\AppraisalController;
use App\Http\Controllers\EmployeeController;
use App\Models\{Company, Country, Department, Designation, EmployeeDetail, ParentDepartment, User};
use App\Services\{CompanyContext, GovernmentIdDobVerifier, OrganizationTreeService, ReportingHierarchy};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Hash, Notification, Schema, View};
use Illuminate\Validation\ValidationException;

config([
    'database.default' => 'tenant',
    'database.connections.tenant' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
    'database.connections.central' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
    'database.connections.session_db' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
    'session.driver' => 'array',
    'app.key' => 'base64:' . base64_encode(random_bytes(32)),
]);
DB::purge('tenant');
DB::purge('central');
DB::purge('session_db');
Schema::connection('session_db')->create('sessions', function ($t) {
    $t->string('id')->primary(); $t->unsignedBigInteger('user_id')->nullable();
    $t->string('ip_address', 45)->nullable(); $t->text('user_agent')->nullable();
    $t->text('payload')->nullable(); $t->integer('last_activity')->nullable();
});
Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00'));

$app->instance(CompanyContext::class, new class extends CompanyContext {
    public function current()
    {
        return new class extends Company {
            protected $table = 'companies';
            protected $attributes = ['id' => 1, 'name' => 'Acme', 'brand_name' => 'Acme', 'status' => 'active', 'settings' => '{}'];
            public function getForeignKey() { return 'company_id'; }
            public function hasFeature(string $slug): bool { return true; }
            public function isSuspended(): bool { return false; }
        };
    }
});

Schema::connection('central')->create('companies', function ($t) {
    $t->id(); $t->string('name'); $t->string('short_name')->nullable(); $t->string('employee_id_prefix')->nullable();
    $t->string('status')->default('active'); $t->text('settings')->nullable(); $t->softDeletes(); $t->timestamps();
});
Schema::connection('central')->create('company_subscriptions', function ($t) { $t->id(); $t->unsignedBigInteger('company_id')->nullable(); $t->string('status')->default('active'); $t->timestamps(); });
DB::connection('central')->table('companies')->insert(['id' => 1, 'name' => 'Acme', 'short_name' => 'ACM', 'employee_id_prefix' => 'ACM-EMP', 'status' => 'active', 'settings' => json_encode(['designation_max_level' => 7])]);

Schema::connection('tenant')->create('companies', function ($t) {
    $t->id(); $t->string('name'); $t->string('short_name')->nullable(); $t->string('employee_id_prefix')->nullable();
    $t->string('status')->default('active'); $t->text('settings')->nullable(); $t->softDeletes(); $t->timestamps();
});
DB::connection('tenant')->table('companies')->insert(['id' => 1, 'name' => 'Acme', 'short_name' => 'ACM', 'employee_id_prefix' => 'ACM-EMP', 'status' => 'active', 'settings' => json_encode(['designation_max_level' => 7])]);

Schema::connection('tenant')->create('users', function ($t) {
    $t->id(); $t->unsignedBigInteger('company_id'); $t->string('name'); $t->string('email'); $t->string('password');
    $t->string('mobile')->nullable(); $t->string('role')->default('employee'); $t->boolean('is_active')->default(true);
    $t->boolean('login_allowed')->default(true); $t->boolean('email_notifications')->default(true);
    $t->unsignedBigInteger('company_staff_role_id')->nullable(); $t->unsignedBigInteger('reports_to_id')->nullable();
    $t->unsignedBigInteger('manager_id')->nullable(); $t->unsignedBigInteger('hr_id')->nullable();
    $t->string('profile_image')->nullable(); $t->date('joining_date')->nullable(); $t->timestamp('archived_at')->nullable(); $t->timestamps();
});
Schema::connection('tenant')->create('company_staff_roles', function ($t) { $t->id(); $t->unsignedBigInteger('company_id'); $t->string('name'); $t->string('access_role'); $t->timestamps(); });
Schema::connection('tenant')->create('designations', function ($t) {
    $t->id(); $t->unsignedBigInteger('company_id')->nullable(); $t->string('name'); $t->string('unique_code')->nullable();
    $t->integer('level')->default(0); $t->string('status')->default('Active'); $t->unsignedBigInteger('added_by')->nullable();
    $t->unsignedBigInteger('last_updated_by')->nullable(); $t->timestamp('archived_at')->nullable(); $t->timestamps();
});
Schema::connection('tenant')->create('parent_departments', function ($t) { $t->id(); $t->unsignedBigInteger('company_id')->nullable(); $t->string('dpt_name'); $t->string('dpt_code')->nullable(); $t->string('status')->default('Active'); $t->timestamps(); });
Schema::connection('tenant')->create('departments', function ($t) { $t->id(); $t->unsignedBigInteger('company_id')->nullable(); $t->unsignedBigInteger('parent_dpt_id')->nullable(); $t->string('dpt_name'); $t->string('dpt_code')->nullable(); $t->string('status')->default('Active'); $t->timestamps(); });
Schema::connection('tenant')->create('countries', function ($t) { $t->id(); $t->string('name'); $t->string('code')->nullable(); $t->string('status')->default('Active'); $t->timestamps(); });
DB::connection('tenant')->table('countries')->insert(['id' => 1, 'name' => 'India', 'code' => 'IN', 'status' => 'Active']);

Schema::connection('tenant')->create('employee_details', function ($t) {
    $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('company_id')->nullable();
    $t->string('employee_id')->nullable(); $t->unsignedBigInteger('designation_id')->nullable();
    $t->unsignedBigInteger('parent_dpt_id')->nullable(); $t->unsignedBigInteger('department_id')->nullable();
    $t->unsignedBigInteger('reporting_to')->nullable(); $t->string('status')->default('Active');
    $t->boolean('login_allowed')->default(true); $t->boolean('email_notifications')->default(true);
    $t->date('joining_date')->nullable(); $t->date('dob')->nullable(); $t->date('exit_date')->nullable();
    $t->string('mobile')->nullable(); $t->string('country')->nullable(); $t->string('gender')->nullable();
    $t->string('language')->nullable(); $t->text('address')->nullable(); $t->text('about')->nullable();
    $t->string('employment_type')->nullable(); $t->string('business_address')->nullable();
    $t->string('cv_path')->nullable(); $t->string('government_id_card')->nullable();
    $t->string('government_id_verification_status')->nullable();
    $t->date('probation_end_date')->nullable(); $t->date('notice_start_date')->nullable(); $t->date('notice_end_date')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('appraisals', function ($t) { $t->id(); $t->unsignedBigInteger('company_id')->nullable(); $t->unsignedBigInteger('employee_id'); $t->unsignedBigInteger('reviewer_id')->nullable(); $t->string('period')->nullable(); $t->integer('behaviour_rating')->nullable(); $t->text('behaviour_comments')->nullable(); $t->string('status')->default('draft'); $t->timestamp('deleted_at')->nullable(); $t->timestamps(); });
Schema::connection('tenant')->create('app_settings', function ($t) { $t->id(); $t->string('key')->unique(); $t->text('value')->nullable(); $t->timestamps(); });
Schema::connection('tenant')->create('modules', function ($t) { $t->id(); $t->string('slug'); $t->boolean('is_active')->default(true); });
Schema::connection('tenant')->create('role_permissions', function ($t) { $t->id(); $t->string('role'); $t->unsignedBigInteger('module_id'); foreach (['view', 'create', 'edit', 'delete', 'approve', 'export', 'assign'] as $a) $t->boolean('can_' . $a)->default(true); $t->timestamps(); });
Schema::connection('tenant')->create('attendances', function ($t) { $t->id(); $t->unsignedBigInteger('company_id')->nullable(); $t->unsignedBigInteger('user_id'); $t->date('date'); $t->string('status'); $t->timestamp('archived_at')->nullable(); });
Schema::connection('tenant')->create('tasks', function ($t) { $t->id(); $t->unsignedBigInteger('company_id')->nullable(); $t->unsignedBigInteger('project_id')->nullable(); $t->string('assigned_to')->nullable(); $t->boolean('is_completed')->default(false); $t->string('status')->default('To Do'); $t->timestamp('completed_on')->nullable(); $t->timestamps(); });
Schema::connection('tenant')->create('assigned_task_user', function ($t) { $t->id(); $t->unsignedBigInteger('task_id'); $t->unsignedBigInteger('user_id'); });
Schema::connection('tenant')->create('notifications', function ($t) { $t->uuid('id')->primary(); $t->string('type'); $t->string('notifiable_type'); $t->unsignedBigInteger('notifiable_id'); $t->text('data'); $t->timestamp('read_at')->nullable(); $t->timestamps(); });
Schema::connection('tenant')->create('company_settings', function ($t) { $t->id(); $t->timestamps(); });
Schema::connection('tenant')->create('leaves', function ($t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->string('status')->default('pending'); $t->timestamps(); });
Schema::connection('tenant')->create('task_timers', function ($t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->timestamp('end_time')->nullable(); $t->timestamps(); });
Schema::connection('tenant')->create('sticky_notes', function ($t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->timestamp('completed_at')->nullable(); $t->timestamps(); });
Schema::connection('tenant')->create('holidays', function ($t) { $t->id(); $t->date('date')->nullable(); $t->timestamp('archived_at')->nullable(); });
Schema::connection('tenant')->create('projects', function ($t) { $t->id(); $t->unsignedBigInteger('company_id'); $t->string('name'); $t->string('status')->default('in progress'); $t->softDeletes(); $t->timestamps(); });
Schema::connection('tenant')->create('project_user', function ($t) { $t->id(); $t->unsignedBigInteger('project_id'); $t->unsignedBigInteger('user_id'); });
Schema::connection('central')->create('central_notifications', function ($t) { $t->id(); $t->unsignedBigInteger('company_id')->nullable(); $t->timestamp('read_at')->nullable(); $t->timestamps(); });

function check($cond, string $msg): void {
    if (! $cond) { fwrite(STDERR, "FAILED: {$msg}\n"); exit(1); }
}

$admin = User::create(['id' => 1, 'company_id' => 1, 'name' => 'Superman Admin', 'email' => 'admin@acme.test', 'password' => Hash::make('AdminPass!23'), 'role' => 'admin']);
Auth::login($admin);
Notification::fake();

$dIntern = Designation::create(['company_id' => 1, 'name' => 'Intern', 'level' => 0]);
$dJunior = Designation::create(['company_id' => 1, 'name' => 'Junior Dev', 'level' => 1]);
$dSenior = Designation::create(['company_id' => 1, 'name' => 'Senior Dev', 'level' => 2]);
$dLead = Designation::create(['company_id' => 1, 'name' => 'Tech Lead', 'level' => 3]);
$dDirector = Designation::create(['company_id' => 1, 'name' => 'Engineering Director', 'level' => 5]);
$dept = ParentDepartment::create(['company_id' => 1, 'dpt_name' => 'Engineering', 'dpt_code' => 'DEP-0001']);

$director = User::create(['id' => 2, 'company_id' => 1, 'name' => 'Pranto Howlader', 'email' => 'director@acme.test', 'password' => Hash::make('Pass!234'), 'role' => 'manager']);
EmployeeDetail::create(['company_id' => 1, 'user_id' => 2, 'employee_id' => 'ACM-EMP-0001', 'designation_id' => $dDirector->id, 'parent_dpt_id' => $dept->id, 'status' => 'Active', 'reporting_to' => $admin->id]);

$lead = User::create(['id' => 3, 'company_id' => 1, 'name' => 'Ironman Lead', 'email' => 'lead@acme.test', 'password' => Hash::make('Pass!234'), 'role' => 'employee']);
EmployeeDetail::create(['company_id' => 1, 'user_id' => 3, 'employee_id' => 'ACM-EMP-0002', 'designation_id' => $dLead->id, 'parent_dpt_id' => $dept->id, 'status' => 'Active', 'reporting_to' => $director->id]);

$junior = User::create(['id' => 4, 'company_id' => 1, 'name' => 'Junior Bob', 'email' => 'bob@acme.test', 'password' => Hash::make('Pass!234'), 'role' => 'employee']);
EmployeeDetail::create(['company_id' => 1, 'user_id' => 4, 'employee_id' => 'ACM-EMP-0003', 'designation_id' => $dJunior->id, 'parent_dpt_id' => $dept->id, 'status' => 'Active', 'reporting_to' => $lead->id]);

$intern = User::create(['id' => 5, 'company_id' => 1, 'name' => 'Intern Tim', 'email' => 'tim@acme.test', 'password' => Hash::make('Pass!234'), 'role' => 'employee']);
EmployeeDetail::create(['company_id' => 1, 'user_id' => 5, 'employee_id' => 'ACM-EMP-0004', 'designation_id' => $dIntern->id, 'parent_dpt_id' => $dept->id, 'status' => 'Active', 'reporting_to' => $junior->id]);

$clientUser = User::create(['id' => 6, 'company_id' => 1, 'name' => 'Client User', 'email' => 'c@acme.test', 'password' => Hash::make('Pass!234'), 'role' => 'client']);
$inactiveUser = User::create(['id' => 7, 'company_id' => 1, 'name' => 'Resigned Guy', 'email' => 'old@acme.test', 'password' => Hash::make('Pass!234'), 'role' => 'employee', 'is_active' => 0]);

$seniorPeer = User::create(['id' => 8, 'company_id' => 1, 'name' => 'Senior Peer', 'email' => 'peer@acme.test', 'password' => Hash::make('Pass!234'), 'role' => 'employee']);
EmployeeDetail::create(['company_id' => 1, 'user_id' => 8, 'employee_id' => 'ACM-EMP-0008', 'designation_id' => $dSenior->id, 'parent_dpt_id' => $dept->id, 'status' => 'Active', 'reporting_to' => $director->id]);

// 1. All active internal users appear in candidates list with designation & level, excluding clients & inactive
$candidates = ReportingHierarchy::candidatesForCompany(1);
check($candidates->count() === 6, 'Expected 6 active candidates across Admin, Manager, and Employee roles');
check(! $candidates->contains('id', $clientUser->id), 'Client excluded from Reporting To candidates');
check(! $candidates->contains('id', $inactiveUser->id), 'Inactive user excluded from Reporting To candidates');

$leadLabel = ReportingHierarchy::formatOptionLabel($candidates->firstWhere('id', 3));
check(str_contains($leadLabel, 'Ironman Lead') && str_contains($leadLabel, 'Tech Lead') && str_contains($leadLabel, 'Level 3'), 'Candidate option displays Name, Designation, and Level');

// 2. When designation Level 2 (Senior Dev) is selected, lower levels (0, 1) are discarded; same level (2) and higher levels (3, 5, Top Admin) remain!
check(! ReportingHierarchy::isEligibleManager($candidates->firstWhere('id', 5), 2), 'Intern (Level 0) discarded for Senior Dev (Level 2)');
check(! ReportingHierarchy::isEligibleManager($candidates->firstWhere('id', 4), 2), 'Junior (Level 1) discarded for Senior Dev (Level 2)');
check(ReportingHierarchy::isEligibleManager($candidates->firstWhere('id', 8), 2), 'Same-level Senior Peer (Level 2) allowed for Senior Dev (Level 2)');
check(ReportingHierarchy::isEligibleManager($candidates->firstWhere('id', 3), 2), 'Tech Lead (Level 3) eligible for Senior Dev (Level 2)');
check(ReportingHierarchy::isEligibleManager($candidates->firstWhere('id', 2), 2), 'Director (Level 5) eligible for Senior Dev (Level 2)');
check(ReportingHierarchy::isEligibleManager($candidates->firstWhere('id', 1), 2), 'Unleveled Admin remains eligible Top Authority');

// 3. Backend store rejects lower-level reporting_to and accepts higher-level authority
$empController = app(EmployeeController::class);
$govVerifier = app(GovernmentIdDobVerifier::class);

$lowerRejected = false;
try {
    $empController->store(Request::create('/employees', 'POST', [
        'name' => 'Senior Sam', 'company_id' => 1, 'email' => 'sam@acme.test',
        'mobile_country_code' => '+91', 'mobile' => '9876543210',
        'joining_date' => '2026-11-01', 'dob' => '1995-05-01',
        'designation_id' => $dSenior->id, 'parent_dpt_id' => $dept->id,
        'reporting_to' => $junior->id, // Level 1 < Level 2 -> MUST reject!
        'employee_id' => 'ACM-EMP-0005', 'user_role' => 'employee',
    ]), $govVerifier);
} catch (ValidationException $e) {
    $lowerRejected = isset($e->errors()['reporting_to']);
}
check($lowerRejected, 'Backend store rejects reporting_to to lower-level employee');

// Valid create under Tech Lead (Level 3)
$empController->store(Request::create('/employees', 'POST', [
    'name' => 'Senior Sam', 'company_id' => 1, 'email' => 'sam@acme.test',
    'mobile_country_code' => '+91', 'mobile' => '9876543210',
    'joining_date' => '2026-11-01', 'dob' => '1995-05-01',
    'designation_id' => $dSenior->id, 'parent_dpt_id' => $dept->id,
    'reporting_to' => $lead->id,
    'employee_id' => 'ACM-EMP-0005', 'user_role' => 'employee',
]), $govVerifier);
$sam = User::where('email', 'sam@acme.test')->first();
check($sam && (int) $sam->reports_to_id === $lead->id && (int) $sam->employeeDetail->reporting_to === $lead->id, 'Created employee reports to Level 3 Tech Lead on both users.reports_to_id and employee_details.reporting_to');

// 4. Edit Employee: rejecting lower level, and changing Reporting To to Director (Level 5) syncs ALL modules cleanly!
$editRejectResp = $empController->update(Request::create("/employees/{$sam->id}", 'PUT', [
    'employee_id' => 'ACM-EMP-0005', 'designation_id' => $dSenior->id,
    'name' => 'Senior Sam', 'company_id' => 1, 'email' => 'sam@acme.test',
    'mobile_country_code' => '+91', 'mobile' => '9876543210',
    'joining_date' => '2026-11-01', 'dob' => '1995-05-01',
    'parent_dpt_id' => $dept->id, 'status' => 'Active', 'login_allowed' => '1',
    'reporting_to' => $intern->id, // Level 0 < Level 2 -> MUST fail validation!
]), $sam->id);
$sam->refresh();
check((int) $sam->employeeDetail->reporting_to === $lead->id, 'Update prevented changing reporting_to to lower-level Intern');

// Now change Reporting To from Tech Lead -> Engineering Director (Level 5)
$empController->update(Request::create("/employees/{$sam->id}", 'PUT', [
    'employee_id' => 'ACM-EMP-0005', 'designation_id' => $dSenior->id,
    'name' => 'Senior Sam', 'company_id' => 1, 'email' => 'sam@acme.test',
    'mobile_country_code' => '+91', 'mobile' => '9876543210',
    'joining_date' => '2026-11-01', 'dob' => '1995-05-01',
    'parent_dpt_id' => $dept->id, 'status' => 'Active', 'login_allowed' => '1',
    'reporting_to' => $director->id,
]), $sam->id);
$sam->refresh();
check((int) $sam->reports_to_id === $director->id && (int) $sam->employeeDetail->reporting_to === $director->id, 'Update synced BOTH users.reports_to_id and employee_details.reporting_to to Director');

// Verify User::visibleEmployeeIds(), AppraisalController::underMe(), and OrganizationTreeService immediately reflect the new higher authority!
check(! $lead->fresh()->visibleEmployeeIds()->contains($sam->id), 'Old manager no longer sees reassigned employee in visibleEmployeeIds()');
check($director->fresh()->visibleEmployeeIds()->contains($sam->id), 'New higher authority sees reassigned employee in visibleEmployeeIds()');

$appraisalCtrl = app(AppraisalController::class);
Auth::login($lead);
$leadUnderMe = $appraisalCtrl->underMe(Request::create('/employee-under-me', 'GET', ['period' => '2026-11']))->getData()['employees'];
check(! $leadUnderMe->contains('id', $sam->id), 'Old manager Employee Under me no longer includes Sam');

Auth::login($director);
$directorUnderMe = $appraisalCtrl->underMe(Request::create('/employee-under-me', 'GET', ['period' => '2026-11']))->getData()['employees'];
check($directorUnderMe->contains('id', $sam->id), 'New higher authority Employee Under me now includes Sam');

$tree = app(OrganizationTreeService::class)->buildPayload($admin, 1);
$samNode = collect($tree['nodes'])->firstWhere('id', $sam->id);
check($samNode && (int) $samNode['parent'] === $director->id && $samNode['placement'] === 'reporting', 'Organization Tree attaches Sam under new Director authority');

// Also test editing Reporting To to a SAME-LEVEL colleague (Senior Peer Level 2) -> Org Tree immediately updates to Senior Peer!
$empController->update(Request::create("/employees/{$sam->id}", 'PUT', [
    'employee_id' => 'ACM-EMP-0005', 'designation_id' => $dSenior->id,
    'name' => 'Senior Sam', 'company_id' => 1, 'email' => 'sam@acme.test',
    'mobile_country_code' => '+91', 'mobile' => '9876543210',
    'joining_date' => '2026-11-01', 'dob' => '1995-05-01',
    'parent_dpt_id' => $dept->id, 'status' => 'Active', 'login_allowed' => '1',
    'reporting_to' => $seniorPeer->id,
]), $sam->id);
$treeSameLevel = app(OrganizationTreeService::class)->buildPayload($admin, 1);
$samSameNode = collect($treeSameLevel['nodes'])->firstWhere('id', $sam->id);
$peerNode = collect($treeSameLevel['nodes'])->firstWhere('id', $seniorPeer->id);
check($samSameNode && (int) $samSameNode['parent'] === $seniorPeer->id && $samSameNode['placement'] === 'reporting', 'Organization Tree updates immediately when Reporting To is changed to a same-level employee');
check($peerNode && $peerNode['directs'] === 1 && $peerNode['total'] === 1, 'Same-level manager directs & total counts increment accurately');

// Test editing Reporting To to unleveled Admin -> Org Tree updates to Admin cleanly!
$empController->update(Request::create("/employees/{$sam->id}", 'PUT', [
    'employee_id' => 'ACM-EMP-0005', 'designation_id' => $dSenior->id,
    'name' => 'Senior Sam', 'company_id' => 1, 'email' => 'sam@acme.test',
    'mobile_country_code' => '+91', 'mobile' => '9876543210',
    'joining_date' => '2026-11-01', 'dob' => '1995-05-01',
    'parent_dpt_id' => $dept->id, 'status' => 'Active', 'login_allowed' => '1',
    'reporting_to' => $admin->id,
]), $sam->id);
$treeAdmin = app(OrganizationTreeService::class)->buildPayload($admin, 1);
$samAdminNode = collect($treeAdmin['nodes'])->firstWhere('id', $sam->id);
$adminNodeInTree = collect($treeAdmin['nodes'])->firstWhere('id', $admin->id);
check($samAdminNode && (int) $samAdminNode['parent'] === $admin->id && $samAdminNode['placement'] === 'reporting', 'Organization Tree attaches Sam under unleveled Top Admin when Reporting To is changed to Admin');
check($adminNodeInTree && $adminNodeInTree['parent'] === null, 'Unleveled Top Admin remains a tree root (never placed under subordinates)');
check(collect($treeAdmin['nodes'])->whereNull('parent')->count() >= 1, 'Organization Tree always guarantees at least one root');

// Re-point back to Director and verify employee_id is editable and trimmed on update
$empController->update(Request::create("/employees/{$sam->id}", 'PUT', [
    'employee_id' => '  ACM-EMP-0055  ', 'designation_id' => $dSenior->id,
    'name' => 'Senior Sam', 'company_id' => 1, 'email' => 'sam@acme.test',
    'mobile_country_code' => '+91', 'mobile' => '9876543210',
    'joining_date' => '2026-11-01', 'dob' => '1995-05-01',
    'parent_dpt_id' => $dept->id, 'status' => 'Active', 'login_allowed' => '1',
    'reporting_to' => $director->id,
]), $sam->id);
check(EmployeeDetail::where('user_id', $sam->id)->value('employee_id') === 'ACM-EMP-0055', 'Employee ID can be edited and trimmed on update');

// Verify duplicate Employee ID rejection (case-insensitive) & AJAX checkEmployeeId endpoint
$dupCheckOther = json_decode($empController->checkEmployeeId(Request::create('/admin/employees/check-employee-id', 'POST', [
    'employee_id' => 'acm-emp-0001',
    'user_id' => $sam->id,
]))->getContent(), true);
check(($dupCheckOther['exists'] ?? false) === true, 'checkEmployeeId flags another employee ID case-insensitively');

$dupCheckSelf = json_decode($empController->checkEmployeeId(Request::create('/admin/employees/check-employee-id', 'POST', [
    'employee_id' => 'ACM-EMP-0055',
    'user_id' => $sam->id,
]))->getContent(), true);
check(($dupCheckSelf['exists'] ?? true) === false, 'checkEmployeeId ignores the employee own existing ID');

$dupCaught = false;
try {
    $dupResp = $empController->update(Request::create("/employees/{$sam->id}", 'PUT', [
        'employee_id' => 'acm-emp-0001', 'designation_id' => $dSenior->id,
        'name' => 'Senior Sam', 'company_id' => 999, 'email' => 'sam@acme.test',
        'mobile_country_code' => '+91', 'mobile' => '9876543210',
        'joining_date' => '2026-11-01', 'dob' => '1995-05-01',
        'parent_dpt_id' => $dept->id, 'status' => 'Active', 'login_allowed' => '1',
        'reporting_to' => $director->id,
    ]), $sam->id);
    $dupCaught = $dupResp->isRedirect() && session('errors')?->has('employee_id');
} catch (ValidationException $ve) {
    $dupCaught = isset($ve->errors()['employee_id']);
}
check($dupCaught, 'Duplicate case-insensitive Employee ID is rejected on update');
check(EmployeeDetail::where('user_id', $sam->id)->value('employee_id') === 'ACM-EMP-0055', 'Rejected duplicate Employee ID does not overwrite existing value');

// Verify editing Admin profile works identically to Employee edit (creates EmployeeDetail, keeps fixed company_id, rejects duplicate ID)
Auth::login($admin);
$empController->update(Request::create("/employees/{$admin->id}", 'PUT', [
    'employee_id' => 'ACM-ADM-0001', 'designation_id' => $dDirector->id,
    'name' => 'Top Admin', 'company_id' => 999, 'email' => 'admin@acme.test',
    'mobile_country_code' => '+91', 'mobile' => '9123456780',
    'joining_date' => '2026-01-15', 'dob' => '1988-02-10',
    'parent_dpt_id' => $dept->id, 'status' => 'Active', 'login_allowed' => '1',
    'user_role' => 'admin',
]), $admin->id);
$adminFresh = User::with('employeeDetail')->find($admin->id);
check((int) $adminFresh->company_id === 1, 'Company ID stays fixed to assigned company even if tampered in POST');
check($adminFresh->employeeDetail && $adminFresh->employeeDetail->employee_id === 'ACM-ADM-0001' && (int) $adminFresh->employeeDetail->designation_id === $dDirector->id, 'Editing Admin profile creates/updates EmployeeDetail just like Employee edit');

// 5. Render Create and Edit Blade templates cleanly and confirm designation+level metadata and filter script present
Auth::login($admin);
View::share('errors', new \Illuminate\Support\ViewErrorBag());
if (in_array('--render-edit', $argv ?? [], true)) {
    $editHtml = $empController->edit($sam->id)->render();
    check(str_contains($editHtml, 'ACM-EMP-0001') && str_contains($editHtml, 'Engineering Director (Level 5)') && str_contains($editHtml, 'syncReportingToByDesignation'), 'Edit Employee renders all higher authorities with designation+level and dynamic filter script');
    check(str_contains($editHtml, 'data-live-records-off'), 'Edit Employee disables live-records background polling/refresh');
    check(!preg_match('~<select[^>]*name="company_id"~i', $editHtml) && str_contains($editHtml, 'value="Acme"'), 'Edit Employee shows fixed company name with no dropdown');
    preg_match('~<input[^>]*id="employee_id_input"[^>]*>~i', $editHtml, $empIdInputMatch);
    check(!empty($empIdInputMatch) && stripos($empIdInputMatch[0], 'readonly') === false && stripos($empIdInputMatch[0], 'required') !== false, 'Edit Employee renders editable required employee_id input');
    check(!str_contains($editHtml, 'empInput.readOnly = true'), 'Edit Employee script does not force employee_id readonly');

    $adminEditHtml = $empController->edit($admin->id)->render();
    check(str_contains($adminEditHtml, 'ACM-ADM-0001') && str_contains($adminEditHtml, 'value="Acme"') && str_contains($adminEditHtml, 'data-live-records-off'), 'Admin edit profile renders identically to employee edit profile');
} else {
    $createHtml = $empController->create()->render();
    check(str_contains($createHtml, 'ACM-EMP-0002') && str_contains($createHtml, 'Tech Lead (Level 3)') && str_contains($createHtml, 'syncReportingToByDesignation'), 'Create Employee renders designation+level labels and dynamic filter script');
    check(str_contains($createHtml, 'data-live-records-off'), 'Create Employee disables live-records background polling/refresh');
}

echo "PASS: Reporting To shows all active employees with designation & level, filters out lower levels on create & edit, enforces higher-level reporting on backend, and syncs manager changes across reports_to_id, visibleEmployeeIds, Employee Under me, and Org Tree.\n";
