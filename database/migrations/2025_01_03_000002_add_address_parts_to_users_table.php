<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('street', 150)->nullable()->after('address');
            $table->string('barangay', 100)->nullable()->after('street');
            $table->string('city', 100)->nullable()->after('barangay');
            $table->string('province', 100)->nullable()->after('city');
        });

        // Existing users: if the old single address clearly had 4 comma-separated parts
        // (Street, Barangay, City, Province) split it. Anyone else is asked to complete
        // their address the next time they log in.
        foreach (DB::table('users')->select('id', 'address')->get() as $user) {
            $parts = array_values(array_filter(array_map('trim', explode(',', (string) $user->address)), fn ($p) => $p !== ''));

            if (count($parts) === 4) {
                DB::table('users')->where('id', $user->id)->update([
                    'street' => $parts[0],
                    'barangay' => trim(preg_replace('/^(brgy|bgy|barangay)\.?\s*/i', '', $parts[1])),
                    'city' => $parts[2],
                    'province' => $parts[3],
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['street', 'barangay', 'city', 'province']);
        });
    }
};
