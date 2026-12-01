<?php

namespace App\Models;

use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserType extends Model
{
    use SoftDeletes;

    public const STATUSES = ['active', 'inactive'];

    /** The four built-in types (slug => default name). */
    public const SYSTEM = [
        'super_admin' => 'Super Admin',
        'admin' => 'Admin',
        'mechanic' => 'Mechanic',
        'client' => 'Client',
    ];

    protected static array $idCache = [];

    protected $fillable = ['name', 'slug', 'description', 'is_system', 'status'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    /** Get (or create, if the seeder was never run) a built-in type by slug. */
    public static function system(string $slug): self
    {
        $type = static::firstOrCreate(['slug' => $slug], [
            'name' => self::SYSTEM[$slug],
            'description' => self::SYSTEM[$slug] . ' (built-in)',
            'is_system' => true,
            'status' => 'active',
        ]);

        if ($type->wasRecentlyCreated) {
            $type->applyDefaultPermissions();
        }

        return $type;
    }

    /** Forget remembered ids (needed when the table was just wiped and rebuilt in the same run). */
    public static function forgetCache(): void
    {
        static::$idCache = [];
    }

    public static function idFor(string $slug): int
    {
        return static::$idCache[$slug] ??= static::system($slug)->id;
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function permissions()
    {
        return $this->hasMany(UserTypePermission::class);
    }

    /** All permission keys this type has. The Super Admin type always has everything. */
    public function permissionKeys(): array
    {
        if ($this->slug === 'super_admin') {
            return Permissions::keys();
        }

        return $this->permissions->pluck('permission')->all();
    }

    /** True if this type has ANY of the given permissions. */
    public function grants(string ...$permissions): bool
    {
        return count(array_intersect($permissions, $this->permissionKeys())) > 0;
    }

    public function syncPermissions(array $keys): void
    {
        $keys = array_values(array_intersect(Permissions::keys(), $keys));

        $this->permissions()->delete();

        foreach ($keys as $key) {
            $this->permissions()->create(['permission' => $key]);
        }

        $this->unsetRelation('permissions');
    }

    public function applyDefaultPermissions(): void
    {
        $this->syncPermissions(Permissions::defaultsFor($this->slug));
    }
}
