<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\MessageController;
use App\Http\Controllers\Web\MasterDataCategoryController;
use App\Http\Controllers\Web\MasterDataItemController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\PermissionController;
use App\Http\Controllers\Web\RoleController;
use App\Http\Controllers\Web\UserController;
use App\Support\AdminDashboardAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AddressController;
use App\Http\Controllers\Web\AddressLocationController;
use App\Http\Controllers\Web\DepartmentController;
use App\Http\Controllers\Web\DoctorProfileController;
use App\Http\Controllers\Web\DoctorScheduleController;
use App\Http\Controllers\Web\StaffController;
use App\Http\Controllers\Web\PatientController;
use App\Http\Controllers\Web\AppointmentController;

Route::view('/', 'home')->name('home');
Route::view('/about', 'public.about')->name('about');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'can:access-admin-dashboard'])
    ->name('dashboard');

Route::post('/active-role', function (Request $request) {
    $validated = $request->validate([
        'role_id' => ['required', 'integer'],
    ]);
    $role = AdminDashboardAccess::assignedRoles($request->user())
        ->firstWhere('id', (int) $validated['role_id']);

    abort_unless($role, 403);

    $request->session()->put('active_role_id', $role->getKey());

    return redirect()->route('role.dashboard', [
        'roleSlug' => AdminDashboardAccess::slugFor($role),
    ]);
})->middleware('auth')->name('active-role.update');

Route::middleware(['auth', 'resolve.role.dashboard', 'share.active.role'])
    ->prefix('{roleSlug}')
    ->where(['roleSlug' => '[A-Za-z0-9][A-Za-z0-9-]*'])
    ->name('role.')
    ->group(function () {
        Route::get('/dashboard', DashboardController::class)
            ->middleware('verified')
            ->name('dashboard');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/image', [ProfileController::class, 'updateImage'])->name('profile.image.update');
        Route::delete('/profile/image', [ProfileController::class, 'deleteImage'])->name('profile.image.delete');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::prefix('two-factor')
            ->name('twofactor.')
            ->group(function () {
                Route::get('/setup', [TwoFactorController::class, 'setup'])->name('setup');
                Route::post('/enable', [TwoFactorController::class, 'enable'])->name('enable');
                Route::post('/disable', [TwoFactorController::class, 'disable'])->name('disable');
            });

                    // Department Management
        Route::prefix('departments')
            ->name('departments.')
            ->middleware('can:departments.manage')
            ->group(function () {
                Route::get('/', [DepartmentController::class, 'index'])
                    ->name('index');

                Route::get('/create', [DepartmentController::class, 'createPage'])
                    ->name('create');

                Route::post('/', [DepartmentController::class, 'store'])
                    ->name('store');

                Route::get('/{department}', [DepartmentController::class, 'show'])
                    ->name('show');

                Route::get('/{department}/edit', [DepartmentController::class, 'editPage'])
                    ->name('edit');

                Route::put('/{department}', [DepartmentController::class, 'update'])
                    ->name('update');

                Route::patch('/{department}/deactivate', [DepartmentController::class, 'deactivate'])
                    ->name('deactivate');

                Route::patch('/{department}/reactivate', [DepartmentController::class, 'reactivate'])
                    ->name('reactivate');
            });

        Route::prefix('users')
            ->name('users.')
            ->group(function () {
                Route::get('/', [UserController::class, 'index'])
                    ->middleware('can:users.view')
                    ->name('index');

                Route::get('/create', [UserController::class, 'create'])
                    ->middleware('can:users.create')
                    ->name('create');

                Route::post('/', [UserController::class, 'store'])
                    ->middleware('can:users.create')
                    ->name('store');

                Route::get('/{user}', [UserController::class, 'show'])
                    ->middleware('can:users.view')
                    ->name('show');

                Route::get('/{user}/edit', [UserController::class, 'edit'])
                    ->middleware('can:users.update')
                    ->name('edit');

                Route::put('/{user}', [UserController::class, 'update'])
                    ->middleware('can:users.update')
                    ->name('update');

                Route::delete('/{user}', [UserController::class, 'destroy'])
                    ->middleware('can:users.manage-status')
                    ->name('destroy');
            });

        
        Route::prefix('roles')
            ->name('roles.')
            ->group(function () {
                Route::get('/', [RoleController::class, 'index'])
                    ->name('index');

                Route::get('/create', [RoleController::class, 'create'])
                    ->name('create');

                Route::post('/', [RoleController::class, 'store'])
                    ->name('store');

                Route::get('/{role}/edit', [RoleController::class, 'edit'])
                    ->name('edit');

                Route::put('/{role}', [RoleController::class, 'update'])
                    ->name('update');

                Route::delete('/{role}', [RoleController::class, 'destroy'])
                    ->name('destroy');
            });


        Route::prefix('permissions')
            ->name('permissions.')
            ->middleware('can:manage permissions')
            ->group(function () {
                Route::get('/', [PermissionController::class, 'index'])->name('index');
                Route::get('/create', [PermissionController::class, 'create'])->name('create');
                Route::post('/', [PermissionController::class, 'store'])->name('store');
                Route::get('/{permission}/edit', [PermissionController::class, 'edit'])->name('edit');
                Route::put('/{permission}', [PermissionController::class, 'update'])->name('update');
                Route::delete('/{permission}', [PermissionController::class, 'destroy'])->name('destroy');
            });


        Route::prefix('doctors')
            ->name('doctors.')
            ->middleware('can:doctors.manage')
            ->group(function () {
                Route::get('/', [DoctorProfileController::class, 'index'])->name('index');
                Route::get('/create', [DoctorProfileController::class, 'createPage'])->name('create');
                Route::post('/', [DoctorProfileController::class, 'store'])->name('store');
                Route::get('/{doctor}', [DoctorProfileController::class, 'show'])->name('show');
                Route::get('/{doctor}/edit', [DoctorProfileController::class, 'editPage'])->name('edit');
                Route::put('/{doctor}', [DoctorProfileController::class, 'update'])->name('update');
                Route::patch('/{doctor}/deactivate', [DoctorProfileController::class, 'deactivate'])->name('deactivate');
                Route::patch('/{doctor}/reactivate', [DoctorProfileController::class, 'reactivate'])->name('reactivate');

                Route::prefix('{doctor}/schedules')
                    ->name('schedules.')
                    ->group(function () {
                        Route::get('/', [DoctorScheduleController::class, 'listSchedules'])->name('index');
                        Route::get('/create', [DoctorScheduleController::class, 'createSchedulePage'])->name('create');
                        Route::post('/', [DoctorScheduleController::class, 'submit'])->name('store');
                        Route::get('/{schedule}/edit', [DoctorScheduleController::class, 'editSchedulePage'])->name('edit');
                        Route::put('/{schedule}', [DoctorScheduleController::class, 'updateSchedule'])->name('update');
                        Route::patch('/{schedule}/deactivate', [DoctorScheduleController::class, 'deactivate'])->name('deactivate');
                        Route::patch('/{schedule}/reactivate', [DoctorScheduleController::class, 'reactivate'])->name('reactivate');
                    });
            });


        Route::prefix('staff')
            ->name('staff.')
            ->middleware('can:staff.view')
            ->group(function () {
                Route::get('/', [StaffController::class, 'index'])->name('index');
                Route::get('/{staff}', [StaffController::class, 'show'])->name('show');
                Route::delete('/{staff}', [StaffController::class, 'destroy'])
                    ->middleware('can:staff.manage-status')
                    ->name('destroy');
            });


        Route::prefix('patients')
            ->name('patients.')
            ->group(function () {
                Route::get('/', [PatientController::class, 'index'])
                    ->middleware('can:patients.view')
                    ->name('index');

                Route::get('/create', [PatientController::class, 'createPage'])
                    ->middleware('can:patients.create')
                    ->name('create');

                Route::post('/', [PatientController::class, 'store'])
                    ->middleware('can:patients.create')
                    ->name('store');

                Route::get('/{patient}', [PatientController::class, 'show'])
                    ->middleware('can:patients.view')
                    ->name('show');

                Route::get('/{patient}/edit', [PatientController::class, 'editPage'])
                    ->middleware('can:patients.update')
                    ->name('edit');

                Route::put('/{patient}', [PatientController::class, 'update'])
                    ->middleware('can:patients.update')
                    ->name('update');
            });

            Route::prefix('appointments')
            ->name('appointments.')
            ->group(function () {
                Route::get('/', [AppointmentController::class, 'index'])
                    ->middleware('can:appointments.view')
                    ->name('index');

                Route::get('/create', [AppointmentController::class, 'createPage'])
                    ->middleware('can:appointments.create')
                    ->name('create');

                Route::post('/', [AppointmentController::class, 'store'])
                    ->middleware('can:appointments.create')
                    ->name('store');
            });
    });


// Dynamic Master Data CRUD.
// Permission is assigned to roles through the existing RBAC system.
// Keep these routes outside the {roleSlug} group because the generic
// parent controller reads the first route parameter as the resource ID.
Route::middleware(['auth', 'share.active.role', 'can:manage master data'])->group(function () {
    Route::prefix('master-data-categories')
        ->name('master-data-categories.')
        ->group(function () {
            Route::get('/create', [MasterDataCategoryController::class, 'createPage'])->name('create');
            Route::get('/', [MasterDataCategoryController::class, 'index'])->name('index');
            Route::get('/{id}', [MasterDataCategoryController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [MasterDataCategoryController::class, 'editPage'])->name('edit');
            Route::post('/', [MasterDataCategoryController::class, 'store'])->name('store');
            Route::put('/{id}', [MasterDataCategoryController::class, 'update'])->name('update');
            Route::delete('/{id}', [MasterDataCategoryController::class, 'destroy'])->name('destroy');
        });

    Route::prefix('master-data-items')
        ->name('master-data-items.')
        ->group(function () {
            Route::get('/create', [MasterDataItemController::class, 'createPage'])->name('create');
            Route::get('/', [MasterDataItemController::class, 'index'])->name('index');
            Route::get('/{id}', [MasterDataItemController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [MasterDataItemController::class, 'editPage'])->name('edit');
            Route::post('/', [MasterDataItemController::class, 'store'])->name('store');
            Route::put('/{id}', [MasterDataItemController::class, 'update'])->name('update');
            Route::delete('/{id}', [MasterDataItemController::class, 'destroy'])->name('destroy');
        });
});

Route::get('/profile/image/{user}', [ProfileController::class, 'image'])
    ->middleware('auth')
    ->name('profile.image');

Route::middleware(['auth', 'share.active.role'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/image', [ProfileController::class, 'updateImage'])->name('profile.image.update');
    Route::delete('/profile/image', [ProfileController::class, 'deleteImage'])->name('profile.image.delete');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

    foreach ([
        'users' => 'manage users',
        'roles' => 'roles.view',
        'permissions' => 'manage permissions',
    ] as $resource => $permission) {

    Route::any("/{$resource}/{path?}", function (Request $request, ?string $path = null) use ($resource) {
        $role = AdminDashboardAccess::activeRole($request->user());
        abort_unless($role, 403);

        $suffix = $path === null || $path === ''
            ? ''
            : '/'.implode('/', array_map('rawurlencode', explode('/', trim($path, '/'))));
        $target = '/'.AdminDashboardAccess::slugFor($role)."/{$resource}{$suffix}";
        $query = $request->getQueryString();

        return redirect()->to($query ? "{$target}?{$query}" : $target, 307);
    })
        ->where('path', '.*')
        ->middleware(['auth', 'share.active.role', "can:{$permission}"])
        ->name("legacy.{$resource}");
}

Route::prefix('messages')
    ->name('messages.')
    ->middleware(['auth', 'can:manage messages'])
    ->group(function () {
        Route::get('/', [MessageController::class, 'index'])->name('index');
        Route::get('/create', [MessageController::class, 'create'])->name('create');
        Route::post('/', [MessageController::class, 'store'])->name('store');
        Route::get('/{message}/edit', [MessageController::class, 'edit'])->name('edit');
        Route::put('/{message}', [MessageController::class, 'update'])->name('update');
        Route::delete('/{message}/{key}', [MessageController::class, 'destroy'])->name('destroy');
    });


Route::middleware('auth')->group(function () {
    Route::get('/payment/select', [PaymentController::class, 'showPaymentForm'])->name('payment.select');
    Route::post('/payment/process', [PaymentController::class, 'processPayment'])->name('payment.process');
    Route::get('/payment/success', [PaymentController::class, 'paymentSuccess'])->name('payment.success');
    Route::get('/payment/cancel', [PaymentController::class, 'paymentCancel'])->name('payment.cancel');
});

Route::middleware('auth')->group(function () {
    Route::resource('addresses', AddressController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

    Route::prefix('address-locations')->name('address-locations.')->group(function () {
        Route::get('/countries/{country}/states', [AddressLocationController::class, 'states'])
            ->name('states');

        Route::get('/states/{state}/districts', [AddressLocationController::class, 'districts'])
            ->name('districts');

        Route::get('/districts/{district}/townships', [AddressLocationController::class, 'townships'])
            ->name('townships');

        Route::get('/townships/{township}/wards', [AddressLocationController::class, 'wards'])
            ->name('wards');
    });
});

require __DIR__.'/auth.php';
