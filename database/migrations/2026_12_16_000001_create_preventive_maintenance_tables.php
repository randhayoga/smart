<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('preventive_maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('type_id')->constrained('types')->cascadeOnDelete();
            $table->unsignedInteger('interval_value');
            $table->string('interval_unit', 20)->comment('day | week | month');
            $table->unsignedTinyInteger('due_day')->nullable()->comment('1-30 anchor day for month schedules');
            $table->unsignedTinyInteger('due_month')->nullable()->comment('1-12 starting month for multi-month schedules');
            $table->text('instruction')->nullable();
            $table->unsignedInteger('reminder_days_before')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['type_id', 'interval_value', 'interval_unit'], 'pm_schedules_type_interval_unique');
            $table->index(['type_id', 'is_active'], 'pm_schedules_type_active_idx');
        });

        Schema::create('preventive_maintenance_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')
                ->constrained('preventive_maintenance_schedules')
                ->cascadeOnDelete();
            $table->string('label', 255);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['schedule_id', 'is_active', 'sort_order'], 'pm_checklist_items_sched_active_idx');
        });

        Schema::create('asset_preventive_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('schedule_id')->constrained('preventive_maintenance_schedules');
            $table->unsignedBigInteger('performed_by')->index()->comment('Refers to USER_HRIS:hrd_employee.id');
            $table->dateTime('performed_at');
            $table->string('result', 20)->comment('ok | not_ok');
            $table->text('note')->nullable();
            $table->string('attachment_url')->nullable();
            $table->string('resulting_condition', 30)->nullable()->comment('tidak_berubah | rusak | ditandai_rusak_total');
            $table->foreignId('corrective_maintenance_id')
                ->nullable()
                ->constrained('asset_corrective_maintenances')
                ->noActionOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable()->index()->comment('Refers to USER_HRIS:hrd_employee.id');

            $table->index(['asset_id', 'schedule_id', 'performed_at'], 'apm_asset_sched_date_idx');
        });

        Schema::create('asset_preventive_maintenance_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('preventive_maintenance_id')
                ->constrained('asset_preventive_maintenances')
                ->cascadeOnDelete();
            $table->foreignId('checklist_item_id')
                ->constrained('preventive_maintenance_checklist_items');
            $table->string('result', 20)->comment('ok | not_ok');
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->unique(['preventive_maintenance_id', 'checklist_item_id'], 'apmi_pm_item_unique');
            $table->index(['checklist_item_id', 'result'], 'apmi_item_result_idx');
        });

        Schema::create('asset_preventive_maintenance_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('schedule_id')
                ->constrained('preventive_maintenance_schedules')
                ->noActionOnDelete();
            $table->foreignId('last_preventive_maintenance_id')
                ->nullable()
                ->constrained('asset_preventive_maintenances')
                ->noActionOnDelete();
            $table->dateTime('last_performed_at')->nullable();
            $table->string('last_result', 20)->nullable()->comment('ok | not_ok');
            $table->dateTime('next_due_at');
            $table->dateTime('last_reminded_at')->nullable();
            $table->timestamps();

            $table->unique(['asset_id', 'schedule_id'], 'apms_asset_schedule_unique');
            $table->index(['schedule_id', 'next_due_at'], 'apms_schedule_due_idx');
            $table->index('next_due_at', 'apms_next_due_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asset_preventive_maintenance_statuses');
        Schema::dropIfExists('asset_preventive_maintenance_items');
        Schema::dropIfExists('asset_preventive_maintenances');
        Schema::dropIfExists('preventive_maintenance_checklist_items');
        Schema::dropIfExists('preventive_maintenance_schedules');
    }
};
