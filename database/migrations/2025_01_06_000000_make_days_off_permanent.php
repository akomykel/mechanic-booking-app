<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Days off are now deleted for good. Days off that were "removed" under the old soft delete are purged
     * FIRST - otherwise they would come back to life as active days off once the soft-delete column is gone.
     */
    public function up(): void
    {
        if (Schema::hasColumn('mechanic_days_off', 'deleted_at')) {
            DB::table('mechanic_days_off')->whereNotNull('deleted_at')->delete();

            Schema::table('mechanic_days_off', fn (Blueprint $table) => $table->dropSoftDeletes());
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('mechanic_days_off', 'deleted_at')) {
            Schema::table('mechanic_days_off', fn (Blueprint $table) => $table->softDeletes());
        }
    }
};
