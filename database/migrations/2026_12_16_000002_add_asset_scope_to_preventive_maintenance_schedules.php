<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        Schema::table('preventive_maintenance_schedules', function (Blueprint $table) {
            $table->dropForeign(['type_id']);
            $table->dropUnique('pm_schedules_type_interval_unique');
            $table->dropIndex('pm_schedules_type_active_idx');
        });

        Schema::table('preventive_maintenance_schedules', function (Blueprint $table) {
            $table->unsignedBigInteger('type_id')->nullable()->change();
            $table->foreign('type_id')
                ->references('id')
                ->on('types')
                ->cascadeOnDelete();

            $table->foreignId('asset_id')
                ->nullable()
                ->after('type_id')
                ->constrained('assets')
                ->noActionOnDelete();

            $table->index(['type_id', 'is_active'], 'preventive_maintenance_schedules_type_active_idx');
            $table->index(['asset_id', 'is_active'], 'preventive_maintenance_schedules_asset_active_idx');
        });

        if ($driver === 'sqlsrv') {
            DB::statement('CREATE UNIQUE INDEX preventive_maintenance_schedules_type_interval_unique ON preventive_maintenance_schedules (type_id, interval_value, interval_unit) WHERE type_id IS NOT NULL');
            DB::statement('CREATE UNIQUE INDEX preventive_maintenance_schedules_asset_interval_unique ON preventive_maintenance_schedules (asset_id, interval_value, interval_unit) WHERE asset_id IS NOT NULL');
        } else {
            Schema::table('preventive_maintenance_schedules', function (Blueprint $table) {
                $table->unique(['type_id', 'interval_value', 'interval_unit'], 'preventive_maintenance_schedules_type_interval_unique');
                $table->unique(['asset_id', 'interval_value', 'interval_unit'], 'preventive_maintenance_schedules_asset_interval_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlsrv') {
            DB::statement('DROP INDEX preventive_maintenance_schedules_type_interval_unique ON preventive_maintenance_schedules');
            DB::statement('DROP INDEX preventive_maintenance_schedules_asset_interval_unique ON preventive_maintenance_schedules');
        } else {
            Schema::table('preventive_maintenance_schedules', function (Blueprint $table) {
                $table->dropUnique('preventive_maintenance_schedules_type_interval_unique');
                $table->dropUnique('preventive_maintenance_schedules_asset_interval_unique');
            });
        }

        Schema::table('preventive_maintenance_schedules', function (Blueprint $table) {
            $table->dropForeign(['asset_id']);
            $table->dropIndex('preventive_maintenance_schedules_asset_active_idx');
            $table->dropColumn('asset_id');

            $table->dropForeign(['type_id']);
            $table->dropIndex('preventive_maintenance_schedules_type_active_idx');
        });

        Schema::table('preventive_maintenance_schedules', function (Blueprint $table) {
            $table->unsignedBigInteger('type_id')->nullable(false)->change();
            $table->foreign('type_id')
                ->references('id')
                ->on('types')
                ->cascadeOnDelete();

            $table->unique(['type_id', 'interval_value', 'interval_unit'], 'pm_schedules_type_interval_unique');
            $table->index(['type_id', 'is_active'], 'pm_schedules_type_active_idx');
        });
    }
};
