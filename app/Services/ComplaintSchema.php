<?php

namespace App\Services;

use Illuminate\Support\Facades\Schema;

class ComplaintSchema
{
    public static function ensure(): void
    {
        $schema = Schema::connection('central');

        $missingTable = false;
        foreach ([
            'company_complaints',
            'complaint_conversations',
            'complaint_attachments',
            'complaint_activities',
            'central_notifications',
        ] as $table) {
            if (! $schema->hasTable($table)) {
                $missingTable = true;
                break;
            }
        }

        if ($missingTable) {
            try {
                (require database_path('migrations/central/2026_08_18_000003_create_central_complaints_and_notifications_tables.php'))->up();
            } catch (\Throwable $e) {
                if (! $schema->hasTable('company_complaints')) {
                    throw $e;
                }
            }
        }

        $needsDowngradeCols = false;
        if ($schema->hasTable('company_complaints')) {
            foreach (['requested_plan_id', 'requested_from_plan_id', 'plan_request_status', 'plan_reviewed_by', 'plan_reviewed_at'] as $column) {
                if (! $schema->hasColumn('company_complaints', $column)) {
                    $needsDowngradeCols = true;
                    break;
                }
            }
        }
        if (! $needsDowngradeCols && $schema->hasTable('companies') && ! $schema->hasColumn('companies', 'approved_plan_floor')) {
            $needsDowngradeCols = true;
        }

        if ($needsDowngradeCols) {
            (require database_path('migrations/central/2026_10_09_180000_add_subscription_downgrade_requests.php'))->up();
        }
    }
}
