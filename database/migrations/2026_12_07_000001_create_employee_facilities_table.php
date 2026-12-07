<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('employee_facilities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id')->index()->comment('Refers to USER_HRIS:hrd_employee.id');
            $table->string('facility_type', 50)->comment('id_card | parking_card | email | internet');
            $table->string('facility_value', 255)->nullable();
            $table->unsignedBigInteger('assigned_by')->nullable()->index()->comment('Refers to USER_HRIS:hrd_employee.id');
            $table->dateTime('assigned_at')->index();
            $table->unsignedBigInteger('revoked_by')->nullable()->index()->comment('Refers to USER_HRIS:hrd_employee.id');
            $table->dateTime('revoked_at')->nullable()->index();
            $table->timestamps();

            $table->index(['employee_id', 'revoked_at'], 'ef_employee_revoked_idx');
        });

        $driver = DB::getDriverName();
        if ($driver === 'sqlsrv') {
            DB::statement('CREATE UNIQUE NONCLUSTERED INDEX ef_type_value_active_unique ON employee_facilities (facility_type, facility_value) WHERE revoked_at IS NULL AND facility_value IS NOT NULL');
        } else {
            DB::statement('CREATE UNIQUE INDEX ef_type_value_active_unique ON employee_facilities (facility_type, facility_value) WHERE revoked_at IS NULL AND facility_value IS NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_facilities');
    }
};
