<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A request is "open" until a mechanic accepts it, so the mechanic becomes optional.
        // (done in 3 separate steps so MySQL never has to alter a column that is locked by a foreign key)
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['mechanic_id']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('mechanic_id')->nullable()->change();
        });

        Schema::table('bookings', function (Blueprint $table) {
            // if a mechanic account is deleted, their jobs are un-assigned instead of deleting the clients' bookings
            $table->foreign('mechanic_id')->references('id')->on('users')->nullOnDelete();

            $table->timestamp('accepted_at')->nullable()->after('status');

            // The client's rating of the mechanic, given after the job is completed.
            $table->unsignedTinyInteger('rating')->nullable()->after('accepted_at');   // 1 - 5
            $table->text('review')->nullable()->after('rating');
            $table->timestamp('rated_at')->nullable()->after('review');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['accepted_at', 'rating', 'review', 'rated_at']);
        });
    }
};
