<?php

use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_type_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_type_id')->constrained('user_types')->cascadeOnDelete();
            $table->string('permission', 60);
            $table->unique(['user_type_id', 'permission']);
        });

        // Existing built-in types (upgrade case) get their default permissions.
        // On a fresh install the types don't exist yet; the seeder creates them with defaults.
        foreach (DB::table('user_types')->where('is_system', true)->get() as $type) {
            foreach (Permissions::defaultsFor($type->slug) as $permission) {
                DB::table('user_type_permissions')->insert([
                    'user_type_id' => $type->id,
                    'permission' => $permission,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_type_permissions');
    }
};
