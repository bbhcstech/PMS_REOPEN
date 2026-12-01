<?php

namespace App\Services;

use Illuminate\Support\Facades\{DB, Schema};

class ClientPortalSchema
{
    /** @var array<string, bool> */
    private static array $ensuredConnections = [];

    /**
     * Idempotently ensure Client Portal, Ticket Reopening, and Project Reopening columns/tables exist
     * on the active tenant database connection.
     */
    public static function ensure(bool $force = false): void
    {
        $connection = config('database.default', 'tenant');
        $dbName = (string) DB::connection('tenant')->getDatabaseName();
        $cacheKey = 'tenant|' . $dbName;

        if (! $force && ! empty(self::$ensuredConnections[$cacheKey])) {
            return;
        }

        $previousDefault = config('database.default');
        if ($previousDefault !== 'tenant') {
            config(['database.default' => 'tenant']);
        }

        try {
            $schema = Schema::connection('tenant');
            if ($schema->hasTable('project_reopenings') && $schema->hasTable('project_manager_assignments')
                && $schema->hasTable('tickets') && $schema->hasColumn('tickets', 'reopen_status')
                && $schema->hasTable('projects') && $schema->hasColumn('projects', 'project_manager_id')
                && $schema->hasTable('clients') && $schema->hasColumn('clients', 'user_id')
                && $schema->hasTable('tasks') && $schema->hasColumn('tasks', 'ticket_id')
            ) {
                self::$ensuredConnections[$cacheKey] = true;
                return;
            }

            (require database_path('migrations/tenant/2026_11_30_000001_add_client_portal_and_project_reopening.php'))->up();
            self::$ensuredConnections[$cacheKey] = true;
        } finally {
            if ($previousDefault !== 'tenant') {
                config(['database.default' => $previousDefault]);
            }
        }
    }

    public static function resetCache(): void
    {
        self::$ensuredConnections = [];
    }
}
