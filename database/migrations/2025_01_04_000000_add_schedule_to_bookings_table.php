<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // The day and time window the mechanic sets for the job (clients see this instead of a rank).
            $table->date('scheduled_date')->nullable()->after('accepted_at');
            $table->time('scheduled_from')->nullable()->after('scheduled_date');
            $table->time('scheduled_to')->nullable()->after('scheduled_from');
            // how many times an already-set schedule was changed (shown to the mechanic and the client)
            $table->unsignedTinyInteger('rescheduled_count')->default(0)->after('scheduled_to');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['scheduled_date', 'scheduled_from', 'scheduled_to', 'rescheduled_count']);
        });
    }
};
