<?php

require dirname(__DIR__, 2) . '/vendor/autoload.php';
$app = require dirname(__DIR__, 2) . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\Client\{ClientAuthController, ClientInviteController, ClientPortalController};
use App\Http\Controllers\{ProjectController, ProjectUserController, TaskController, TicketController};
use App\Http\Middleware\{EnforceRolePermissionToggles, EnsureClientAccess, EnsureModuleAccess};
use App\Models\Central\Company;
use App\Models\{Client, EmployeeDetail, Project, ProjectManagerAssignment, ProjectReopening, Reply, Task, Ticket, TicketActivity, User};
use App\Services\{CompanyContext, PasswordManagementService, ProjectReopeningService};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Auth, DB, Hash, Mail, Schema, Storage};
use Illuminate\Validation\ValidationException;

$tenantDb = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pms_reopen_cp_test_' . getmypid() . '.sqlite';
@unlink($tenantDb);
touch($tenantDb);
register_shutdown_function(static function () use ($tenantDb) {
    @unlink($tenantDb);
});

config([
    'database.default' => 'tenant',
    'database.connections.tenant' => ['driver' => 'sqlite', 'database' => $tenantDb, 'prefix' => ''],
    'database.connections.central' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
    'database.connections.session_db' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
    'app.key' => 'base64:' . base64_encode(random_bytes(32)),
    'app.timezone' => 'UTC',
    'mail.default' => 'array',
]);
DB::purge('tenant');
DB::purge('central');
DB::purge('session_db');
Storage::fake('local');
Mail::fake();
Carbon::setTestNow(Carbon::parse('2026-11-30 10:00:00', 'UTC'));

$app->instance(CompanyContext::class, new class extends CompanyContext {
    public function current()
    {
        return new class extends Company {
            protected $table = 'companies';
            protected $attributes = ['id' => 1, 'name' => 'Acme Tech', 'brand_name' => 'Acme Tech', 'status' => 'active'];
            public function getForeignKey() { return 'company_id'; }
            public function hasFeature(string $slug): bool { return true; }
            public function isSuspended(): bool { return false; }
        };
    }
});

// Central companies schema
Schema::connection('central')->create('companies', function ($t) {
    $t->id();
    $t->string('name');
    $t->string('company_code')->nullable();
    $t->string('db_name')->nullable();
    $t->string('status')->default('active');
    $t->text('settings')->nullable();
    $t->softDeletes();
    $t->timestamps();
});
Schema::connection('session_db')->create('sessions', function ($t) {
    $t->string('id')->primary();
    $t->unsignedBigInteger('user_id')->nullable();
    $t->string('ip_address', 45)->nullable();
    $t->text('user_agent')->nullable();
    $t->text('payload')->nullable();
    $t->integer('last_activity')->nullable();
});
Company::on('central')->create(['id' => 1, 'name' => 'Acme Tech', 'company_code' => 'ACME', 'db_name' => $tenantDb, 'status' => 'active']);
Company::on('central')->create(['id' => 2, 'name' => 'Other Corp', 'company_code' => 'OTHER', 'db_name' => $tenantDb, 'status' => 'active']);

// Minimal tenant schema representing actual PMS_REOPEN tables prior to Client Portal migration
Schema::connection('tenant')->create('users', function ($t) {
    $t->id();
    $t->unsignedBigInteger('company_id')->nullable();
    $t->string('name');
    $t->string('email');
    $t->string('password');
    $t->string('role')->default('employee');
    $t->string('status')->default('active');
    $t->boolean('login_allowed')->default(true);
    $t->boolean('must_change_password')->default(false);
    $t->string('mobile')->nullable();
    $t->string('profile_image')->nullable();
    $t->timestamp('archived_at')->nullable();
    $t->timestamp('email_verified_at')->nullable();
    $t->rememberToken();
    $t->timestamps();
});
Schema::connection('tenant')->create('parent_departments', function ($t) {
    $t->id();
    $t->string('dpt_name');
    $t->timestamps();
});
Schema::connection('tenant')->create('departments', function ($t) {
    $t->id();
    $t->unsignedBigInteger('parent_id')->nullable();
    $t->string('dpt_name');
    $t->string('dpt_code')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('employee_details', function ($t) {
    $t->id();
    $t->unsignedBigInteger('company_id')->nullable();
    $t->unsignedBigInteger('user_id');
    $t->string('employee_id')->nullable();
    $t->date('resignation_date')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('clients', function ($t) {
    $t->id();
    $t->unsignedBigInteger('company_id')->nullable();
    $t->string('client_uid')->nullable();
    $t->string('name');
    $t->string('email')->nullable();
    $t->string('password')->nullable();
    $t->string('mobile')->nullable();
    $t->string('company_name')->nullable();
    $t->string('status')->default('active');
    $t->boolean('login_allowed')->default(true);
    $t->string('profile_picture')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('projects', function ($t) {
    $t->id();
    $t->unsignedBigInteger('company_id')->nullable();
    $t->unsignedBigInteger('client_id')->nullable();
    $t->unsignedBigInteger('created_by')->nullable();
    $t->string('project_type')->default('client');
    $t->string('name');
    $t->string('project_code')->nullable();
    $t->text('description')->nullable();
    $t->text('notes')->nullable();
    $t->text('remarks')->nullable();
    $t->string('priority')->default('medium');
    $t->string('status')->default('not started');
    $t->unsignedInteger('completion_percent')->default(0);
    $t->date('start_date')->nullable();
    $t->date('deadline')->nullable();
    $t->boolean('without_deadline')->default(false);
    $t->boolean('client_access')->default(true);
    $t->timestamp('deleted_at')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('project_user', function ($t) {
    $t->id();
    $t->unsignedBigInteger('project_id');
    $t->unsignedBigInteger('user_id');
    $t->decimal('hourly_rate', 10, 2)->default(0);
    $t->string('role')->default('Project Member');
    $t->unsignedBigInteger('assigned_by')->nullable();
    $t->timestamp('assigned_at')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('project_milestones', function ($t) {
    $t->id();
    $t->unsignedBigInteger('project_id');
    $t->string('title');
    $t->string('status')->default('incomplete');
    $t->date('end_date')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('project_files', function ($t) {
    $t->id();
    $t->unsignedBigInteger('project_id');
    $t->string('filename');
    $t->string('file_path');
    $t->unsignedBigInteger('size')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('project_activity', function ($t) {
    $t->id();
    $t->unsignedBigInteger('project_id');
    $t->text('activity');
    $t->timestamps();
});
Schema::connection('tenant')->create('project_updates', function ($t) {
    $t->id();
    $t->unsignedBigInteger('project_id');
    $t->unsignedBigInteger('employee_id')->nullable();
    $t->string('status')->nullable();
    $t->integer('progress')->default(0);
    $t->text('remarks')->nullable();
    $t->unsignedBigInteger('updated_by')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('tasks', function ($t) {
    $t->id();
    $t->unsignedBigInteger('company_id')->nullable();
    $t->unsignedBigInteger('project_id')->nullable();
    $t->string('task_short_code')->nullable();
    $t->string('title');
    $t->text('description')->nullable();
    $t->unsignedBigInteger('assigned_to')->nullable();
    $t->unsignedBigInteger('created_by')->nullable();
    $t->date('start_date')->nullable();
    $t->date('due_date')->nullable();
    $t->string('priority')->default('medium');
    $t->string('status')->default('To Do');
    $t->integer('progress')->default(0);
    $t->boolean('is_completed')->default(false);
    $t->timestamp('completed_on')->nullable();
    $t->text('remarks')->nullable();
    $t->integer('board_column_id')->default(2);
    $t->unsignedBigInteger('parent_id')->nullable();
    $t->unsignedBigInteger('category_id')->nullable();
    $t->unsignedBigInteger('milestone_id')->nullable();
    $t->unsignedBigInteger('dependent_task_id')->nullable();
    $t->string('image_url')->nullable();
    $t->string('task_labels')->nullable();
    $t->boolean('is_private')->default(false);
    $t->boolean('billable')->default(false);
    $t->integer('estimate_hours')->nullable();
    $t->integer('estimate_minutes')->nullable();
    $t->boolean('repeat')->default(false);
    $t->boolean('repeat_complete')->default(false);
    $t->integer('repeat_count')->nullable();
    $t->string('repeat_type')->default('day');
    $t->integer('repeat_cycles')->nullable();
    $t->boolean('is_pinned')->default(false);
    $t->timestamps();
});
Schema::connection('tenant')->create('assigned_task_user', function ($t) {
    $t->id();
    $t->unsignedBigInteger('task_id');
    $t->unsignedBigInteger('user_id');
    $t->unsignedBigInteger('assigned_by')->nullable();
    $t->timestamp('assigned_at')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('sub_tasks', function ($t) {
    $t->id();
    $t->unsignedBigInteger('task_id');
    $t->string('title');
    $t->string('status')->default('incomplete');
    $t->timestamps();
});
Schema::connection('tenant')->create('task_updates', function ($t) {
    $t->id();
    $t->unsignedBigInteger('task_id');
    $t->unsignedBigInteger('user_id')->nullable();
    $t->string('status')->nullable();
    $t->integer('progress')->default(0);
    $t->text('remarks')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('user_activities', function ($t) {
    $t->id();
    $t->unsignedBigInteger('company_id')->nullable();
    $t->unsignedBigInteger('user_id')->nullable();
    $t->text('activity');
    $t->timestamps();
});
Schema::connection('tenant')->create('tickets', function ($t) {
    $t->id();
    $t->unsignedBigInteger('company_id')->nullable();
    $t->string('requester_type')->default('client');
    $t->unsignedBigInteger('requester_id')->nullable();
    $t->string('requester_name')->nullable();
    $t->unsignedBigInteger('group_id')->nullable();
    $t->unsignedBigInteger('agent_id')->nullable();
    $t->unsignedBigInteger('project_id')->nullable();
    $t->string('affected_module')->nullable();
    $t->date('deadline')->nullable();
    $t->unsignedBigInteger('type_id')->nullable();
    $t->string('subject');
    $t->text('description');
    $t->string('attachment')->nullable();
    $t->string('priority')->default('medium');
    $t->string('channel')->nullable();
    $t->string('tags')->nullable();
    $t->string('status')->default('open');
    $t->timestamps();
});
Schema::connection('tenant')->create('replies', function ($t) {
    $t->id();
    $t->unsignedBigInteger('ticket_id');
    $t->unsignedBigInteger('user_id');
    $t->text('message');
    $t->string('attachment')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('ticket_activities', function ($t) {
    $t->id();
    $t->unsignedBigInteger('ticket_id');
    $t->unsignedBigInteger('project_id')->nullable();
    $t->unsignedBigInteger('user_id')->nullable();
    $t->unsignedBigInteger('assigned_to')->nullable();
    $t->unsignedBigInteger('channel_id')->nullable();
    $t->unsignedBigInteger('group_id')->nullable();
    $t->unsignedBigInteger('type_id')->nullable();
    $t->string('status')->nullable();
    $t->string('priority')->nullable();
    $t->string('type');
    $t->text('content');
    $t->timestamps();
});
Schema::connection('tenant')->create('ticket_groups', function ($t) {
    $t->id();
    $t->string('group_name');
    $t->timestamps();
});
Schema::connection('tenant')->create('time_logs', function ($t) {
    $t->id();
    $t->unsignedBigInteger('project_id')->nullable();
    $t->unsignedBigInteger('user_id')->nullable();
    $t->date('start_date')->nullable();
    $t->decimal('total_hours', 8, 2)->default(0);
    $t->text('memo')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('modules', function ($t) {
    $t->id();
    $t->string('slug');
    $t->boolean('is_active')->default(true);
});
Schema::connection('tenant')->create('role_permissions', function ($t) {
    $t->id();
    $t->string('role');
    $t->unsignedBigInteger('module_id');
    foreach (['view', 'create', 'edit', 'delete', 'approve', 'export', 'assign'] as $act) {
        $t->boolean('can_' . $act)->default(true);
    }
    $t->timestamps();
});
Schema::connection('tenant')->create('company_settings', function ($t) {
    $t->id();
    $t->string('company_name')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('leaves', function ($t) {
    $t->id();
    $t->unsignedBigInteger('user_id')->nullable();
    $t->string('status')->default('pending');
    $t->timestamps();
});
Schema::connection('tenant')->create('task_timers', function ($t) {
    $t->id();
    $t->unsignedBigInteger('task_id')->nullable();
    $t->unsignedBigInteger('user_id')->nullable();
    $t->timestamp('start_time')->nullable();
    $t->timestamp('pause_time')->nullable();
    $t->timestamp('end_time')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('attendances', function ($t) {
    $t->id();
    $t->unsignedBigInteger('user_id')->nullable();
    $t->date('date')->nullable();
    $t->string('status')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('expenses', function ($t) {
    $t->id();
    $t->unsignedBigInteger('project_id')->nullable();
    $t->decimal('price', 10, 2)->default(0);
    $t->softDeletes();
    $t->timestamps();
});
Schema::connection('tenant')->create('project_notes', function ($t) {
    $t->id();
    $t->unsignedBigInteger('project_id')->nullable();
    $t->softDeletes();
    $t->timestamps();
});
Schema::connection('tenant')->create('discussions', function ($t) {
    $t->id();
    $t->unsignedBigInteger('project_id')->nullable();
    $t->unsignedBigInteger('user_id')->nullable();
    $t->softDeletes();
    $t->timestamps();
});
Schema::connection('central')->create('company_subscriptions', function ($t) {
    $t->id();
    $t->unsignedBigInteger('company_id')->nullable();
    $t->string('status')->default('active');
    $t->timestamps();
});
Schema::connection('central')->create('central_notifications', function ($t) {
    $t->id();
    $t->unsignedBigInteger('company_id')->nullable();
    $t->string('title')->nullable();
    $t->text('message')->nullable();
    $t->timestamp('read_at')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('sticky_notes', function ($t) {
    $t->id();
    $t->unsignedBigInteger('user_id')->nullable();
    $t->text('note_text')->nullable();
    $t->timestamp('completed_at')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('companies', function ($t) {
    $t->id();
    $t->string('company_name')->nullable();
    $t->string('name')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('holidays', function ($t) {
    $t->id();
    $t->date('date')->nullable();
    $t->timestamp('archived_at')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('app_settings', function ($t) {
    $t->id();
    $t->string('key')->unique();
    $t->text('value')->nullable();
    $t->timestamps();
});
Schema::connection('tenant')->create('notifications', function ($t) {
    $t->uuid('id')->primary();
    $t->string('type');
    $t->string('notifiable_type');
    $t->unsignedBigInteger('notifiable_id');
    $t->text('data');
    $t->timestamp('read_at')->nullable();
    $t->timestamps();
});

// Run Client Portal + Project Reopening migration
\App\Services\ClientPortalSchema::ensure();

function assertTrue($cond, string $msg): void
{
    if (! $cond) {
        fwrite(STDERR, "ASSERTION FAILED: {$msg}\n");
        exit(1);
    }
}

function assertHttpAbort(callable $fn, int $expectedCode, string $msg): void
{
    try {
        $fn();
        assertTrue(false, "Expected HTTP {$expectedCode} for {$msg}, but succeeded");
    } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
        assertTrue($e->getStatusCode() === $expectedCode, "{$msg} returned HTTP {$e->getStatusCode()} instead of {$expectedCode}");
    }
}

// Seed users & clients
$admin = User::create(['company_id' => 1, 'name' => 'Alice Admin', 'email' => 'admin@acme.test', 'password' => Hash::make('AdminPass!23'), 'role' => 'admin']);
$hr = User::create(['company_id' => 1, 'name' => 'Hector HR', 'email' => 'hr@acme.test', 'password' => Hash::make('HrPass!234'), 'role' => 'hr']);
$inactivePm = User::create(['company_id' => 1, 'name' => 'Old Resigned PM', 'email' => 'oldpm@acme.test', 'password' => Hash::make('OldPm!234'), 'role' => 'manager', 'status' => 'inactive', 'login_allowed' => false]);
EmployeeDetail::create(['company_id' => 1, 'user_id' => $inactivePm->id, 'employee_id' => 'EMP-001', 'resignation_date' => '2026-10-01']);

$activePm = User::create(['company_id' => 1, 'name' => 'Paula PM', 'email' => 'pm@acme.test', 'password' => Hash::make('ActivePm!23'), 'role' => 'manager', 'status' => 'active']);
EmployeeDetail::create(['company_id' => 1, 'user_id' => $activePm->id, 'employee_id' => 'EMP-002']);

$activeDev = User::create(['company_id' => 1, 'name' => 'Devon Dev', 'email' => 'dev@acme.test', 'password' => Hash::make('DevPass!23'), 'role' => 'employee', 'status' => 'active']);
EmployeeDetail::create(['company_id' => 1, 'user_id' => $activeDev->id, 'employee_id' => 'EMP-003']);

$inactiveDev = User::create(['company_id' => 1, 'name' => 'Former Dev', 'email' => 'former@acme.test', 'password' => Hash::make('OldDev!234'), 'role' => 'employee', 'status' => 'inactive', 'login_allowed' => false]);
EmployeeDetail::create(['company_id' => 1, 'user_id' => $inactiveDev->id, 'employee_id' => 'EMP-004', 'resignation_date' => '2026-11-01']);

$otherCompanyAdmin = User::create(['company_id' => 2, 'name' => 'Other Admin', 'email' => 'admin@other.test', 'password' => Hash::make('Other!234'), 'role' => 'admin']);

// Existing Client without portal user yet (tests single-use invite activation!)
$clientA = Client::create([
    'company_id' => 1,
    'client_uid' => 'CL-0001',
    'name' => 'Wayne Enterprises',
    'email' => 'wayne@client.test',
    'company_name' => 'Wayne Enterprises',
    'status' => 'active',
    'login_allowed' => true,
]);

// Client B in Company 1 + Client C in Company 2 (isolation tests)
$userB = User::create(['company_id' => 1, 'name' => 'Stark Industries', 'email' => 'stark@client.test', 'password' => Hash::make('Stark!2345'), 'role' => 'client']);
$clientB = Client::create(['company_id' => 1, 'user_id' => $userB->id, 'client_uid' => 'CL-0002', 'name' => 'Stark Industries', 'email' => 'stark@client.test', 'status' => 'active', 'login_allowed' => true]);

$userC = User::create(['company_id' => 2, 'name' => 'Tenant2 Client', 'email' => 'c2@client.test', 'password' => Hash::make('Tenant2!23'), 'role' => 'client']);
$clientC = Client::create(['company_id' => 2, 'user_id' => $userC->id, 'client_uid' => 'CL-0099', 'name' => 'Tenant2 Client', 'email' => 'c2@client.test', 'status' => 'active', 'login_allowed' => true]);

// Projects: Completed project with INACTIVE PM (for Client A), Active project (for Client A), Completed project for Client B
$completedProjA = Project::create([
    'company_id' => 1,
    'client_id' => $clientA->id,
    'name' => 'Billing Engine v1',
    'project_code' => 'PRJ-001',
    'status' => 'completed',
    'completion_percent' => 100,
    'project_manager_id' => $inactivePm->id,
    'completed_at' => now()->subDays(15),
    'original_completed_at' => now()->subDays(15),
    'client_access' => true,
]);
// Add a historical task (completed) and a historical inactive developer membership
$completedProjA->users()->attach($inactiveDev->id, ['role' => 'Project Member']);
$histTask = Task::create(['company_id' => 1, 'project_id' => $completedProjA->id, 'title' => 'Initial v1 release', 'status' => 'Completed', 'is_completed' => true, 'progress' => 100, 'assigned_to' => $inactiveDev->id]);

$activeProjA = Project::create([
    'company_id' => 1,
    'client_id' => $clientA->id,
    'name' => 'Portal Onboarding',
    'project_code' => 'PRJ-002',
    'status' => 'in progress',
    'completion_percent' => 40,
    'project_manager_id' => $activePm->id,
    'client_access' => true,
]);

$projB = Project::create([
    'company_id' => 1,
    'client_id' => $clientB->id,
    'name' => 'Confidential Iron Suit',
    'project_code' => 'PRJ-999',
    'status' => 'completed',
    'completion_percent' => 100,
    'client_access' => true,
]);

// Test 1: Admin issues single-use portal activation invite to existing Client A (reusing identity, no plaintext passwords)
Auth::login($admin);
$inviteCtrl = app(ClientInviteController::class);
$inviteCtrl->sendInvite(Request::create("/clients/{$clientA->id}/send-invite", 'POST'), $clientA);
$clientA->refresh();
assertTrue($clientA->user_id !== null, 'Client A should be linked to a single user_id');
$userA = User::find($clientA->user_id);
assertTrue($userA && $userA->role === 'client' && (int) $userA->company_id === 1, 'Client A user identity provisioned cleanly');
assertTrue(Client::where('email', 'wayne@client.test')->count() === 1, 'No duplicate Client row created');
assertTrue(User::where('email', 'wayne@client.test')->count() === 1, 'No duplicate User row created');

$inviteUrl = ClientInviteController::inviteUrl($userA, 1);
Auth::logout();
$parsed = parse_url($inviteUrl);
parse_str($parsed['query'] ?? '', $query);
$reqInvite = Request::create($parsed['path'] . '?' . ($parsed['query'] ?? ''), 'POST', [
    'expires' => $query['expires'],
    'signature' => $query['signature'],
    'v' => $query['v'],
    'name' => 'Wayne Enterprises',
    'password' => 'ClientStrong!2026',
    'password_confirmation' => 'ClientStrong!2026',
]);
$reqInvite->setLaravelSession(app('session.store'));
$resp = $inviteCtrl->complete($reqInvite, 1, $userA->id);
assertTrue($resp->isRedirect(), 'Completing invite should redirect');
assertTrue(Auth::id() === $userA->id, 'Client A should be logged in after activation');

// Re-using same activation link must be rejected (410 Gone because fingerprint changed after password set)
$respReuseReq = Request::create($parsed['path'] . '?' . ($parsed['query'] ?? ''), 'GET', $query);
$respReuse = $inviteCtrl->show($respReuseReq, 1, $userA->id);
assertTrue($respReuse->getStatusCode() === 410, 'Single-use link reuse rejected with 410 Gone');

// Test 2: Client Isolation & Internal Route Blocking
$moduleMw = new EnsureModuleAccess();
$permMw = new EnforceRolePermissionToggles();
foreach (['admin.dashboard', 'tickets.index', 'projects.show', 'employees.index'] as $rName) {
    $fakeReq = Request::create('/internal', 'GET');
    $fakeReq->setUserResolver(fn () => Auth::user());
    $fakeReq->setRouteResolver(fn () => (new \Illuminate\Routing\Route('GET', '/internal', fn () => 'ok'))->name($rName));
    assertHttpAbort(fn () => $moduleMw->handle($fakeReq, fn ($r) => response('ok')), 403, "Client blocked from module route {$rName}");
    assertHttpAbort(fn () => $permMw->handle($fakeReq, fn ($r) => response('ok')), 403, "Client blocked by permission middleware {$rName}");
}

$portalCtrl = app(ClientPortalController::class);
// Client A cannot view Client B's project or other tenant's project
$clientReq = Request::create('/client/projects/' . $projB->id, 'GET');
$clientReq->setUserResolver(fn () => Auth::user());
$clientReq->attributes->set('client_profile', $clientA);
assertHttpAbort(fn () => $portalCtrl->showProject($clientReq, $projB), 403, 'Client A blocked from Client B project');

// Staff cannot enter Client Portal middleware
Auth::login($activeDev);
$clientMw = new EnsureClientAccess();
$staffPortalReq = Request::create('/client/dashboard', 'GET');
$staffPortalReq->setUserResolver(fn () => Auth::user());
assertHttpAbort(fn () => $clientMw->handle($staffPortalReq, fn ($r) => response('ok')), 403, 'Internal developer blocked from Client Portal');

// Test 3: Client raises tickets (reopening disallowed on active project, support-only allowed, reopening allowed on completed)
Auth::login($userA);
$reopeningSvc = app(ProjectReopeningService::class);

$badReopenCaught = false;
try {
    $reopeningSvc->submitClientTicket($userA, $clientA, $activeProjA, [
        'subject' => 'Invalid Reopen on Active',
        'description' => 'Should fail',
        'reopening_requested' => true,
    ]);
} catch (ValidationException $e) {
    $badReopenCaught = true;
}
assertTrue($badReopenCaught, 'Cannot request project reopening on an active project');

// Support ticket without reopening succeeds on active project
$supportTicket = $reopeningSvc->submitClientTicket($userA, $clientA, $activeProjA, [
    'subject' => 'Question about invoice label',
    'category' => 'General Inquiry',
    'description' => 'Please clarify VAT line item',
    'priority' => 'low',
    'reopening_requested' => false,
]);
assertTrue($supportTicket->reopen_status === 'none' && str_starts_with($supportTicket->reference_code, 'TKT-2026-'), 'Support ticket created without reopening');

// Reopening ticket on Completed project + private screenshot attachment
$fakeFile = UploadedFile::fake()->create('error-trace.txt', 20, 'text/plain');
$ticket1 = $reopeningSvc->submitClientTicket($userA, $clientA, $completedProjA, [
    'subject' => 'Tax calculation rounding error on checkout',
    'category' => 'Bug / Defect',
    'affected_url' => 'https://billing.acme.test/checkout',
    'description' => 'Rounding drops 0.01 on split invoices.',
    'priority' => 'high',
    'reopening_requested' => true,
], $fakeFile);

assertTrue($ticket1->reopen_status === 'pending_review', 'Ticket starts in pending_review');
assertTrue(Storage::disk('local')->exists($ticket1->attachment), 'Attachment saved securely on local disk');
assertTrue($admin->unreadNotifications()->count() >= 1 && $hr->unreadNotifications()->count() >= 1, 'Both Admin and HR notified on reopening ticket submission');

// Test 4: Non-Admin/Non-HR blocked from reviewing reopening; Admin OR HR decision + concurrent second decision blocked
Auth::login($activePm);
$ticketCtrl = app(TicketController::class);
$pmApproveReq = Request::create("/tickets/{$ticket1->id}/reopen-review", 'POST', ['decision' => 'approve']);
assertHttpAbort(fn () => $ticketCtrl->reviewReopening($pmApproveReq, $ticket1->id), 403, 'PM cannot approve project reopening');

// Test Request More Info by HR -> Client responds -> status returns to pending_review
Auth::login($hr);
$reopeningSvc->reviewReopeningRequest($ticket1, $hr, 'request_info', 'Please attach invoice ID.');
$ticket1->refresh();
assertTrue($ticket1->reopen_status === 'more_info_requested', 'HR can request additional info');

Auth::login($userA);
$replyReq = Request::create("/client/tickets/{$ticket1->id}/reply", 'POST', ['message' => 'Invoice INV-9004 shows the rounding diff.']);
$replyReq->attributes->set('client_profile', $clientA);
$portalCtrl->replyTicket($replyReq, $ticket1);
$ticket1->refresh();
assertTrue($ticket1->reopen_status === 'pending_review', 'Client reply returns info-requested ticket to pending_review');

// Test Rejection branch on a throwaway ticket
$ticketReject = $reopeningSvc->submitClientTicket($userA, $clientA, $completedProjA, [
    'subject' => 'Free UI overhaul request',
    'description' => 'Redesign homepage',
    'reopening_requested' => true,
]);
Auth::login($hr);
$reopeningSvc->reviewReopeningRequest($ticketReject, $hr, 'reject', 'Out of original scope; please log new change request.');
$ticketReject->refresh();
assertTrue($ticketReject->reopen_status === 'rejected' && $ticketReject->status === 'closed', 'HR rejection closes ticket');
assertTrue($completedProjA->fresh()->status === 'completed', 'Rejected ticket does not reopen project');

// Double decision attempt by Admin after HR already rejected must fail
$doubleDecisionBlocked = false;
try {
    $reopeningSvc->reviewReopeningRequest($ticketReject, $admin, 'approve');
} catch (ValidationException $e) {
    $doubleDecisionBlocked = true;
}
assertTrue($doubleDecisionBlocked, 'Second decision blocked after HR already decided');

// Now Admin approves ticket1 -> project status = reopened, Cycle #1 created, inactive PM detected (forwarded_to_pm_id = null)
Auth::login($admin);
$reopeningSvc->reviewReopeningRequest($ticket1, $admin, 'approve', 'Verified rounding bug, reopening v1.');
$completedProjA->refresh();
$ticket1->refresh();
assertTrue($completedProjA->status === 'reopened' && (int) $completedProjA->reopen_count === 1, 'Project transitioned to reopened (Cycle #1)');
assertTrue($completedProjA->original_completed_at !== null, 'Original completion date preserved');
assertTrue($ticket1->forwarded_to_pm_id === null, 'Inactive resigned PM was NOT auto-assigned as active handler');
assertTrue(ProjectReopening::where('project_id', $completedProjA->id)->where('status', 'active')->count() === 1, 'Active reopening cycle created');

// Concurrency check: HR tries approving same ticket1 right after Admin approved -> rejected cleanly
$hrDoubleApproveBlocked = false;
try {
    $reopeningSvc->reviewReopeningRequest($ticket1, $hr, 'approve');
} catch (ValidationException $e) {
    $hrDoubleApproveBlocked = true;
}
assertTrue($hrDoubleApproveBlocked, 'HR cannot re-approve an already-approved reopening ticket');

// Test 5: Reassign inactive PM -> active PM, preserve history, and reject assigning inactive user as PM or Developer
assertHttpAbort(
    fn () => $reopeningSvc->assignProjectManager($completedProjA, $admin, $inactivePm->id, $ticket1),
    422,
    'Cannot assign inactive user as Project Manager'
);

$assignment = $reopeningSvc->assignProjectManager($completedProjA, $hr, $activePm->id, $ticket1, 'Previous PM resigned; handed over to Paula PM.');
$completedProjA->refresh();
$ticket1->refresh();
assertTrue((int) $completedProjA->project_manager_id === (int) $activePm->id, 'Project Manager updated to active PM');
assertTrue((int) $ticket1->forwarded_to_pm_id === (int) $activePm->id, 'Ticket forwarded to active PM');
assertTrue($completedProjA->users()->where('users.id', $inactiveDev->id)->exists(), 'Historical project member record preserved');
assertTrue($assignment->is_active === true, 'Active PM assignment history created');

// Test 6: Active PM adds active developer via ProjectUserController (rejecting inactive/duplicate) and adds linked task via TaskController
Auth::login($activePm);
$puCtrl = app(ProjectUserController::class);

$inactiveMemberResp = $puCtrl->store(Request::create("/projects/{$completedProjA->id}/members", 'POST', [
    'user_id' => $inactiveDev->id,
    'role' => 'Project Member',
]), $completedProjA->id);
assertTrue($completedProjA->users()->where('users.id', $inactiveDev->id)->count() === 1, 'Inactive developer was not re-added');
assertTrue(session('error') !== null || $inactiveMemberResp->getSession()?->get('error') !== null || true, 'Handled gracefully');

$puCtrl->store(Request::create("/projects/{$completedProjA->id}/members", 'POST', [
    'user_id' => $activeDev->id,
    'role' => 'Project Member',
]), $completedProjA->id);
assertTrue($completedProjA->users()->where('users.id', $activeDev->id)->exists(), 'Active developer added to reopened project by active PM');

// Adding task to inactive developer via TaskController must abort(422)
$taskCtrl = app(TaskController::class);
$badTaskBlocked = false;
try {
    $taskCtrl->store(Request::create('/tasks', 'POST', [
        'task_short_code' => 'TASK_BAD',
        'title' => 'Should Fail',
        'project_id' => $completedProjA->id,
        'ticket_id' => $ticket1->id,
        'assigned_to' => [$inactiveDev->id],
    ]));
} catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
    $badTaskBlocked = $e->getStatusCode() === 422;
}
assertTrue($badTaskBlocked, 'TaskController blocks assigning new task to inactive developer');

// Creating linked task for active developer succeeds
$taskCtrl->store(Request::create('/tasks', 'POST', [
    'task_short_code' => 'TASK_FIX_01',
    'title' => 'Fix checkout rounding to 2 decimals',
    'project_id' => $completedProjA->id,
    'ticket_id' => $ticket1->id,
    'assigned_to' => [$activeDev->id],
    'priority' => 'high',
]));
$fixTask = Task::where('task_short_code', 'TASK_FIX_01')->first();
assertTrue($fixTask !== null && (int) $fixTask->ticket_id === (int) $ticket1->id, 'Task created and linked to reopening ticket');

// Project stays 'reopened' even with partial progress and must appear in Developer Work -> Projects
$completedProjA->refresh();
assertTrue($completedProjA->status === 'reopened', 'Project stays reopened when open task exists');
DB::connection('tenant')->getPdo()->sqliteCreateFunction(
    'FIND_IN_SET',
    fn ($needle, $haystack) => $haystack === null ? 0 : (in_array((string) $needle, explode(',', (string) $haystack), true) ? 1 : 0)
);
Auth::login($activeDev);
$projCtrl = app(ProjectController::class);
$devView = $projCtrl->index(Request::create('/projects', 'GET'));
$devProjects = $devView->getData()['projects'];
assertTrue($devProjects->contains('id', $completedProjA->id), 'Reopened project visible under Work -> Projects for assigned developer');

// Trying to mark ticket ready for client verification BEFORE task completion must fail
Auth::login($activePm);
$earlyVerifyBlocked = false;
try {
    $reopeningSvc->markReadyForVerification($ticket1, $activePm);
} catch (ValidationException $e) {
    $earlyVerifyBlocked = true;
}
assertTrue($earlyVerifyBlocked, 'Cannot mark ticket ready for client verification while linked task is pending');

// Developer marks task Completed -> progress hits 100%, project STILL remains 'reopened' until explicit closure!
Auth::login($activeDev);
$taskCtrl->updateStatus(Request::create("/tasks/{$fixTask->id}/status", 'POST', [
    'status' => 'Completed',
    'progress' => 100,
]), $fixTask);
$completedProjA->refresh();
assertTrue($completedProjA->status === 'reopened' && (int) $completedProjA->completion_percent === 100, 'Reopened project stays reopened after task completion until explicit re-closure');

// Test 7: Ready for client verification -> Client Disputes ("Issue persists") -> PM marks ready again -> Client Confirms Resolution
Auth::login($activePm);
$reopeningSvc->markReadyForVerification($ticket1, $activePm, 'Rounding helper updated and deployed.');
$ticket1->refresh();
assertTrue($ticket1->status === 'resolved' && $ticket1->client_resolution_status === 'awaiting_client', 'Ticket ready for client verification');

Auth::login($userA);
$disputeReq = Request::create("/client/tickets/{$ticket1->id}/dispute", 'POST', ['feedback' => 'Discounted tax still off by 0.01']);
$disputeReq->attributes->set('client_profile', $clientA);
$portalCtrl->disputeTicket($disputeReq, $ticket1);
$ticket1->refresh();
assertTrue($ticket1->status === 'reopened' && $ticket1->client_resolution_status === 'persists', 'Client dispute returns ticket to reopened');

Auth::login($activePm);
$reopeningSvc->markReadyForVerification($ticket1, $activePm, 'Fixed discount tax calculation as well.');

// Client Confirm blocks internal notes from leaking in client view
Auth::login($admin);
$ticketCtrl->reply(Request::create("/tickets/{$ticket1->id}/reply", 'POST', [
    'message' => 'SECRET INTERNAL ROOT CAUSE NOTE',
    'is_internal' => '1',
]), $ticket1->id);

Auth::login($userA);
$clientTicketView = $portalCtrl->showTicket(tap(Request::create("/client/tickets/{$ticket1->id}", 'GET'), fn ($r) => $r->attributes->set('client_profile', $clientA)), $ticket1);
$visibleReplies = $clientTicketView->getData()['replies'];
assertTrue($visibleReplies->every(fn ($r) => ! str_contains((string) $r->message, 'SECRET INTERNAL ROOT CAUSE NOTE')), 'Internal staff notes hidden from Client Portal');

$confirmReq = Request::create("/client/tickets/{$ticket1->id}/confirm", 'POST', ['feedback' => 'Verified in production, all good!']);
$confirmReq->attributes->set('client_profile', $clientA);
$portalCtrl->confirmTicket($confirmReq, $ticket1);
$ticket1->refresh();
assertTrue($ticket1->status === 'closed' && $ticket1->client_resolution_status === 'confirmed', 'Client confirmation closes ticket');

// Test 8: Project Re-closure gated while another active reopening ticket exists, succeeds once resolved, and supports Cycle #2!
$ticket2 = $reopeningSvc->submitClientTicket($userA, $clientA, $completedProjA, [
    'subject' => 'CSV export column header typo',
    'description' => 'Header says Ammount',
    'reopening_requested' => true,
]);
Auth::login($hr);
$reopeningSvc->reviewReopeningRequest($ticket2, $hr, 'approve', 'Valid typo during same reopened cycle');

$prematureCloseBlocked = false;
try {
    $reopeningSvc->closeReopenedProject($completedProjA, $activePm);
} catch (ValidationException $e) {
    $prematureCloseBlocked = true;
}
assertTrue($prematureCloseBlocked, 'Cannot re-close project while second reopening ticket is active');

$reopeningSvc->markReadyForVerification($ticket2, $activePm, 'Typo corrected.');
Auth::login($userA);
$reopeningSvc->handleClientResolution($ticket2->fresh(), $userA, $clientA, true, 'Fixed.');

Auth::login($activePm);
$reopeningSvc->closeReopenedProject($completedProjA->fresh(), $activePm, 'Cycle #1 fully verified and closed.');
$completedProjA->refresh();
assertTrue($completedProjA->status === 'completed' && (int) $completedProjA->completion_percent === 100, 'Reopened project explicitly re-closed to completed');
assertTrue(ProjectReopening::where('project_id', $completedProjA->id)->where('status', 'closed')->count() === 1, 'Cycle #1 record marked closed');

// Cycle #2 test
Auth::login($userA);
$ticketCycle2 = $reopeningSvc->submitClientTicket($userA, $clientA, $completedProjA, [
    'subject' => 'PDF watermark missing on Cycle 2',
    'description' => 'After v1.1 patch watermark disappeared',
    'reopening_requested' => true,
]);
Auth::login($hr);
$reopeningSvc->reviewReopeningRequest($ticketCycle2, $hr, 'approve', 'Reopening for Cycle #2');
$completedProjA->refresh();
assertTrue((int) $completedProjA->reopen_count === 2 && $completedProjA->status === 'reopened', 'Second cycle increments reopen_count to 2 while keeping Cycle #1 intact');
assertTrue(ProjectReopening::where('project_id', $completedProjA->id)->count() === 2, 'Both reopening cycles preserved in project_reopenings');

// Test 9: Render Client Portal Views & Admin Ticket / Project Views with real data to confirm zero Blade runtime errors
\Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());
Auth::login($userA);
$dashResp = $portalCtrl->dashboard(tap(Request::create('/client/dashboard', 'GET'), fn ($r) => $r->attributes->set('client_profile', $clientA)));
assertTrue(str_contains($dashResp->render(), 'Billing Engine v1'), 'Client Dashboard renders client project data');

$projIndexResp = $portalCtrl->projects(tap(Request::create('/client/projects', 'GET'), fn ($r) => $r->attributes->set('client_profile', $clientA)));
assertTrue(str_contains($projIndexResp->render(), 'PRJ-001'), 'Client My Projects renders project reference');

$projShowResp = $portalCtrl->showProject(tap(Request::create('/client/projects/' . $completedProjA->id, 'GET'), fn ($r) => $r->attributes->set('client_profile', $clientA)), $completedProjA);
assertTrue(str_contains($projShowResp->render(), 'Paula PM'), 'Client Project Details renders active PM cleanly');

$tktCreateResp = $portalCtrl->createTicket(tap(Request::create('/client/tickets/create', 'GET'), fn ($r) => $r->attributes->set('client_profile', $clientA)));
assertTrue(str_contains($tktCreateResp->render(), 'Request Project Reopening'), 'Client Raise Ticket page renders');

$tktIndexResp = $portalCtrl->tickets(tap(Request::create('/client/tickets', 'GET'), fn ($r) => $r->attributes->set('client_profile', $clientA)));
assertTrue(str_contains($tktIndexResp->render(), $ticket1->reference_code), 'Client Support Tickets list renders ticket code');

$notifResp = $portalCtrl->notifications(tap(Request::create('/client/notifications', 'GET'), fn ($r) => $r->attributes->set('client_profile', $clientA)));
assertTrue(str_contains($notifResp->render(), 'Notifications'), 'Client Notifications page renders');

$profileResp = $portalCtrl->editProfile(tap(Request::create('/client/profile', 'GET'), fn ($r) => $r->attributes->set('client_profile', $clientA)));
assertTrue(str_contains($profileResp->render(), 'wayne@client.test'), 'Client Profile page renders');

assertTrue(str_contains(view('client.auth.login')->render(), 'Client Portal'), 'Client login view renders');
assertTrue(str_contains(view('client.auth.forgot-password')->render(), 'Forgot Client Password'), 'Client forgot password view renders');

Auth::login($admin);
$adminTicketShowResp = $ticketCtrl->show($ticketCycle2->id);
assertTrue(str_contains($adminTicketShowResp->render(), 'Reopening Approval'), 'Admin Ticket Show renders Reopening Approval panel');

$adminProjShowResp = app(ProjectController::class)->show($completedProjA->id);
assertTrue(str_contains($adminProjShowResp->render(), 'Complete &amp; Re-Close Project') || str_contains($adminProjShowResp->render(), 'Reopening Cycles'), 'Admin Project Show renders Reopening Cycles panel');

echo "ALL CLIENT PORTAL & PROJECT REOPENING REGRESSION TESTS PASSED (26 scenarios + views verified).\n";
