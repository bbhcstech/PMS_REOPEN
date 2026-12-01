<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        $conn = config('database.default', 'tenant');
        $schema = Schema::connection($conn);

        if ($schema->hasTable('clients') && ! $schema->hasColumn('clients', 'user_id')) {
            $schema->table('clients', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->after('company_id')->index();
            });
        }

        if ($schema->hasTable('projects')) {
            if ($schema->hasColumn('projects', 'status') && $schema->getConnection()->getDriverName() === 'mysql') {
                DB::connection($conn)->statement("ALTER TABLE projects MODIFY status VARCHAR(50) NOT NULL DEFAULT 'not started'");
            }

            $schema->table('projects', function (Blueprint $table) use ($schema) {
                if (! $schema->hasColumn('projects', 'project_manager_id')) {
                    $table->unsignedBigInteger('project_manager_id')->nullable()->index();
                }
                if (! $schema->hasColumn('projects', 'completed_at')) {
                    $table->timestamp('completed_at')->nullable();
                }
                if (! $schema->hasColumn('projects', 'original_completed_at')) {
                    $table->timestamp('original_completed_at')->nullable();
                }
                if (! $schema->hasColumn('projects', 'last_reopened_at')) {
                    $table->timestamp('last_reopened_at')->nullable();
                }
                if (! $schema->hasColumn('projects', 'reopen_count')) {
                    $table->unsignedInteger('reopen_count')->default(0);
                }
            });
        }

        if ($schema->hasTable('tickets')) {
            $schema->table('tickets', function (Blueprint $table) use ($schema) {
                if (! $schema->hasColumn('tickets', 'ticket_code')) {
                    $table->string('ticket_code', 40)->nullable()->index();
                }
                if (! $schema->hasColumn('tickets', 'client_id')) {
                    $table->unsignedBigInteger('client_id')->nullable()->index();
                }
                if (! $schema->hasColumn('tickets', 'category')) {
                    $table->string('category', 100)->nullable();
                }
                if (! $schema->hasColumn('tickets', 'affected_url')) {
                    $table->string('affected_url', 500)->nullable();
                }
                if (! $schema->hasColumn('tickets', 'reopening_requested')) {
                    $table->boolean('reopening_requested')->default(false);
                }
                if (! $schema->hasColumn('tickets', 'reopen_status')) {
                    $table->string('reopen_status', 40)->default('none')->index();
                }
                if (! $schema->hasColumn('tickets', 'reopen_reviewed_by')) {
                    $table->unsignedBigInteger('reopen_reviewed_by')->nullable();
                }
                if (! $schema->hasColumn('tickets', 'reopen_reviewed_at')) {
                    $table->timestamp('reopen_reviewed_at')->nullable();
                }
                if (! $schema->hasColumn('tickets', 'reopen_review_note')) {
                    $table->text('reopen_review_note')->nullable();
                }
                if (! $schema->hasColumn('tickets', 'forwarded_to_pm_id')) {
                    $table->unsignedBigInteger('forwarded_to_pm_id')->nullable()->index();
                }
                if (! $schema->hasColumn('tickets', 'forwarded_to_pm_at')) {
                    $table->timestamp('forwarded_to_pm_at')->nullable();
                }
                if (! $schema->hasColumn('tickets', 'ready_for_client_verification_at')) {
                    $table->timestamp('ready_for_client_verification_at')->nullable();
                }
                if (! $schema->hasColumn('tickets', 'client_confirmed_at')) {
                    $table->timestamp('client_confirmed_at')->nullable();
                }
                if (! $schema->hasColumn('tickets', 'client_resolution_status')) {
                    $table->string('client_resolution_status', 40)->default('none');
                }
                if (! $schema->hasColumn('tickets', 'client_resolution_note')) {
                    $table->text('client_resolution_note')->nullable();
                }
                if (! $schema->hasColumn('tickets', 'closed_at')) {
                    $table->timestamp('closed_at')->nullable();
                }
            });
        }

        if ($schema->hasTable('tasks') && ! $schema->hasColumn('tasks', 'ticket_id')) {
            $schema->table('tasks', function (Blueprint $table) {
                $table->unsignedBigInteger('ticket_id')->nullable()->index();
            });
        }

        if ($schema->hasTable('replies') && ! $schema->hasColumn('replies', 'is_internal')) {
            $schema->table('replies', function (Blueprint $table) {
                $table->boolean('is_internal')->default(false);
            });
        }

        if ($schema->hasTable('ticket_activities') && ! $schema->hasColumn('ticket_activities', 'is_client_visible')) {
            $schema->table('ticket_activities', function (Blueprint $table) {
                $table->boolean('is_client_visible')->default(true);
            });
        }

        if (! $schema->hasTable('project_reopenings')) {
            $schema->create('project_reopenings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->unsignedBigInteger('project_id')->index();
                $table->unsignedBigInteger('ticket_id')->nullable()->index();
                $table->unsignedInteger('reopen_cycle_number')->default(1);
                $table->string('status', 30)->default('active')->index();
                $table->string('previous_status', 50)->nullable();
                $table->unsignedInteger('previous_completion_percent')->nullable();
                $table->timestamp('previous_completed_at')->nullable();
                $table->text('reason');
                $table->unsignedBigInteger('approved_by')->nullable()->index();
                $table->string('approved_by_role', 40)->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->unsignedBigInteger('closed_by')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->text('closure_notes')->nullable();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('project_manager_assignments')) {
            $schema->create('project_manager_assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->unsignedBigInteger('project_id')->index();
                $table->unsignedBigInteger('ticket_id')->nullable()->index();
                $table->unsignedBigInteger('project_manager_id')->index();
                $table->unsignedBigInteger('assigned_by')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->text('reassignment_reason')->nullable();
                $table->timestamp('assigned_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        $conn = config('database.default', 'tenant');
        $schema = Schema::connection($conn);

        $schema->dropIfExists('project_manager_assignments');
        $schema->dropIfExists('project_reopenings');
    }
};
