<!-- Mobile Sidebar Overlay -->
<div
    x-cloak
    x-show="sidebarOpen"
    x-transition.opacity
    @click="sidebarOpen = false"
    class="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm lg:hidden"
    aria-hidden="true"
></div>

<!-- Sidebar -->
<aside
    class="fixed inset-y-0 left-0 z-50 flex w-[250px] -translate-x-full flex-col bg-[#0e0e0e] text-neutral-300 transition-[width,transform] duration-200 lg:translate-x-0"
    :class="{
        'translate-x-0': sidebarOpen,
        '-translate-x-full': !sidebarOpen,
        'lg:w-[5.5rem]': sidebarCollapsed
    }"
    aria-label="Main navigation"
>

    <!-- Brand -->
    <div class="flex h-[76px] shrink-0 items-center border-b border-white/10 px-5" :class="{ 'lg:justify-center lg:px-0': sidebarCollapsed }">
        <div class="min-w-0" :class="{ 'lg:hidden': sidebarCollapsed }">
            <p class="truncate text-base font-bold tracking-[0.12em] text-white">
                ZENVORA
            </p>
            <p class="truncate text-[9px] font-medium tracking-wider text-white/60">
                INTELLIGENT HEALTHCARE
            </p>
        </div>
        <span class="hidden text-base font-bold tracking-[0.12em] text-white" :class="{ 'lg:block': sidebarCollapsed }" aria-label="ZENVORA">Z</span>
    </div>

    <!-- Navigation Content -->
    <div class="sidebar-scroll flex-1 overflow-y-auto px-3 py-5">

        <!-- Active Role Switcher -->
        @if (isset($availableRoles) && $availableRoles->count() > 1)
            <div :class="{ 'lg:hidden': sidebarCollapsed }">
                <label for="active-role-switcher" class="sidebar-label">
                    Active Role
                </label>

                <form method="POST" action="{{ route('active-role.update') }}" class="mb-6">
                    @csrf

                    <select
                        id="active-role-switcher"
                        name="role_id"
                        class="w-full rounded-xl border border-white/15 bg-white/10 px-3 py-2.5 text-sm text-white focus:border-white/40 focus:outline-none focus:ring-2 focus:ring-white/10"
                        aria-label="Switch active role"
                        onchange="this.form.submit()"
                    >
                        @foreach ($availableRoles as $role)
                            <option
                                value="{{ $role->id }}"
                                class="bg-[#0e0e0e] text-white"
                                @selected(($activeRole ?? null)?->id === $role->id)
                            >
                                {{ \Illuminate\Support\Str::headline($role->name) }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        @endif

        <!-- Dashboard -->
        <p class="sidebar-label" :class="{ 'lg:hidden': sidebarCollapsed }">
            Workspace
        </p>

        <nav class="space-y-1" aria-label="Workspace">

            @if (($activeRole ?? null) || auth()->user()->can('access-admin-dashboard'))
                <a
                    href="{{ ($activeRole ?? null) ? route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('dashboard') }}"
                    @click="sidebarOpen = false"
                    @class([
                        'sidebar-link',
                        'sidebar-link-active' => request()->routeIs('dashboard', 'role.dashboard')
                    ])
                    :title="sidebarCollapsed ? 'Dashboard' : null"
                >
                    <x-icon name="layout-dashboard" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">
                        Dashboard
                    </span>
                </a>
            @endif

            @if (($activeRole ?? null)?->name === 'Doctor' && Route::has('role.doctor-schedules.index'))
                <a
                    href="{{ route('role.doctor-schedules.index', ['roleSlug' => $roleSlugs[$activeRole->id] ?? request()->route('roleSlug')]) }}"
                    @click="sidebarOpen = false"
                    @class([
                        'sidebar-link',
                        'sidebar-link-active' => request()->routeIs('role.doctor-schedules.*')
                    ])
                    :title="sidebarCollapsed ? 'My Schedule' : null"
                >
                    <x-icon name="calendar-clock" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">My Schedule</span>
                </a>
            @endif

        </nav>

        <!-- Hospital Management -->
        @php
            $roleSlugParam = request()->route('roleSlug')
                ?? (($activeRole ?? null) && isset($roleSlugs)
                    ? ($roleSlugs[$activeRole->id] ?? null)
                    : null);
        @endphp

        @if (
            auth()->user()->can('users.view')            
            || auth()->user()->can('departments.manage')
            || auth()->user()->can('doctors.manage')
            || auth()->user()->can('staff.view')
            || auth()->user()->can('patients.view')
            || auth()->user()->can('appointments.view')
            || auth()->user()->can('consultations.view')
            || auth()->user()->can('prescriptions.view')
            || auth()->user()->can('medical-records.view')
            || auth()->user()->can('reports.view')
            || auth()->user()->can('medicines.view')
            || auth()->user()->can('medicines.manage')
            || auth()->user()->can('medicines.expiry.view')
            || auth()->user()->can('medicines.expiry.manage')
        )
            <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ ($activeRole ?? null)?->name === 'Pharmacist' ? 'Pharmacy' : 'Hospital Management' }}
            </p>

            <nav class="space-y-1" aria-label="Hospital Management">
                <!-- User Management -->
@can('users.view')
    @if (Route::has('role.users.index'))
        <a
            href="{{ route('role.users.index', ['roleSlug' => $roleSlugParam]) }}"
            @click="sidebarOpen = false"
            @class([
                'sidebar-link',
                'sidebar-link-active' => request()->routeIs('role.users.*')
            ])
            :title="sidebarCollapsed ? 'User Management' : null"
        >
            <x-icon name="users" class="h-[18px] w-[18px] shrink-0" />
            <span :class="{ 'lg:hidden': sidebarCollapsed }">
                User Account
            </span>
        </a>
    @endif
@endcan

                <!-- 4. Departments -->
                @can('departments.manage')
                    @if (Route::has('role.departments.index'))
                        <a href="{{ route('role.departments.index', ['roleSlug' => $roleSlugParam]) }}" @click="sidebarOpen = false"
                           @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.departments.*')])
                           :title="sidebarCollapsed ? 'Departments' : null">
                            <x-icon name="building-2" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Departments</span>
                        </a>
                    @endif
                @endcan

                <!-- 5. Doctors -->
                @can('doctors.manage')
                    <a href="{{ route('role.doctors.index', ['roleSlug' => $roleSlugParam]) }}" @click="sidebarOpen = false"
                       @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.doctors.*')])
                       :title="sidebarCollapsed ? 'Doctors' : null">
                        <x-icon name="stethoscope" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Doctors</span>
                    </a>
                @endcan

                <!-- 6. Staff -->
                @can('staff.view')
                    @if (Route::has('role.staff.index'))
                        <a href="{{ route('role.staff.index', ['roleSlug' => $roleSlugParam]) }}" @click="sidebarOpen = false"
                           @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.staff.*')])
                           :title="sidebarCollapsed ? 'Staff' : null">
                            <x-icon name="users-round" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Staff</span>
                        </a>
                    @endif
                @endcan

                <!-- 7. Patients -->
                @can('patients.view')
                    @if (Route::has('role.patients.index'))
                        <a href="{{ route('role.patients.index', ['roleSlug' => $roleSlugParam]) }}" @click="sidebarOpen = false"
                           @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.patients.*')])
                           :title="sidebarCollapsed ? 'Patient Management' : null"
                        >
                            <x-icon name="contact-round" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Patient</span>
                        </a>
                    @endif
                @endcan

                <!-- 8. Patient Queue -->
                @if (in_array(($activeRole ?? null)?->name, ['Receptionist', 'Doctor'], true) && auth()->user()->can('visits.view'))
                    @if (Route::has('role.patient-visits.index'))
                        <a href="{{ route('role.patient-visits.index', ['roleSlug' => $roleSlugParam]) }}"
                           @click="sidebarOpen = false"
                           @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.patient-visits.*')])
                           :title="sidebarCollapsed ? 'Patient Queue' : null">
                            <x-icon name="users" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Patient Queue</span>
                        </a>
                    @endif
                @endif

                <!-- 9. Appointments -->
                @can('appointments.view')
                    <div
                        x-data="{ appointmentsOpen: {{ request()->routeIs('role.appointments.*', 'role.guest-pending-bookings.*') ? 'true' : 'false' }} }"
                        class="space-y-1"
                    >
                        <button
                            type="button"
                            @click="appointmentsOpen = !appointmentsOpen"
                            @class([
                                'sidebar-link w-full',
                                'sidebar-link-active' => request()->routeIs('role.appointments.*', 'role.guest-pending-bookings.*')
                            ])
                            :title="sidebarCollapsed ? 'Appointments' : null"
                            :aria-expanded="appointmentsOpen"
                            aria-controls="appointments-submenu"
                        >
                            <x-icon name="calendar-check" class="h-[18px] w-[18px] shrink-0" />
                            <span class="flex-1 text-left" :class="{ 'lg:hidden': sidebarCollapsed }">Appointments</span>
                            <x-icon
                                name="chevron-down"
                                class="h-4 w-4 shrink-0 transition-transform duration-200"
                                x-bind:class="{ 'rotate-180': appointmentsOpen }"
                            />
                        </button>

                        <div
                            id="appointments-submenu"
                            x-show="appointmentsOpen && !sidebarCollapsed"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-1"
                            class="space-y-1"
                        >
                            @if (Route::has('role.appointments.index'))
                                <a href="{{ route('role.appointments.index', ['roleSlug' => $roleSlugParam]) }}"
                                   @click="sidebarOpen = false"
                                   @class(['sidebar-link pl-11', 'sidebar-link-active' => request()->routeIs('role.appointments.*')])
                                   :title="sidebarCollapsed ? 'Appointments' : null">
                                    <span class="truncate">Appointments</span>
                                </a>
                            @endif

                            @if (Route::has('role.guest-pending-bookings.index'))
                                <a href="{{ route('role.guest-pending-bookings.index', ['roleSlug' => $roleSlugParam]) }}"
                                   @click="sidebarOpen = false"
                                   @class(['sidebar-link pl-11', 'sidebar-link-active' => request()->routeIs('role.guest-pending-bookings.*')])
                                   :title="sidebarCollapsed ? 'Guest Appointments' : null">
                                    <span class="truncate">Guest Appointments</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endcan

                <!-- 9. Medical Records -->
                @can('medical-records.view')
                    <a href="{{ route('role.medical-records.index', ['roleSlug' => $roleSlugParam]) }}"
                       @click="sidebarOpen = false"
                       @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.medical-records.*')])
                       :title="sidebarCollapsed ? 'Medical Records' : null">
                        <x-icon name="file-heart" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Medical Records</span>
                    </a>
                @endcan

                @php
                    $canViewMedicineCatalog = (auth()->user()->can('medicines.view') || auth()->user()->can('medicines.manage'))
                        && Route::has('role.medicines.index');
                    $canViewMedicineBatches = (auth()->user()->can('medicines.expiry.view') || auth()->user()->can('medicines.expiry.manage'))
                        && Route::has('role.medicine-batches.index');
                    $canViewConsultationsMenu = auth()->user()->can('consultations.view') && Route::has('role.consultations.index');
                    $canViewPrescriptionsMenu = auth()->user()->can('prescriptions.view') && Route::has('role.prescriptions.index');
                    $isAdminMedicineMenu = ($activeRole ?? null)?->name === 'Hospital Admin';
                    $showAdminMedicineMenu = $isAdminMedicineMenu && ($canViewMedicineCatalog || $canViewMedicineBatches);
                @endphp

                @if ($showAdminMedicineMenu)
                    <!-- Medicine (Admin) -->
                    <div
                        x-data="{ medicineOpen: {{ request()->routeIs('role.medicines.*', 'role.medicine-batches.*') ? 'true' : 'false' }} }"
                        class="space-y-1"
                    >
                        <button
                            type="button"
                            @click="medicineOpen = !medicineOpen"
                            @class([
                                'sidebar-link w-full',
                                'sidebar-link-active' => request()->routeIs('role.medicines.*', 'role.medicine-batches.*'),
                            ])
                            :title="sidebarCollapsed ? 'Medicine' : null"
                            :aria-expanded="medicineOpen"
                            aria-controls="medicine-submenu"
                        >
                            <x-icon name="pill" class="h-[18px] w-[18px] shrink-0" />
                            <span class="flex-1 text-left" :class="{ 'lg:hidden': sidebarCollapsed }">Medicine</span>
                            <x-icon
                                name="chevron-down"
                                class="h-4 w-4 shrink-0 transition-transform duration-200"
                                x-bind:class="{ 'rotate-180': medicineOpen }"
                            />
                        </button>

                        <div
                            id="medicine-submenu"
                            x-show="medicineOpen && !sidebarCollapsed"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-1"
                            class="space-y-1"
                        >
                            @if ($canViewMedicineCatalog)
                                <a href="{{ route('role.medicines.index', ['roleSlug' => $roleSlugParam]) }}"
                                   @click="sidebarOpen = false"
                                   @class(['sidebar-link pl-11', 'sidebar-link-active' => request()->routeIs('role.medicines.*')])
                                   :title="sidebarCollapsed ? 'Medicine Catalog' : null">
                                    <span class="truncate">Medicine Catalog</span>
                                </a>
                            @endif

                            @if ($canViewMedicineBatches)
                                <a href="{{ route('role.medicine-batches.index', ['roleSlug' => $roleSlugParam]) }}"
                                   @click="sidebarOpen = false"
                                   @class(['sidebar-link pl-11', 'sidebar-link-active' => request()->routeIs('role.medicine-batches.*')])
                                   :title="sidebarCollapsed ? 'Medicine Batches' : null">
                                    <span class="truncate">Medicine Batches</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($isAdminMedicineMenu && $canViewConsultationsMenu)
                    <a href="{{ route('role.consultations.index', ['roleSlug' => $roleSlugParam]) }}"
                       @click="sidebarOpen = false"
                       @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.consultations.*')])
                       :title="sidebarCollapsed ? 'Consultation Records' : null">
                        <x-icon name="stethoscope" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Consultation Records</span>
                    </a>
                @endif

                @if ($isAdminMedicineMenu && $canViewPrescriptionsMenu)
                    <a href="{{ route('role.prescriptions.index', ['roleSlug' => $roleSlugParam]) }}"
                       @click="sidebarOpen = false"
                       @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.prescriptions.*')])
                       :title="sidebarCollapsed ? 'Prescriptions' : null">
                        <x-icon name="file-heart" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Prescriptions</span>
                    </a>
                @endif

                @can('invoices.view')
                    <a href="{{ route('role.invoices.index', ['roleSlug' => $roleSlugParam]) }}"
                       @click="sidebarOpen = false"
                       @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.invoices.*')])
                       :title="sidebarCollapsed ? 'Invoices' : null">
                        <x-icon name="receipt-text" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Invoices</span>
                    </a>
                @endcan

                @can('payments.view')
                    <a href="{{ route('role.payments.index', ['roleSlug' => $roleSlugParam]) }}"
                       @click="sidebarOpen = false"
                       @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.payments.*')])
                       :title="sidebarCollapsed ? 'Payments' : null">
                        <x-icon name="wallet-cards" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Payments</span>
                    </a>
                @endcan

                <!-- 10. Reports -->
                @can('reports.view')
                    <a href="{{ route('role.reports.index', ['roleSlug' => $roleSlugParam]) }}" @click="sidebarOpen = false"
                       @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.reports.*')])
                       :title="sidebarCollapsed ? 'Reports' : null">
                        <x-icon name="chart-no-axes-combined" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Reports</span>
                    </a>
                @endcan

                <!-- Consultation Records -->
                @if (($activeRole ?? null)?->name !== 'Hospital Admin')
                    @can('consultations.view')
                        @if (Route::has('role.consultations.index'))
                            <a href="{{ route('role.consultations.index', ['roleSlug' => $roleSlugParam]) }}"
                               @click="sidebarOpen = false"
                               @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.consultations.index')])
                               :title="sidebarCollapsed ? 'Consultation Records' : null"
                            >
                                <x-icon name="stethoscope" class="h-[18px] w-[18px] shrink-0" />
                                <span :class="{ 'lg:hidden': sidebarCollapsed }">Consultation Records</span>
                            </a>
                        @endif
                    @endcan
                @endif

                <!-- Prescription Records -->
                @if (($activeRole ?? null)?->name === 'Pharmacist')
                    @canany(['prescriptions.view', 'prescriptions.create'])
                        <div
                            x-data="{ prescriptionsOpen: {{ request()->routeIs('role.prescriptions.*') ? 'true' : 'false' }} }"
                            class="space-y-1"
                        >
                            <button
                                type="button"
                                @click="prescriptionsOpen = !prescriptionsOpen"
                                @class([
                                    'sidebar-link w-full',
                                    'sidebar-link-active' => request()->routeIs('role.prescriptions.*'),
                                ])
                                :title="sidebarCollapsed ? 'Prescription' : null"
                                :aria-expanded="prescriptionsOpen"
                                aria-controls="pharmacist-prescription-submenu"
                            >
                                <x-icon name="file-heart" class="h-[18px] w-[18px] shrink-0" />
                                <span class="flex-1 text-left" :class="{ 'lg:hidden': sidebarCollapsed }">Prescription</span>
                                <x-icon name="chevron-down" class="h-4 w-4 shrink-0 transition-transform duration-200" x-bind:class="{ 'rotate-180': prescriptionsOpen }" />
                            </button>

                            <div
                                id="pharmacist-prescription-submenu"
                                x-show="prescriptionsOpen && !sidebarCollapsed"
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 -translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 translate-y-0"
                                x-transition:leave-end="opacity-0 -translate-y-1"
                                class="space-y-1"
                            >
                                @can('prescriptions.view')
                                    <a href="{{ route('role.prescriptions.index', ['roleSlug' => $roleSlugParam]) }}"
                                       @click="sidebarOpen = false"
                                       @class(['sidebar-link pl-11', 'sidebar-link-active' => request()->routeIs('role.prescriptions.index', 'role.prescriptions.show')])
                                       :title="sidebarCollapsed ? 'Prescription List' : null">
                                        <span class="truncate">Prescription List</span>
                                    </a>
                                @endcan

                                @can('prescriptions.create')
                                    @if (Route::has('role.prescriptions.record'))
                                        <a href="{{ route('role.prescriptions.record', ['roleSlug' => $roleSlugParam]) }}"
                                           @click="sidebarOpen = false"
                                           @class(['sidebar-link pl-11', 'sidebar-link-active' => request()->routeIs('role.prescriptions.record*')])
                                           :title="sidebarCollapsed ? 'Prescription Recording' : null">
                                            <span class="truncate">Prescription Recording</span>
                                        </a>
                                    @endif
                                @endcan
                            </div>
                        </div>
                    @endcanany
                @elseif (($activeRole ?? null)?->name !== 'Hospital Admin')
                    @can('prescriptions.view')
                        @if (Route::has('role.prescriptions.index'))
                        <a href="{{ route('role.prescriptions.index', ['roleSlug' => $roleSlugParam]) }}"
                           @click="sidebarOpen = false"
                           @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.prescriptions.*')])
                           :title="sidebarCollapsed ? 'Prescriptions' : null"
                        >
                            <x-icon name="file-heart" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Prescriptions</span>
                        </a>
                        @endif
                    @endcan
                @endif

                @can('dispensings.view')
                    @if (Route::has('role.dispensing-history.index'))
                        <a href="{{ route('role.dispensing-history.index', ['roleSlug' => $roleSlugParam]) }}"
                           @click="sidebarOpen = false"
                           @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.dispensing-history.*')])
                           :title="sidebarCollapsed ? 'Dispensing History' : null">
                            <x-icon name="history" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Dispensing History</span>
                        </a>
                    @endif
                @endcan

                @if (! $isAdminMedicineMenu)
                    <!-- Medicine Catalog -->
                    @if ($canViewMedicineCatalog)
                        <a href="{{ route('role.medicines.index', ['roleSlug' => $roleSlugParam]) }}"
                           @click="sidebarOpen = false"
                           @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.medicines.*')])
                           :title="sidebarCollapsed ? 'Medicine Catalog' : null">
                            <x-icon name="pill" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Medicine Catalog</span>
                        </a>
                    @endif

                    <!-- Medicine Batches -->
                    @if ($canViewMedicineBatches)
                        <a href="{{ route('role.medicine-batches.index', ['roleSlug' => $roleSlugParam]) }}"
                           @click="sidebarOpen = false"
                           @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.medicine-batches.*')])
                           :title="sidebarCollapsed ? 'Medicine Batches' : null">
                            <x-icon name="package" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Medicine Batches</span>
                        </a>
                    @endif
                @endif
            </nav>
        @endif

        <!-- System Administration -->
        @if (
            auth()->user()->can('viewAny', \App\Models\Permission::class)
            || auth()->user()->can('manage master data')
        )
            <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">
                System Administration
            </p>

            <nav class="space-y-1" aria-label="System Administration">

                <!-- Permissions -->
                @can('viewAny', \App\Models\Permission::class)
                    <a
                        href="{{ route('role.permissions.index') }}"
                        @click="sidebarOpen = false"
                        @class([
                            'sidebar-link',
                            'sidebar-link-active' => request()->routeIs('role.permissions.*')
                        ])
                        :title="sidebarCollapsed ? 'Permissions' : null"
                    >
                        <x-icon name="key-round" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">
                            Permissions
                        </span>
                    </a>
                @endcan

                <!-- Master Data Categories -->
                @can('manage master data')
                    <a
                        href="{{ route('master-data-categories.index') }}"
                        @click="sidebarOpen = false"
                        @class([
                            'sidebar-link',
                            'sidebar-link-active' => request()->routeIs('master-data-categories.*')
                        ])
                        :title="sidebarCollapsed ? 'Categories' : null"
                    >
                        <x-icon name="folder-tree" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">
                            Categories
                        </span>
                    </a>

                    <!-- Master Data Items -->
                    <a
                        href="{{ route('master-data-items.index') }}"
                        @click="sidebarOpen = false"
                        @class([
                            'sidebar-link',
                            'sidebar-link-active' => request()->routeIs('master-data-items.*')
                        ])
                        :title="sidebarCollapsed ? 'Items' : null"
                    >
                        <x-icon name="list" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">
                            Items
                        </span>
                    </a>
                @endcan

            </nav>
        @endif

        <!-- Account -->
        <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">
            Account
        </p>

        <nav class="space-y-1" aria-label="Account">

            <a
                href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}"
                @click="sidebarOpen = false"
                @class([
                    'sidebar-link',
                    'sidebar-link-active' => request()->routeIs('profile.*', 'role.profile*')
                ])
                :title="sidebarCollapsed ? 'My profile' : null"
            >
                <x-icon name="user-round" class="h-[18px] w-[18px] shrink-0" />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">
                    My profile
                </span>
            </a>

        </nav>
    </div>

    
</aside>
