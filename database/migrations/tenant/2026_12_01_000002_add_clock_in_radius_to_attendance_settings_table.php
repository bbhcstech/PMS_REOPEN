<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $schema = Schema::connection('tenant');

        if ($schema->hasTable('attendance_settings') && ! $schema->hasColumn('attendance_settings', 'clock_in_radius_meters')) {
            $schema->table('attendance_settings', function (Blueprint $table) {
                $table->unsignedInteger('clock_in_radius_meters')->default(100);
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('tenant');

        if ($schema->hasTable('attendance_settings') && $schema->hasColumn('attendance_settings', 'clock_in_radius_meters')) {
            $schema->table('attendance_settings', function (Blueprint $table) {
                $table->dropColumn('clock_in_radius_meters');
            });
        }
    }
};
