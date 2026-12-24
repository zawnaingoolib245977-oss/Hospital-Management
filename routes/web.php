<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\Web\AddressController;
use App\Http\Controllers\Web\AddressLocationController;
use App\Http\Controllers\Web\AppointmentController;
use App\Http\Controllers\Web\ConsultationController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DepartmentController;
use App\Http\Controllers\Web\DispensingController;
use App\Http\Controllers\Web\FinancialReportController;
use App\Http\Controllers\Web\DoctorProfileController;
use App\Http\Controllers\Web\DoctorScheduleController;
use App\Http\Controllers\Web\GuestAppointmentController;
use App\Http\Controllers\Web\GuestStaffReviewController;
use App\Http\Controllers\Web\InvoiceController;
use App\Http\Controllers\Web\MasterDataCategoryController;
use App\Http\Controllers\Web\MasterDataItemController;
use App\Http\Controllers\Web\MedicalRecordController;
use App\Http\Controllers\Web\MedicineBatchController;
use App\Http\Controllers\Web\MedicineController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\MessageController;
use App\Http\Controllers\Web\PatientController;
use App\Http\Controllers\Web\PatientVisitController;
use App\Http\Controllers\Web\PaymentManagementController;
use App\Http\Controllers\Web\PublicSiteController;
use App\Http\Controllers\Web\PermissionController;
use App\Http\Controllers\Web\PrescriptionController;
use App\Http\Controllers\Web\RoleController;
use App\Http\Controllers\Web\StaffController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\VitalSignsController;
use App\Http\Controllers\Web\WebsiteContentController;
use App\Http\Controllers\Web\WebsiteSettingsController;
use App\Http\Middleware\PreventAuthenticatedResponseCaching;
use App\Support\AdminDashboardAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::view('/about', 'public.about')->name('about');
Route::get('/departments', [PublicSiteController::class, 'departments'])->name('public.departments.index');
Route::get('/doctors', [PublicSiteController::class, 'doctors'])->name('public.doctors.index');
Route::get('/doctors/{doctor}/profile', [PublicSiteController::class, 'showDoctor'])->name('public.doctors.show');
Route::get('/doctors/{doctor}/profile-image', [DoctorProfileController::class, 'publicImage'])
    ->name('public.doctors.image');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', PreventAuthenticatedResponseCaching::class, 'verified', 'can:access-admin-dashboard', 'password.changed'])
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
})->middleware(['auth', PreventAuthenticatedResponseCaching::class, 'password.changed'])->name('active-role.update');

Route::middleware(['auth', PreventAuthenticatedResponseCaching::class, 'resolve.role.dashboard', 'share.active.role', 'password.changed'])
    ->prefix('{roleSlug}')
    ->where(['roleSlug' => '[A-Za-z0-9][A-Za-z0-9-]*'])
    ->name('role.')
    ->group(function () {
        Route::get('/dashboard', DashboardController::class)
            ->middleware('verified')
            ->name('dashboard');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::patch('/profile/staff-address', [ProfileController::class, 'updateStaffAddress'])->name('profile.staff-address.update');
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

        Route::prefix('website-content')
            ->name('website-content.')
            ->middleware('can:website-content.manage')
            ->controller(WebsiteContentController::class)
            ->group(function () {
                Route::get('/', 'listing')->name('index');
                Route::get('/{page}/edit', 'edit')->name('edit');
                Route::put('/{page}/draft', 'saveDraft')->name('draft.update');
                Route::get('/{page}/preview', 'preview')->name('preview');
                Route::post('/{page}/publish', 'publish')->name('publish');
                Route::patch('/{page}/unpublish', 'unpublish')->name('unpublish');
            });

        Route::prefix('website-settings')->name('website-settings.')->middleware('can:website-settings.manage')->controller(WebsiteSettingsController::class)->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'saveSettings')->name('update');
        });

        Route::prefix('users')
            ->name('users.')
            ->group(function () {
                Route::get('/recover-account', [UserController::class, 'recoverAccountForm'])
                    ->name('recover-account');

                Route::post('/recover-account', [UserController::class, 'recoverAccount'])
                    ->name('recover-account.store');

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

                Route::patch('/{user}/activate', [UserController::class, 'activate'])
                    ->middleware('can:users.manage-status')
                    ->name('activate');

                Route::patch('/{user}/deactivate', [UserController::class, 'deactivate'])
                    ->middleware('can:users.manage-status')
                    ->name('deactivate');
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

        Route::get('/doctor-schedule-history', [DoctorScheduleController::class, 'history'])
            ->middleware('can:doctors.manage')
            ->name('doctor-schedule-history.index');

        Route::prefix('my-schedule')
            ->name('doctor-schedules.')
            ->group(function () {
                Route::get('/', [DoctorScheduleController::class, 'mySchedules'])->name('index');
                Route::post('/overrides', [DoctorScheduleController::class, 'addMyOverrides'])->name('overrides.store');
                Route::put('/overrides/{override}', [DoctorScheduleController::class, 'updateMyOverride'])->name('overrides.update');
                Route::delete('/overrides/{override}', [DoctorScheduleController::class, 'deleteMyOverride'])->name('overrides.destroy');
                Route::get('/create', [DoctorScheduleController::class, 'myCreateSchedulePage'])->name('create');
                Route::post('/', [DoctorScheduleController::class, 'mySubmit'])->name('store');
                Route::get('/{schedule}/edit', [DoctorScheduleController::class, 'myEditSchedulePage'])->name('edit');
                Route::put('/{schedule}', [DoctorScheduleController::class, 'myUpdateSchedule'])->name('update');
                Route::patch('/{schedule}/deactivate', [DoctorScheduleController::class, 'myDeactivate'])->name('deactivate');
                Route::patch('/{schedule}/reactivate', [DoctorScheduleController::class, 'myReactivate'])->name('reactivate');
                Route::post('/unavailabilities', [DoctorScheduleController::class, 'addMyUnavailability'])->name('unavailabilities.store');
                Route::patch('/unavailabilities/{unavailability}/deactivate', [DoctorScheduleController::class, 'deactivateMyUnavailability'])->name('unavailabilities.deactivate');
                Route::post('/{schedule}/breaks', [DoctorScheduleController::class, 'addMyBreak'])->name('breaks.store');
                Route::delete('/{schedule}/breaks/{breakRecord}', [DoctorScheduleController::class, 'removeMyBreak'])->name('breaks.destroy');
            });

        Route::get('/doctor-schedule-requests', [DoctorScheduleController::class, 'requests'])
            ->middleware('can:doctors.manage')->name('doctor-schedule-requests.index');
        Route::post('/doctor-schedule-requests/{scheduleRequest}/review', [DoctorScheduleController::class, 'reviewRequest'])
            ->middleware('can:doctors.manage')->name('doctor-schedule-requests.review');

        Route::prefix('staff')
            ->name('staff.')
            ->middleware('can:staff.view')
            ->group(function () {
                Route::get('/', [StaffController::class, 'index'])->name('index');
                Route::get('/create', [StaffController::class, 'createPage'])->name('create');
                Route::post('/', [StaffController::class, 'storeStaff'])->name('store');
                Route::get('/{staff}/edit', [StaffController::class, 'editStaff'])->name('edit');
                Route::put('/{staff}', [StaffController::class, 'updateStaff'])->name('update');
                Route::patch('/{staff}/deactivate', [StaffController::class, 'deactivate'])->name('deactivate');
                Route::patch('/{staff}/reactivate', [StaffController::class, 'reactivate'])->name('reactivate');
                Route::get('/{staff}', [StaffController::class, 'show'])->name('show');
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

        Route::get('/medical-records', [MedicalRecordController::class, 'listing'])
            ->name('medical-records.index');

        Route::prefix('invoices')->name('invoices.')->group(function () {
            Route::get('/', [InvoiceController::class, 'listing'])->middleware('can:invoices.view')->name('index');
            Route::get('/create', [InvoiceController::class, 'createInvoicePage'])->middleware('can:invoices.create')->name('create');
            Route::post('/', [InvoiceController::class, 'storeInvoice'])->middleware('can:invoices.create')->name('store');
            Route::get('/{invoice}', [InvoiceController::class, 'showInvoice'])->middleware('can:invoices.view')->name('show');
        });

        Route::prefix('payments')->name('payments.')->group(function () {
            Route::get('/', [PaymentManagementController::class, 'listing'])->middleware('can:payments.view')->name('index');
            Route::get('/create', [PaymentManagementController::class, 'createPaymentPage'])->middleware('can:payments.create')->name('create');
            Route::post('/', [PaymentManagementController::class, 'recordPayment'])->middleware('can:payments.create')->name('store');
            Route::patch('/{payment}/verify', [PaymentManagementController::class, 'verifyPayment'])->name('verify');
            Route::patch('/{payment}/reject', [PaymentManagementController::class, 'rejectPayment'])->name('reject');
            Route::get('/{payment}', [PaymentManagementController::class, 'showPayment'])->middleware('can:payments.view')->name('show');
            Route::get('/{payment}/receipt', [PaymentManagementController::class, 'showReceipt'])->middleware('can:payments.view')->name('receipt');
        });

        Route::get('/reports', [FinancialReportController::class, 'listing'])
            ->middleware('can:reports.view')
            ->name('reports.index');

        Route::prefix('patients/{patient}/medical-record')
            ->name('medical-records.')
            ->group(function () {
                Route::get('/', [MedicalRecordController::class, 'showRecord'])->name('show');
                Route::get('/create', [MedicalRecordController::class, 'create'])->name('create');
                Route::get('/edit', [MedicalRecordController::class, 'edit'])->name('edit');
                Route::put('/', [MedicalRecordController::class, 'save'])->name('store');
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

                Route::get('/{id}', [AppointmentController::class, 'show'])
                    ->middleware('can:appointments.view')
                    ->name('show');

                Route::patch('/{appointment}/confirm', [AppointmentController::class, 'confirm'])
                    ->middleware('can:appointments.update')
                    ->name('confirm');

                Route::patch('/{appointment}/reject', [AppointmentController::class, 'reject'])
                    ->middleware('can:appointments.update')
                    ->name('reject');

                Route::patch('/{appointment}/cancel', [AppointmentController::class, 'cancel'])
                    ->middleware('can:appointments.cancel')
                    ->name('cancel');

                Route::patch('/{appointment}/complete', [AppointmentController::class, 'complete'])
                    ->middleware('can:appointments.update')
                    ->name('complete');

                Route::patch('/{appointment}/no-show', [AppointmentController::class, 'noShow'])
                    ->middleware('can:appointments.update')
                    ->name('no-show');

                Route::patch('/{appointment}/check-in', [AppointmentController::class, 'checkIn'])
                    ->middleware('can:visits.create')
                    ->name('check-in');
            });

        Route::prefix('patient-visits')
            ->name('patient-visits.')
            ->middleware('can:visits.view')
            ->group(function () {
                Route::get('/', [PatientVisitController::class, 'index'])->name('index');
                Route::get('/{patientVisit}', [PatientVisitController::class, 'show'])->name('show');
                Route::get('/{patientVisit}/vitals', [VitalSignsController::class, 'form'])
                    ->middleware('can:consultations.vitals.view')
                    ->name('vitals.show');
                Route::put('/{patientVisit}/vitals', [VitalSignsController::class, 'save'])
                    ->name('vitals.update');
            });

        Route::post('/patient-visits/{patientVisit}/consultation', [ConsultationController::class, 'start'])
            ->middleware('can:consultations.create')
            ->name('consultations.start');

        Route::get('/consultations', [ConsultationController::class, 'index'])
            ->middleware('can:consultations.view')
            ->name('consultations.index');

        Route::get('/consultations/{consultation}', [ConsultationController::class, 'show'])
            ->middleware('can:consultations.view')
            ->name('consultations.show');

        Route::patch('/consultations/{consultation}/complete', [ConsultationController::class, 'complete'])
            ->middleware('can:consultations.update')
            ->name('consultations.complete');

        Route::get('/consultations/{consultation}/prescriptions/create', [PrescriptionController::class, 'create'])
            ->middleware('can:prescriptions.create')
            ->name('prescriptions.create');

        Route::post('/consultations/{consultation}/prescriptions', [PrescriptionController::class, 'store'])
            ->middleware('can:prescriptions.create')
            ->name('prescriptions.store');

        Route::get('/prescriptions', [PrescriptionController::class, 'index'])
            ->middleware('can:prescriptions.view')
            ->name('prescriptions.index');

        Route::get('/prescriptions/record', [PrescriptionController::class, 'recordPage'])
            ->middleware('can:prescriptions.create')
            ->name('prescriptions.record');

        Route::post('/prescriptions/record', [PrescriptionController::class, 'record'])
            ->middleware('can:prescriptions.create')
            ->name('prescriptions.record.store');

        Route::get('/prescriptions/{prescription}/original-image', [PrescriptionController::class, 'originalImage'])
            ->middleware('can:prescriptions.view')
            ->name('prescriptions.original-image');

        Route::get('/prescriptions/{prescription}', [PrescriptionController::class, 'show'])
            ->middleware('can:prescriptions.view')
            ->name('prescriptions.show');

        Route::get('/dispensings', [DispensingController::class, 'index'])
            ->middleware('can:dispensings.view')
            ->name('dispensings.index');

        Route::get('/dispensing-history', [DispensingController::class, 'history'])
            ->middleware('can:dispensings.view')
            ->name('dispensing-history.index');

        Route::post('/prescriptions/{prescription}/dispensings', [DispensingController::class, 'store'])
            ->middleware('can:prescriptions.dispense')
            ->name('dispensings.store');

        Route::get('/dispensings/{dispensing}', [DispensingController::class, 'show'])
            ->middleware('can:dispensings.view')
            ->name('dispensings.show');

        Route::prefix('guest-pending-bookings')
            ->name('guest-pending-bookings.')
            ->group(function () {
                Route::get('/', [GuestStaffReviewController::class, 'queue'])
                    ->middleware('can:appointments.view')
                    ->name('index');

                Route::get('/{pending}', [GuestStaffReviewController::class, 'detail'])
                    ->middleware('can:appointments.view')
                    ->name('show');

                Route::post('/{pending}/confirm', [GuestStaffReviewController::class, 'confirm'])
                    ->middleware('can:appointments.update')
                    ->name('confirm');

                Route::post('/{pending}/reject', [GuestStaffReviewController::class, 'reject'])
                    ->middleware('can:appointments.update')
                    ->name('reject');
            });

        Route::prefix('medicines')
            ->name('medicines.')
            ->group(function () {
                Route::get('/', [MedicineController::class, 'index'])
                    ->middleware('can:medicines.view')
                    ->name('index');

                Route::get('/create', [MedicineController::class, 'createPage'])
                    ->middleware('can:medicines.manage')
                    ->name('create');

                Route::post('/', [MedicineController::class, 'store'])
                    ->middleware('can:medicines.manage')
                    ->name('store');

                Route::get('/{medicine}', [MedicineController::class, 'show'])
                    ->middleware('can:medicines.view')
                    ->name('show');

                Route::get('/{medicine}/edit', [MedicineController::class, 'editPage'])
                    ->middleware('can:medicines.manage')
                    ->name('edit');

                Route::put('/{medicine}', [MedicineController::class, 'update'])
                    ->middleware('can:medicines.manage')
                    ->name('update');

                Route::patch('/{medicine}/deactivate', [MedicineController::class, 'deactivate'])
                    ->middleware('can:medicines.manage')
                    ->name('deactivate');

                Route::patch('/{medicine}/reactivate', [MedicineController::class, 'reactivate'])
                    ->middleware('can:medicines.manage')
                    ->name('reactivate');
            });

        Route::prefix('medicine-batches')
            ->name('medicine-batches.')
            ->group(function () {
                Route::get('/', [MedicineBatchController::class, 'index'])
                    ->middleware('can:medicines.expiry.view')
                    ->name('index');

                Route::get('/create', [MedicineBatchController::class, 'createPage'])
                    ->middleware('can:medicines.expiry.manage')
                    ->name('create');

                Route::post('/', [MedicineBatchController::class, 'store'])
                    ->middleware('can:medicines.expiry.manage')
                    ->name('store');

                Route::get('/{batch}', [MedicineBatchController::class, 'show'])
                    ->middleware('can:medicines.expiry.view')
                    ->name('show');

                Route::get('/{batch}/edit', [MedicineBatchController::class, 'editPage'])
                    ->middleware('can:medicines.expiry.manage')
                    ->name('edit');

                Route::put('/{batch}', [MedicineBatchController::class, 'update'])
                    ->middleware('can:medicines.expiry.manage')
                    ->name('update');
            });
    });

// Dynamic Master Data CRUD.
// Permission is assigned to roles through the existing RBAC system.
// Keep these routes outside the {roleSlug} group because the generic
// parent controller reads the first route parameter as the resource ID.
Route::middleware(['auth', PreventAuthenticatedResponseCaching::class, 'share.active.role', 'password.changed', 'can:manage master data'])->group(function () {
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
    ->middleware(['auth', PreventAuthenticatedResponseCaching::class, 'password.changed'])
    ->name('profile.image');

Route::middleware(['auth', PreventAuthenticatedResponseCaching::class, 'share.active.role', 'password.changed'])->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'list'])->name('index');
    Route::patch('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
    Route::patch('/{notification}/read', [NotificationController::class, 'markRead'])->name('read');
});

Route::middleware(['auth', PreventAuthenticatedResponseCaching::class, 'share.active.role', 'password.changed'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profile/booking-options', [ProfileController::class, 'bookingOptions'])->name('profile.booking.options');
    Route::post('/profile/booking', [ProfileController::class, 'storeBooking'])->name('profile.booking.store');
    Route::patch('/profile/notifications/{notification}/read', [ProfileController::class, 'markAppointmentNotificationRead'])
        ->name('profile.notifications.read');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/patient', [ProfileController::class, 'updatePatient'])->name('profile.patient.update');
    Route::post('/profile/email-change/resend', [ProfileController::class, 'resendEmailChange'])->name('profile.email-change.resend');
    Route::post('/profile/email-change/verify', [ProfileController::class, 'verifyEmailChange'])->name('profile.email-change.verify');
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
        ->middleware(['auth', PreventAuthenticatedResponseCaching::class, 'share.active.role', 'password.changed', "can:{$permission}"])
        ->name("legacy.{$resource}");
}

Route::prefix('messages')
    ->name('messages.')
    ->middleware(['auth', PreventAuthenticatedResponseCaching::class, 'can:manage messages'])
    ->group(function () {
        Route::get('/', [MessageController::class, 'index'])->name('index');
        Route::get('/create', [MessageController::class, 'create'])->name('create');
        Route::post('/', [MessageController::class, 'store'])->name('store');
        Route::get('/{message}/edit', [MessageController::class, 'edit'])->name('edit');
        Route::put('/{message}', [MessageController::class, 'update'])->name('update');
        Route::delete('/{message}/{key}', [MessageController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', PreventAuthenticatedResponseCaching::class])->group(function () {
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

Route::middleware('guest')->prefix('guest-appointments')->name('guest.appointments.')->group(function () {
    Route::get('/', [GuestAppointmentController::class, 'create'])
        ->name('create');

    Route::get('/options', [GuestAppointmentController::class, 'options'])
        ->name('options');

    Route::post('/pending', [GuestAppointmentController::class, 'storePending'])
        ->middleware(['throttle:6,1', 'recaptcha:guest_booking_pending'])
        ->name('pending.store');

    Route::post('/otp/send', [GuestAppointmentController::class, 'send'])
        ->middleware(['throttle:3,1', 'recaptcha:guest_otp_send'])
        ->name('otp.send');

    Route::post('/otp/resend', [GuestAppointmentController::class, 'resend'])
        ->middleware(['throttle:3,1', 'recaptcha:guest_otp_resend'])
        ->name('otp.resend');

    Route::post('/otp/verify', [GuestAppointmentController::class, 'verify'])
        ->middleware(['throttle:12,1', 'recaptcha:guest_otp_verify'])
        ->name('otp.verify');

    Route::post('/otp/invalidate', [GuestAppointmentController::class, 'invalidate'])
        ->middleware(['throttle:6,1', 'recaptcha:guest_otp_invalidate'])
        ->name('otp.invalidate');

    Route::post('/complete', [GuestAppointmentController::class, 'complete'])
        ->middleware(['throttle:12,1', 'recaptcha:guest_booking_complete'])
        ->name('complete');

    Route::post('/booking/submit', [GuestAppointmentController::class, 'submit'])
        ->middleware(['throttle:6,1', 'recaptcha:guest_booking_submit'])
        ->name('booking.submit');
});

Route::get('/guest-appointments/login-resume/{pendingId}/{nonce}', [GuestAppointmentController::class, 'resumeLogin'])
    ->middleware(['auth', PreventAuthenticatedResponseCaching::class, 'signed'])
    ->name('guest.appointments.login.resume');

