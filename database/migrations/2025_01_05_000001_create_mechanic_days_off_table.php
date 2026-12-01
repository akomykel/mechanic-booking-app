<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mechanic_days_off', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // exactly one of these two is filled:
            $table->date('date')->nullable()->index();          // one specific day off
            $table->unsignedTinyInteger('weekday')->nullable(); // or every week: 0 = Sunday ... 6 = Saturday
            $table->string('reason', 150)->nullable();
            $table->timestamps();
            $table->softDeletes();                              // removing a day off is a soft delete too
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mechanic_days_off');
    }
};
