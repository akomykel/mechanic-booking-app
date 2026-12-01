<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Existing installs: give the built-in Mechanic type the new "schedule" permission. */
    public function up(): void
    {
        $mechanic = DB::table('user_types')->where('slug', 'mechanic')->where('is_system', true)->first();

        if ($mechanic && !DB::table('user_type_permissions')
                ->where('user_type_id', $mechanic->id)->where('permission', 'bookings.schedule')->exists()) {
            DB::table('user_type_permissions')->insert([
                'user_type_id' => $mechanic->id,
                'permission' => 'bookings.schedule',
            ]);
        }
    }

    public function down(): void
    {
        DB::table('user_type_permissions')->where('permission', 'bookings.schedule')->delete();
    }
};
