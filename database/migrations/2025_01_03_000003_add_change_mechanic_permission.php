<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Existing installs: give the built-in Client type the new "change mechanic" permission. */
    public function up(): void
    {
        $client = DB::table('user_types')->where('slug', 'client')->where('is_system', true)->first();

        if ($client && !DB::table('user_type_permissions')
                ->where('user_type_id', $client->id)->where('permission', 'bookings.change_mechanic')->exists()) {
            DB::table('user_type_permissions')->insert([
                'user_type_id' => $client->id,
                'permission' => 'bookings.change_mechanic',
            ]);
        }
    }

    public function down(): void
    {
        DB::table('user_type_permissions')->where('permission', 'bookings.change_mechanic')->delete();
    }
};
