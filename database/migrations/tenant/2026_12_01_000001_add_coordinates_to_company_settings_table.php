<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_settings')) {
            return;
        }

        if (! Schema::hasColumn('company_settings', 'company_latitude')) {
            Schema::table('company_settings', function (Blueprint $table) {
                $col = $table->decimal('company_latitude', 10, 7)->nullable();
                if (Schema::hasColumn('company_settings', 'company_location')) {
                    $col->after('company_location');
                }
            });
        }

        if (! Schema::hasColumn('company_settings', 'company_longitude')) {
            Schema::table('company_settings', function (Blueprint $table) {
                $col = $table->decimal('company_longitude', 10, 7)->nullable();
                if (Schema::hasColumn('company_settings', 'company_latitude')) {
                    $col->after('company_latitude');
                }
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('company_settings')) {
            return;
        }

        $drop = array_values(array_filter(
            ['company_latitude', 'company_longitude'],
            fn (string $column) => Schema::hasColumn('company_settings', $column)
        ));

        if ($drop !== []) {
            Schema::table('company_settings', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }
    }
};
