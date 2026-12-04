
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
            <p class="truncate text-base font-bold tracking-[0.12em] text-white">ZENVORA</p>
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
                <label for="active-role-switcher" class="sidebar-label">Active Role</label>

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

        <!-- Workspace -->
        <p class="sidebar-label" :class="{ 'lg:hidden': sidebarCollapsed }">Workspace</p>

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
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard</span>
                </a>
            @endif

            @can('viewAny', \App\Models\User::class)
                <a
                    href="{{ route('role.users.index') }}"
                    @click="sidebarOpen = false"
                    @class([
                        'sidebar-link',
                        'sidebar-link-active' => request()->routeIs('role.users.*')
                    ])
                    :title="sidebarCollapsed ? 'Users' : null"
                >
                    <x-icon name="users" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Users</span>
                </a>
            @endcan

            @can('viewAny', \App\Models\Role::class)
                <a
                    href="{{ route('role.roles.index') }}"
                    @click="sidebarOpen = false"
                    @class([
                        'sidebar-link',
                        'sidebar-link-active' => request()->routeIs('role.roles.*')
                    ])
                    :title="sidebarCollapsed ? 'Roles' : null"
                >
                    <x-icon name="shield-check" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Roles</span>
                </a>
            @endcan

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
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Permissions</span>
                </a>
            @endcan
        </nav>

        <!-- Master Data -->
        @can('manage master data')
            <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">
                Master Data
            </p>

            <nav class="space-y-1" aria-label="Master Data">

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
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Categories</span>
                </a>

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
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Items</span>
                </a>
            </nav>
        @endcan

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
                <span :class="{ 'lg:hidden': sidebarCollapsed }">My profile</span>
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
