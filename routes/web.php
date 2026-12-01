<?php

use App\Http\Controllers\AdminVehicleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DayOffController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserTypeController;
use App\Http\Controllers\VehicleController;
use App\Http\Middleware\ActiveUser;
use App\Http\Middleware\EnsureAddressComplete;
use App\Http\Middleware\PermissionMiddleware;
use Illuminate\Support\Facades\Route;

// ---------- Guests ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// ---------- Logged-in, ACTIVE users ----------
// Access is decided by the PERMISSIONS ticked for the user's type (User Types -> Edit).
// The middleware lets the user in when their type has ANY ONE of the listed permissions.
Route::middleware(['auth', ActiveUser::class, EnsureAddressComplete::class])->group(function () {
    $perm = PermissionMiddleware::class;

    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile Management / Settings (everybody)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/geocode', [ProfileController::class, 'geocode'])->name('profile.geocode');

    // In-app notifications (the bell in the menu)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');

    // User Types + their access
    Route::middleware($perm . ':user_types.manage')->group(function () {
        Route::resource('user-types', UserTypeController::class)->except('show');
        Route::patch('/user-types/{user_type}/restore', [UserTypeController::class, 'restore'])
            ->withTrashed()->name('user-types.restore');
    });

    // User Management (+ a user's vehicles)
    Route::middleware($perm . ':users.manage')->group(function () {
        Route::resource('users', UserController::class)->except('show');
        Route::patch('/users/{user}/restore', [UserController::class, 'restore'])->withTrashed()->name('users.restore');
        Route::resource('users.vehicles', AdminVehicleController::class)->except('show');
        Route::patch('/users/{user}/vehicles/{vehicle}/restore', [AdminVehicleController::class, 'restore'])
            ->withTrashed()->name('users.vehicles.restore');
    });

    // ---- Bookings: one list, one form ----
    Route::get('/bookings', [BookingController::class, 'index'])
        ->middleware($perm . ':bookings.view_all,bookings.view_open,bookings.view_own,bookings.view_assigned')
        ->name('bookings.index');

    Route::middleware($perm . ':bookings.create,bookings.create_for_others')->group(function () {
        Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
        Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    });

    // Details page (the controller checks that the user may see THIS booking)
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])
        ->whereNumber('booking')->name('bookings.show');

    Route::middleware($perm . ':bookings.edit')->group(function () {
        Route::get('/bookings/{booking}/edit', [BookingController::class, 'edit'])->whereNumber('booking')->name('bookings.edit');
        Route::put('/bookings/{booking}', [BookingController::class, 'update'])->whereNumber('booking')->name('bookings.update');
    });

    Route::delete('/bookings/{booking}', [BookingController::class, 'destroy'])
        ->middleware($perm . ':bookings.delete')->whereNumber('booking')->name('bookings.destroy');

    Route::patch('/bookings/{booking}/restore', [BookingController::class, 'restore'])
        ->middleware($perm . ':bookings.delete')->withTrashed()->whereNumber('booking')->name('bookings.restore');

    // Mechanic: ACCEPT an open request, then update its status
    Route::post('/bookings/{booking}/accept', [BookingController::class, 'accept'])
        ->middleware($perm . ':bookings.accept')->whereNumber('booking')->name('bookings.accept');

    Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])
        ->middleware($perm . ':bookings.update_status')->whereNumber('booking')->name('bookings.status');

    // Mechanic: days off (blocked on the clients' calendar)
    Route::middleware($perm . ':days_off.manage')->group(function () {
        Route::get('/days-off', [DayOffController::class, 'index'])->name('days-off.index');
        Route::post('/days-off', [DayOffController::class, 'store'])->name('days-off.store');
        Route::put('/days-off/weekly', [DayOffController::class, 'weekly'])->name('days-off.weekly');
        Route::delete('/days-off/{dayOff}', [DayOffController::class, 'destroy'])->name('days-off.destroy');
    });

    // The client's calendar asks: which days is this mechanic off?
    Route::get('/mechanics/{user}/days-off', [BookingController::class, 'mechanicDaysOff'])
        ->middleware($perm . ':bookings.create,bookings.create_for_others,bookings.change_mechanic')
        ->name('mechanics.days_off');

    // Mechanic: set / adjust the fee (service fee + night surcharge)
    Route::post('/bookings/{booking}/fee', [BookingController::class, 'setFee'])
        ->middleware($perm . ':bookings.set_fee')->whereNumber('booking')->name('bookings.fee');

    // Client: change the preferred date / time of a pending request
    Route::post('/bookings/{booking}/preferred', [BookingController::class, 'setPreferred'])
        ->middleware($perm . ':bookings.change_mechanic')->whereNumber('booking')->name('bookings.preferred');

    // Mechanic: which times am I already busy? (used by the slot picker on the schedule forms)
    Route::get('/bookings/availability', [BookingController::class, 'availability'])
        ->middleware($perm . ':bookings.schedule')->name('bookings.availability');

    // Mechanic: set the day/time of one job, or of a whole batch of nearby jobs
    Route::post('/bookings/schedule-batch', [BookingController::class, 'scheduleBatch'])
        ->middleware($perm . ':bookings.schedule')->name('bookings.schedule_batch');

    Route::post('/bookings/{booking}/schedule', [BookingController::class, 'schedule'])
        ->middleware($perm . ':bookings.schedule')->whereNumber('booking')->name('bookings.schedule');

    // Client: switch mechanic / open the pending request to all mechanics
    Route::post('/bookings/{booking}/reassign', [BookingController::class, 'reassign'])
        ->middleware($perm . ':bookings.change_mechanic')->whereNumber('booking')->name('bookings.reassign');

    // Client: rate the mechanic after the job is completed
    Route::post('/bookings/{booking}/rate', [BookingController::class, 'rate'])
        ->middleware($perm . ':bookings.rate')->whereNumber('booking')->name('bookings.rate');

    // My vehicles
    Route::middleware($perm . ':vehicles.own')->group(function () {
        Route::resource('vehicles', VehicleController::class)->except('show');
        Route::patch('/vehicles/{vehicle}/restore', [VehicleController::class, 'restore'])
            ->withTrashed()->name('vehicles.restore');
    });
});
