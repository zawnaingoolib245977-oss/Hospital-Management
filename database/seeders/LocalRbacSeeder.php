<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class LocalRbacSeeder extends Seeder
{
    /**
     * System-level permissions.
     * Reserved for Super Admin (Developer / System Owner).
     */
    private const STARTER_PERMISSIONS = [
        'manage users',
        'manage roles',
        'manage permissions',
        'manage master data',
        'manage system permissions',
        'manage departments',
    ];

    /**
     * Permissions available in the hospital permission catalog.
     */
    private const HOSPITAL_PERMISSIONS = [
        // User Management
        'users.view',
        'users.create',
        'users.update',
        'users.manage-status',

        // Role Management
        'roles.view',
        'roles.create',
        'roles.update',
        'roles.delete',
        'roles.assign',

        // Permission Management
        'permissions.view',
        'permissions.assign',

        // Patient Management
        'patients.view',
        'patients.create',
        'patients.update',
        'patients.manage-status',

        // Medical Records
        'medical-records.view',
        'medical-records.create',
        'medical-records.update',

        // Staff Management
        'staff.view',
        'staff.create',
        'staff.update',
        'staff.manage-status',

        // Doctor Management
        'doctors.view',
        'doctors.manage',

        // Department Management
        'departments.manage',

        // Appointment Management
        'appointments.view',
        'appointments.create',
        'appointments.update',
        'appointments.cancel',

        // Visit Management
        'visits.view',
        'visits.create',
        'visits.update',

        // Consultation Management
        'consultations.view',
        'consultations.create',
        'consultations.update',
        'consultations.vitals.view',
        'consultations.vitals.create',
        'consultations.vitals.update',

        // Prescription Management
        'prescriptions.view',
        'prescriptions.create',
        'prescriptions.update',

        // Medicine Management
        'medicines.view',
        'medicines.manage',

        // Pharmacy Inventory
        'pharmacy-inventory.view',
        'pharmacy-inventory.manage',

        // Medicine Expiry
        'medicines.expiry.view',
        'medicines.expiry.manage',

        // Dispensing
        'dispensings.view',
        'prescriptions.dispense',

        // Services
        'services.view',
        'services.manage',

        // Website Content Management
        'website-content.manage',

        // Billing
        'invoices.view',
        'invoices.create',
        'payments.view',
        'payments.create',
        'payments.verify',

        // Dashboard and Reports
        'dashboard.view',
        'reports.view',
        'reports.export',
    ];

    /**
     * Hospital Admin billing permissions include payment creation and verification.
     */
    private const HOSPITAL_ADMIN_PERMISSIONS = [
        'dashboard.view',

        // User Management
        'users.view',
        'users.create',
        'users.update',
        'users.manage-status',

        // Role Management
        'roles.view',
        'roles.create',
        'roles.update',
        'roles.delete',
        'roles.assign',

        // Department Management
        'departments.manage',

        // Doctor Management
        'doctors.manage',

        // Staff Management
        'staff.view',
        'staff.create',
        'staff.update',
        'staff.manage-status',

        // Patient Management
        'patients.view',
        'patients.create',
        'patients.update',
        'patients.manage-status',

        // Appointment Management
        'appointments.view',
        'appointments.create',
        'appointments.update',
        'appointments.cancel',

        // Clinical Data
        'medical-records.view',
        'medical-records.create',
        'medical-records.update',
        'consultations.view',
        'prescriptions.view',

        // Medicine Management
        'medicines.view',
        'medicines.manage',
        'medicines.expiry.view',
        'medicines.expiry.manage',

        // Services
        'services.view',
        'services.manage',

        // Website Content
        'website-content.manage',

        // Billing Management
        'invoices.view',
        'payments.view',
        'payments.create',
        'payments.verify',

        // Reports
        'reports.view',
        'reports.export',
    ];

    public const PASSWORD = 'LocalOnly!2026';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        /*
         * 1. Create all permission records.
         */
        $permissionNames = array_unique(array_merge(
            self::STARTER_PERMISSIONS,
            self::HOSPITAL_PERMISSIONS
        ));

        $permissions = [];

        foreach ($permissionNames as $name) {
            $permissions[$name] = Permission::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        /*
         * 2. Define Super Admin and Hospital Roles.
         *
         * Super Admin is reserved for the Developer / System Owner.
         * This seeder does not create a Super Admin account.
         */
        $roleDefinitions = [

            'super-admin' => [
                'manage users',
                'manage roles',
                'manage permissions',
                'manage master data',
                'manage system permissions',
            ],

            'Hospital Admin' => self::HOSPITAL_ADMIN_PERMISSIONS,

            'Doctor' => [
                'dashboard.view',
                'patients.view',
                'medical-records.view',
                'medical-records.create',
                'medical-records.update',
                'appointments.view',
                'visits.view',
                'consultations.view',
                'consultations.create',
                'consultations.update',
                'consultations.vitals.view',
                'consultations.vitals.create',
                'consultations.vitals.update',
                'prescriptions.view',
                'prescriptions.create',
                'prescriptions.update',
            ],

            'Nurse' => [
                'dashboard.view',
                'patients.view',
                'medical-records.view',
                'appointments.view',
                'visits.view',
                'consultations.vitals.view',
                'consultations.vitals.create',
                'consultations.vitals.update',
            ],

            'Receptionist' => [
                'dashboard.view',
                'patients.view',
                'patients.create',
                'patients.update',
                'appointments.view',
                'appointments.create',
                'appointments.update',
                'appointments.cancel',
                'visits.view',
                'visits.create',
                'visits.update',
            ],

            'Accountant' => [
                'dashboard.view',
                'reports.view',
                'reports.export',
                'services.view',
                'invoices.view',
                'invoices.create',
                'payments.view',
                'payments.create',
                'payments.verify',
            ],

            'Pharmacist' => [
                'dashboard.view',
                'prescriptions.view',
                'prescriptions.dispense',
                'medicines.view',
                'medicines.manage',
                'pharmacy-inventory.view',
                'pharmacy-inventory.manage',
                'medicines.expiry.view',
                'medicines.expiry.manage',
                'dispensings.view',
            ],

            'Patient' => [
                'dashboard.view',
            ],
        ];

        /*
         * 3. Create roles and synchronize their permissions.
         */
        $roles = [];

        foreach ($roleDefinitions as $roleName => $permissionNames) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $rolePermissions = collect($permissionNames)
                ->map(fn ($name) => $permissions[$name]);

            $role->syncPermissions($rolePermissions);

            $roles[$roleName] = $role;
        }

        /*
         * 4. Create or recover the local Hospital Admin account.
         * This runs only in local/testing environments and never deletes users.
         */
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin.rbac1331@gmail.com'],
            [
                'first_name' => 'Hospital',
                'middle_name' => null,
                'last_name' => 'Admin',
                'email_verified_at' => now(),
                'password' => Hash::make(self::PASSWORD),
            ]
        );

        $admin->syncRoles([$roles['Hospital Admin']]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
