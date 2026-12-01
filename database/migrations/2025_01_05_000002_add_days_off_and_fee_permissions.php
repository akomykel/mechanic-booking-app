<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $permissions = ['days_off.manage', 'bookings.set_fee'];

    /** Existing installs: give the built-in Mechanic type the two new permissions. */
    public function up(): void
    {
        $mechanic = DB::table('user_types')->where('slug', 'mechanic')->where('is_system', true)->first();

        if (!$mechanic) {
            return;
        }

        foreach ($this->permissions as $permission) {
            $exists = DB::table('user_type_permissions')
                ->where('user_type_id', $mechanic->id)->where('permission', $permission)->exists();

            if (!$exists) {
                DB::table('user_type_permissions')->insert(['user_type_id' => $mechanic->id, 'permission' => $permission]);
            }
        }
    }

    public function down(): void
    {
        DB::table('user_type_permissions')->whereIn('permission', $this->permissions)->delete();
    }
};
