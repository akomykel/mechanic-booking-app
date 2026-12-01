<?php

namespace App\Http\Controllers;

use App\Models\UserType;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** User Types CRUD + their access / restrictions (permissions). */
class UserTypeController extends Controller
{
    private function rules(?int $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('user_types', 'name')->ignore($ignoreId)],
            'description' => 'nullable|string|max:255',
            'status' => ['required', Rule::in(UserType::STATUSES)],
            'permissions' => 'nullable|array',
            'permissions.*' => [Rule::in(Permissions::keys())],
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'type';
        $slug = $base;
        $i = 2;

        while (UserType::where('slug', $slug)->exists()) {
            $slug = $base . '_' . $i++;
        }

        return $slug;
    }

    private function formData(?UserType $userType): array
    {
        return [
            'userType' => $userType,
            'groups' => Permissions::GROUPS,
            'selected' => $userType ? $userType->permissionKeys() : [],
        ];
    }

    public function index(Request $request)
    {
        $trashed = $request->boolean('trashed');

        $query = UserType::withCount(['users', 'permissions'])->orderBy('id');
        if ($trashed) {
            $query->onlyTrashed();
        }

        $types = $query->paginate(10)->withQueryString();
        $trashedCount = UserType::onlyTrashed()->count();

        return view('user-types.index', compact('types', 'trashed', 'trashedCount'));
    }

    public function create()
    {
        return view('user-types.form', $this->formData(null));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $type = UserType::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'status' => $data['status'],
            'slug' => $this->uniqueSlug($data['name']),
            'is_system' => false,
        ]);

        $type->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('user-types.index')->with('success', 'User type created.');
    }

    public function edit(UserType $userType)
    {
        return view('user-types.form', $this->formData($userType));
    }

    public function update(Request $request, UserType $userType)
    {
        $data = $request->validate($this->rules($userType->id));

        // Never allow the Super Admin type to be deactivated or restricted (everyone could be locked out).
        if ($userType->slug === 'super_admin') {
            $data['status'] = 'active';
        }

        $userType->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'status' => $data['status'],
        ]);   // the slug (code) is never changed

        if ($userType->slug !== 'super_admin') {
            $userType->syncPermissions($data['permissions'] ?? []);
        }

        return redirect()->route('user-types.index')->with('success', 'User type updated.');
    }

    public function destroy(UserType $userType)
    {
        if ($userType->is_system) {
            return back()->with('error', 'Built-in user types cannot be deleted. You can set them to Inactive instead.');
        }

        // withTrashed(): deleted users can be restored later, so their type must stay.
        if ($userType->users()->withTrashed()->exists()) {
            return back()->with('error', 'This user type is used by users (including deleted ones). Reassign them, or set the type to Inactive instead.');
        }

        $userType->delete();   // soft delete

        return redirect()->route('user-types.index')->with('success', 'User type deleted. You can restore it from the "Deleted" list.');
    }

    public function restore(UserType $userType)
    {
        $userType->restore();

        return redirect()->route('user-types.index')->with('success', 'User type restored.');
    }
}
