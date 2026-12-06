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

        </nav>

        <!-- Hospital Management -->
        @php
            $roleSlugParam = request()->route('roleSlug')
                ?? (($activeRole ?? null) && isset($roleSlugs)
                    ? ($roleSlugs[$activeRole->id] ?? null)
                    : null);
        @endphp

        @if (
            auth()->user()->can('manage users')
            || auth()->user()->can('roles.view')
            || auth()->user()->can('manage roles')
            || auth()->user()->can('departments.manage')
            || auth()->user()->can('doctors.manage')
            || auth()->user()->can('staff.view')
            || auth()->user()->can('patients.view')
            || auth()->user()->can('appointments.view')
            || auth()->user()->can('medical-records.view')
            || auth()->user()->can('website-content.manage')
            || auth()->user()->can('reports.view')
        )
            <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">
                Hospital Management
            </p>

            <nav class="space-y-1" aria-label="Hospital Management">
                <!-- 2. User Management -->
                @can('manage users')
                    @if (Route::has('role.users.index'))
                        <a href="{{ route('role.users.index', ['roleSlug' => $roleSlugParam]) }}" @click="sidebarOpen = false"
                           @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.users.*')])
                           :title="sidebarCollapsed ? 'User Management' : null">
                            <x-icon name="users" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">User Management</span>
                        </a>
                    @endif
                @endcan

                <!-- 3. Role Management -->
                @canany(['roles.view', 'manage roles'])
                    @if (Route::has('role.roles.index'))
                        <a href="{{ route('role.roles.index', ['roleSlug' => $roleSlugParam]) }}" @click="sidebarOpen = false"
                           @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.roles.*')])
                           :title="sidebarCollapsed ? 'Role Management' : null">
                            <x-icon name="shield-check" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Role Management</span>
                        </a>
                    @endif
                @endcanany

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
                    <a href="#" @click.prevent="sidebarOpen = false"
                       class="sidebar-link cursor-not-allowed opacity-60"
                       :title="sidebarCollapsed ? 'Patients' : null">
                        <x-icon name="contact-round" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Patients</span>
                    </a>
                @endcan

                <!-- 8. Appointments -->
                @can('appointments.view')
                    <a href="#" @click.prevent="sidebarOpen = false"
                       class="sidebar-link cursor-not-allowed opacity-60"
                       :title="sidebarCollapsed ? 'Appointments' : null">
                        <x-icon name="calendar-check" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Appointments</span>
                    </a>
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
