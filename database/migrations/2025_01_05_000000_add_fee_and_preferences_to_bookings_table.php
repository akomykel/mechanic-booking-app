<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // What the client would like (the mechanic still decides the final schedule)
            $table->date('preferred_date')->nullable()->after('priority');
            $table->time('preferred_time')->nullable()->after('preferred_date');

            // What the mechanic charges: a service fee plus an optional night (graveyard) surcharge
            $table->decimal('fee', 10, 2)->nullable()->after('rescheduled_count');
            $table->decimal('night_surcharge', 10, 2)->nullable()->after('fee');
            $table->string('fee_note')->nullable()->after('night_surcharge');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['preferred_date', 'preferred_time', 'fee', 'night_surcharge', 'fee_note']);
        });
    }
};
