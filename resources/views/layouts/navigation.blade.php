<!-- Mobile Sidebar Overlay -->
<div
    x-cloak
    x-show="sidebarOpen"
    x-transition.opacity
    @click="sidebarOpen = false"
    class="fixed inset-0 z-40 bg-[#07345F]/50 backdrop-blur-sm lg:hidden"
    aria-hidden="true"
></div>

<!-- Sidebar -->
<aside
    class="fixed inset-y-0 left-0 z-50 flex w-[250px] -translate-x-full flex-col bg-[#07345F] text-slate-300 transition-[width,transform] duration-200 lg:translate-x-0"
    :class="{
        'translate-x-0': sidebarOpen,
        '-translate-x-full': !sidebarOpen,
        'lg:w-[5.5rem]': sidebarCollapsed
    }"
    aria-label="Main navigation"
>

    <!-- Brand -->
    <div class="flex h-[76px] shrink-0 items-center gap-3 border-b border-white/10 px-5">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#117D73] text-white shadow-lg">
            <x-icon name="heart-pulse" class="h-6 w-6" />
        </span>

        <div class="min-w-0" :class="{ 'lg:hidden': sidebarCollapsed }">
            <p class="truncate text-base font-bold tracking-[0.12em] text-white">
                ZENVORA
            </p>
            <p class="truncate text-[9px] font-medium tracking-wider text-[#A9E0E3]">
                INTELLIGENT HEALTHCARE
            </p>
        </div>
    </div>

    <!-- Navigation Content -->
    <div class="flex-1 overflow-y-auto px-3 py-5">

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
                        class="w-full rounded-lg border border-white/10 bg-white/10 px-3 py-2.5 text-sm text-white focus:border-[#A9E0E3] focus:outline-none focus:ring-2 focus:ring-[#A9E0E3]/20"
                        aria-label="Switch active role"
                        onchange="this.form.submit()"
                    >
                        @foreach ($availableRoles as $role)
                            <option
                                value="{{ $role->id }}"
                                class="bg-[#07345F] text-white"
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

        @if (($activeRole ?? null)?->name === 'Patient')
            <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">
                Patient Services
            </p>

            <nav class="space-y-1" aria-label="Patient Services">
                <a
                    href="{{ route('role.patient-bookings.create', ['roleSlug' => $roleSlugParam]) }}"
                    @click="sidebarOpen = false"
                    @class([
                        'sidebar-link',
                        'sidebar-link-active' => request()->routeIs('role.patient-bookings.*')
                    ])
                    :title="sidebarCollapsed ? 'Book Appointment' : null"
                >
                    <x-icon name="calendar-plus" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">
                        Book Appointment
                    </span>
                </a>
            </nav>
        @endif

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
            || auth()->user()->can('website-content.manage')
            || auth()->user()->can('reports.view')
            || auth()->user()->can('medicines.view')
            || auth()->user()->can('medicines.manage')
            || auth()->user()->can('medicines.expiry.view')
            || auth()->user()->can('medicines.expiry.manage')
        )
            <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">
                Hospital Management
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
                User Management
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
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Patient Management</span>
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
                            <x-icon name="list" class="h-[18px] w-[18px] shrink-0" />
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
                    <a href="#" @click.prevent="sidebarOpen = false"
                       class="sidebar-link cursor-not-allowed opacity-60"
                       :title="sidebarCollapsed ? 'Medical Records' : null">
                        <x-icon name="file-heart" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Medical Records</span>
                    </a>
                @endcan

                <!-- 10. Website Content -->
                @can('website-content.manage')
                    <a href="#" @click.prevent="sidebarOpen = false"
                       class="sidebar-link cursor-not-allowed opacity-60"
                       :title="sidebarCollapsed ? 'Website Content' : null">
                        <x-icon name="panels-top-left" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Website Content</span>
                    </a>
                @endcan

                <!-- 11. Reports -->
                @canany(['reports.view', 'reports.export'])
                    <a href="#" @click.prevent="sidebarOpen = false"
                       class="sidebar-link cursor-not-allowed opacity-60"
                       :title="sidebarCollapsed ? 'Reports' : null">
                        <x-icon name="chart-no-axes-combined" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Reports</span>
                    </a>
                @endcanany

                <!-- Consultation Records -->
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

                <!-- Prescription Records -->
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

                <!-- Medicine Management -->
                @if (
                    auth()->user()->can('medicines.view')
                    || auth()->user()->can('medicines.manage')
                    || auth()->user()->can('medicines.expiry.view')
                    || auth()->user()->can('medicines.expiry.manage')
                )
                    <div
                        x-data="{ medicinesOpen: {{ request()->routeIs('role.medicines.*', 'role.medicine-batches.*') ? 'true' : 'false' }} }"
                        class="space-y-1"
                    >
                        <button
                            type="button"
                            @click="medicinesOpen = !medicinesOpen"
                            @class([
                                'sidebar-link w-full',
                                'sidebar-link-active' => request()->routeIs('role.medicines.*', 'role.medicine-batches.*')
                            ])
                            :title="sidebarCollapsed ? 'Medicine Management' : null"
                            :aria-expanded="medicinesOpen"
                            aria-controls="medicine-management-submenu"
                        >
                            <x-icon name="pill" class="h-[18px] w-[18px] shrink-0" />
                            <span class="flex-1 text-left" :class="{ 'lg:hidden': sidebarCollapsed }">Medicine Management</span>
                            <x-icon
                                name="chevron-down"
                                class="h-4 w-4 shrink-0 transition-transform duration-200"
                                x-bind:class="{ 'rotate-180': medicinesOpen }"
                            />
                        </button>

                        <div
                            id="medicine-management-submenu"
                            x-show="medicinesOpen && !sidebarCollapsed"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-1"
                            class="space-y-1"
                        >
                            @if (
                                (auth()->user()->can('medicines.view') || auth()->user()->can('medicines.manage'))
                                && Route::has('role.medicines.index')
                            )
                                <a href="{{ route('role.medicines.index', ['roleSlug' => $roleSlugParam]) }}"
                                   @click="sidebarOpen = false"
                                   @class(['sidebar-link pl-11', 'sidebar-link-active' => request()->routeIs('role.medicines.*')])
                                   :title="sidebarCollapsed ? 'Medicine Catalog' : null">
                                    <span class="truncate">Medicine Catalog</span>
                                </a>
                            @endif

                            @if (
                                (auth()->user()->can('medicines.expiry.view') || auth()->user()->can('medicines.expiry.manage'))
                                && Route::has('role.medicine-batches.index')
                            )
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

    <!-- Sidebar User -->
    <div class="shrink-0 border-t border-white/10 p-3">
        <div class="flex items-center gap-3 rounded-xl px-2 py-2">

            @if (auth()->user()->profileImage())
                <img
                    src="{{ route('profile.image', ['user' => auth()->user()]) }}"
                    alt=""
                    class="h-9 w-9 shrink-0 rounded-full object-cover ring-2 ring-white/10"
                >
            @else
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#117D73] text-sm font-bold text-white">
                    {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                </span>
            @endif

            <div class="min-w-0 flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                <p class="truncate text-sm font-semibold text-white">
                    {{ auth()->user()->name }}
                </p>

                <p class="truncate text-xs text-blue-100/60">
                    {{ auth()->user()->email }}
                </p>
            </div>
        </div>
    </div>
</aside>
