<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use App\Models\UserType;
use App\Models\Vehicle;
use App\Support\Address;
use App\Support\Geocoder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const EMAIL_MESSAGE = 'This email is already used (it may belong to a deleted account - restore that account instead).';

    /**
     * User types the current user may manage.
     * Super Admin: all. Everybody else with "User Management": only types that are NOT privileged
     * (not Super Admin, and without User Management / User Types access) - so nobody can create
     * or edit accounts more powerful than their own.
     */
    private function manageableTypes()
    {
        $types = UserType::with('permissions')->orderBy('name')->get();

        if (auth()->user()->hasRole('super_admin')) {
            return $types;
        }

        return $types->filter(
            fn ($t) => $t->slug !== 'super_admin' && !$t->grants('users.manage', 'user_types.manage')
        );
    }

    private function authorizeTarget(User $user): void
    {
        abort_unless($this->manageableTypes()->contains('id', $user->user_type_id), 403);
    }

    private function scoped()
    {
        return User::whereIn('user_type_id', $this->manageableTypes()->pluck('id'));
    }

    public function index(Request $request)
    {
        $trashed = $request->boolean('trashed');

        $query = User::query()->with('userType.permissions')->withCount('vehicles')->withRating()
            ->whereIn('user_type_id', $this->manageableTypes()->pluck('id'));

        if ($trashed) {
            $query->onlyTrashed();
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('lastname', 'like', "%$search%")
                  ->orWhere('firstname', 'like', "%$search%")
                  ->orWhere('email', 'like', "%$search%");
            });
        }

        $users = $query->orderBy('lastname')->paginate(10)->withQueryString();
        $trashedCount = $this->scoped()->onlyTrashed()->count();

        return view('users.index', compact('users', 'trashed', 'trashedCount'));
    }

    public function create()
    {
        return view('users.create', ['types' => $this->manageableTypes()->where('status', 'active')]);
    }

    public function store(Request $request)
    {
        $allowed = $this->manageableTypes()->where('status', 'active')->pluck('id')->all();

        $rules = [
            'lastname' => 'required|string|max:100',
            'firstname' => 'required|string|max:100',
            'contact_number' => 'required|string|max:30',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'user_type_id' => ['required', Rule::in($allowed)],
            'status' => ['required', Rule::in(User::STATUSES)],
        ] + Address::rules();

        // Vehicle fields only apply to clients.
        $type = UserType::find($request->input('user_type_id'));
        if ($type && $type->slug === 'client') {
            $rules += Vehicle::rules();
        }

        $data = $request->validate($rules, ['email.unique' => self::EMAIL_MESSAGE] + Vehicle::messages());

        $created = DB::transaction(function () use ($data, $type) {
            $user = User::create(collect($data)->only([
                'lastname', 'firstname', 'street', 'barangay', 'city', 'province',
                'contact_number', 'email', 'password', 'user_type_id', 'status',
            ])->all());

            if ($type->slug === 'client') {
                $user->vehicles()->create(collect($data)->only([
                    'vehicle_type', 'year', 'make', 'model', 'plate_number',
                ])->all());
            }

            return $user;
        });

        Geocoder::fillUser($created);

        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        $this->authorizeTarget($user);

        return view('users.edit', ['user' => $user, 'types' => $this->typesFor($user)]);
    }

    /** Active types, plus the user's current type even if it is inactive. */
    private function typesFor(User $user)
    {
        return $this->manageableTypes()->filter(
            fn ($t) => $t->status === 'active' || $t->id === $user->user_type_id
        );
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeTarget($user);

        $data = $request->validate([
            'lastname' => 'required|string|max:100',
            'firstname' => 'required|string|max:100',
            'contact_number' => 'required|string|max:30',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|min:8|confirmed',
            'user_type_id' => ['required', Rule::in($this->typesFor($user)->pluck('id')->all())],
            'status' => ['required', Rule::in(User::STATUSES)],
        ] + Address::rules(), ['email.unique' => self::EMAIL_MESSAGE]);

        // Don't let someone lock themselves out or demote themselves.
        if ($user->id === auth()->id()
            && ($data['status'] !== 'active' || (int) $data['user_type_id'] !== $user->user_type_id)) {
            return back()->withInput()->with('error', 'You cannot deactivate your own account or change your own user type.');
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        if ($user->wasChanged(Address::FIELDS)) {
            Geocoder::fillUser($user, true);   // the address moved, so the old map location is stale
        }

        return redirect()->route('users.index')->with('success', 'User updated.');
    }

    /** Soft delete: the user is hidden and cannot log in, but nothing is erased and it can be restored. */
    public function destroy(User $user)
    {
        $this->authorizeTarget($user);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $activeRequests = $user->clientBookings()->whereIn('status', Booking::ACTIVE_STATUSES)->count();
        $activeJobs = $user->mechanicBookings()->whereIn('status', ['accepted', 'in_progress'])->count();

        if ($activeRequests > 0 || $activeJobs > 0) {
            return back()->with('error', "This user still has active bookings ({$activeRequests} request(s) as client, {$activeJobs} job(s) as mechanic). Complete or cancel them first.");
        }

        // Requests that were only *requested* from this mechanic go back to "open to all mechanics".
        $user->mechanicBookings()->where('status', 'pending')->update(['mechanic_id' => null]);

        $user->delete();   // soft delete

        return redirect()->route('users.index')->with('success', 'User deleted. You can restore it from the "Deleted" list.');
    }

    public function restore(User $user)
    {
        $this->authorizeTarget($user);

        $user->restore();

        return redirect()->route('users.index')->with('success', 'User restored.');
    }
}
