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
        Schema::dropIfExists('asset_maintenances');

        Schema::create('asset_corrective_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->unsignedBigInteger('maintained_by')->nullable()->index()->comment('Refers to USER_HRIS:hrd_employee.id (nullable for legacy AMS ETL)');
            $table->unsignedBigInteger('user_id')->nullable()->index()->comment('Refers to USER_HRIS:hrd_employee.id (requester/assigned user)');
            $table->unsignedBigInteger('category_id')->nullable()->index()->comment('Refers to RE_TICKETING:categories.id');
            $table->unsignedBigInteger('category_detail_id')->nullable()->index()->comment('Refers to RE_TICKETING:category_details.id');
            $table->string('source', 50)->default('smart')->comment('smart | ams (tisu records are fetched live from RE_TICKETING)');
            $table->string('code')->nullable()->index();
            $table->text('subject_problem');
            $table->text('action_solution');
            $table->decimal('cost', 15, 2)->default(0);
            $table->date('maintained_at');
            $table->string('attachment_problem_url')->nullable()->comment('Before-maintenance problem attachment path (image or PDF)');
            $table->string('attachment_solution_url')->nullable()->comment('After-maintenance solution attachment/proof path (image or PDF)');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable()->index()->comment('Refers to USER_HRIS:hrd_employee.id');

            $table->index(['asset_id', 'maintained_at'], 'asset_corrective_maintenances_asset_date_idx');
        });

        if (Schema::hasTable('asset_lifecycles')) {
            DB::table('asset_lifecycles')
                ->where('action_type', 'pemeliharaan')
                ->update(['action_type' => 'perawatan']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('asset_lifecycles')) {
            DB::table('asset_lifecycles')
                ->where('action_type', 'perawatan')
                ->update(['action_type' => 'pemeliharaan']);
        }

        Schema::dropIfExists('asset_corrective_maintenances');
    }
};
