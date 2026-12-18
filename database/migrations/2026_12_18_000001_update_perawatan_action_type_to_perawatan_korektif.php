<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('asset_lifecycles')) {
            DB::table('asset_lifecycles')
                ->where('action_type', 'perawatan')
                ->update(['action_type' => 'perawatan_korektif']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('asset_lifecycles')) {
            DB::table('asset_lifecycles')
                ->where('action_type', 'perawatan_korektif')
                ->update(['action_type' => 'perawatan']);
        }
    }
};
