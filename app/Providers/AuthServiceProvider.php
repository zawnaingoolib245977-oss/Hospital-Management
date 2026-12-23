<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Models\ClientProfile;
use App\Models\CommonTable;
use App\Models\Consultation;
use App\Models\Department;
use App\Models\Dispensing;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Organization;
use App\Models\Patient;
use App\Models\PatientMedicalRecord;
use App\Models\PatientVisit;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Policies\AppointmentPolicy;
use App\Policies\ClientProfilePolicy;
use App\Policies\CommonTablePolicy;
use App\Policies\ConsultationPolicy;
use App\Policies\DepartmentPolicy;
use App\Policies\DispensingPolicy;
use App\Policies\DoctorProfilePolicy;
use App\Policies\MasterDataCategoryPolicy;
use App\Policies\MasterDataItemPolicy;
use App\Policies\MedicineBatchPolicy;
use App\Policies\MedicinePolicy;
use App\Policies\OrganizationPolicy;
use App\Policies\PatientPolicy;
use App\Policies\PatientMedicalRecordPolicy;
use App\Policies\PatientVisitPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PermissionPolicy;
use App\Policies\PrescriptionPolicy;
use App\Policies\RolePolicy;
use App\Policies\StaffPolicy;
use App\Policies\UserPolicy;
use App\Policies\WebsiteSettingPolicy;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        User::class => UserPolicy::class,
        Role::class => RolePolicy::class,
        Permission::class => PermissionPolicy::class,
        Organization::class => OrganizationPolicy::class,
        ClientProfile::class => ClientProfilePolicy::class,
        CommonTable::class => CommonTablePolicy::class,
        Consultation::class => ConsultationPolicy::class,
        MasterDataCategory::class => MasterDataCategoryPolicy::class,
        MasterDataItem::class => MasterDataItemPolicy::class,
        Department::class => DepartmentPolicy::class,
        Dispensing::class => DispensingPolicy::class,
        DoctorProfile::class => DoctorProfilePolicy::class,
        Staff::class => StaffPolicy::class,
        Patient::class => PatientPolicy::class,
        PatientMedicalRecord::class => PatientMedicalRecordPolicy::class,
        PatientVisit::class => PatientVisitPolicy::class,
        Invoice::class => InvoicePolicy::class,
        Payment::class => PaymentPolicy::class,
        WebsiteSetting::class => WebsiteSettingPolicy::class,
        Appointment::class => AppointmentPolicy::class,
        Medicine::class => MedicinePolicy::class,
        MedicineBatch::class => MedicineBatchPolicy::class,
        Prescription::class => PrescriptionPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        /*
         * Scope permission checks inside role-prefixed dashboards to the
         * selected role plus direct user permissions. This prevents a
         * permission inherited from another assigned role from leaking
         * into the active role's dashboard.
         */
        Gate::before(function (User $user, string $ability): ?bool {
            if (! request()->routeIs('role.*')) {
                return null;
            }

            $activeRole = request()->attributes->get('activeRole');

            if (! $activeRole instanceof Role) {
                return null;
            }

            $isWebPermission = Permission::query()
                ->where('guard_name', 'web')
                ->where('name', $ability)
                ->exists();

            if (! $isWebPermission) {
                // Spatie's Gate hook otherwise falls through and throws
                // PermissionDoesNotExist when a newly added permission has
                // not yet been created by the deployment migration/seed.
                if ($ability === 'website-settings.manage') {
                    return false;
                }

                return null;
            }

            return $activeRole->hasPermissionTo($ability, 'web')
                || $user->hasDirectPermission($ability);
        });

        Gate::define('access-admin-dashboard', [AdminDashboardAccess::class, 'allows']);
    }
}
