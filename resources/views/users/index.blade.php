@extends('layouts.app')

@section('title', 'Users')
@section('description', 'Manage workspace accounts and their access.')

@section('content')
<section aria-labelledby="users-heading">
    <div class="relative isolate overflow-hidden rounded-3xl border border-[#E2ECF3] bg-gradient-to-br from-[#F3F8FD] via-[#F8FBFE] to-[#EFF8F6] p-4 shadow-sm sm:p-6">

        {{-- Organic Curves Background Decoration --}}
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 overflow-hidden">
            {{-- Upper-right curves --}}
            <svg class="absolute -right-20 -top-24 h-[420px] w-[520px] opacity-80"
                 viewBox="0 0 520 420"
                 fill="none"
                 preserveAspectRatio="xMidYMid slice">
                <path d="M520 0H250C290 65 250 115 315 165C380 215 455 190 465 270C475 330 445 370 480 420H520V0Z" fill="#DCEBFA"/>
                <path d="M520 0H350C385 70 340 125 390 165C440 205 490 210 495 275C500 335 480 380 505 420H520V0Z" fill="#DDF0EB" opacity="0.85"/>
                <path d="M520 0H440C465 75 420 120 455 175C490 230 510 260 510 320V420H520V0Z" fill="#EAF3FA"/>
            </svg>

            {{-- Lower-left curves --}}
            <svg class="absolute -bottom-28 -left-24 h-[350px] w-[470px] opacity-75"
                 viewBox="0 0 470 350"
                 fill="none"
                 preserveAspectRatio="xMidYMid slice">
                <path d="M0 350V190C65 130 130 145 185 195C240 245 290 260 345 225C400 190 435 220 470 255V350H0Z" fill="#E0EDF9"/>
                <path d="M0 350V265C75 205 140 220 195 265C250 310 310 315 365 280C410 250 445 270 470 295V350H0Z" fill="#DDF0EB" opacity="0.85"/>
            </svg>
        </div>

        <div class="relative z-10 space-y-4">
            @if(auth()->user()->can('recoverStaffAccount', \App\Models\User::class) || auth()->user()->can('create', \App\Models\User::class))
                <div class="flex flex-wrap items-center justify-end gap-3">
                    @can('recoverStaffAccount', \App\Models\User::class)
                        <a href="{{ route('role.users.recover-account') }}" class="btn-secondary">Recover existing account</a>
                    @endcan
                    @can('create', \App\Models\User::class)
                        <a href="{{ route('role.users.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add user</a>
                    @endcan
                </div>
            @endif

            <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
                <div class="surface-card relative overflow-hidden p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Total Accounts</p>
                            <p class="mt-1.5 text-2xl font-bold tracking-tight text-[#07345F]">{{ number_format($stats['total'] ?? 0) }}</p>
                        </div>
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#07345F]/10 text-[#07345F]">
                            <x-icon name="users" class="h-[18px] w-[18px]" />
                        </div>
                    </div>
                    <span class="absolute inset-x-0 bottom-0 h-0.5 bg-[#07345F]"></span>
                </div>

                <div class="surface-card relative overflow-hidden p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Active</p>
                            <p class="mt-1.5 text-2xl font-bold tracking-tight text-emerald-700">{{ number_format($stats['active'] ?? 0) }}</p>
                        </div>
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                            <x-icon name="check-circle" class="h-[18px] w-[18px]" />
                        </div>
                    </div>
                    <span class="absolute inset-x-0 bottom-0 h-0.5 bg-emerald-500"></span>
                </div>

                <div class="surface-card relative overflow-hidden p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Inactive</p>
                            <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-700">{{ number_format($stats['inactive'] ?? 0) }}</p>
                        </div>
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                            <x-icon name="pause-circle" class="h-[18px] w-[18px]" />
                        </div>
                    </div>
                    <span class="absolute inset-x-0 bottom-0 h-0.5 bg-slate-300"></span>
                </div>

                <div class="surface-card relative overflow-hidden p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Staff Accounts</p>
                            <p class="mt-1.5 text-2xl font-bold tracking-tight text-violet-700">{{ number_format($stats['staff'] ?? 0) }}</p>
                        </div>
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-50 text-violet-600">
                            <x-icon name="stethoscope" class="h-[18px] w-[18px]" />
                        </div>
                    </div>
                    <span class="absolute inset-x-0 bottom-0 h-0.5 bg-violet-500"></span>
                </div>
            </div>

            <form method="GET" action="{{ route('role.users.index') }}" data-live-search data-results="#users-results" data-default-sort="created_at" data-default-direction="desc" class="surface-card grid min-w-0 grid-cols-1 gap-3 p-4 lg:grid-cols-[minmax(0,1.8fr)_minmax(0,1fr)_minmax(0,1fr)_auto_auto] lg:items-center">
                <div class="relative min-w-0">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input-control h-10 w-full min-w-0 pl-9" placeholder="Search name, email or role" aria-label="Search users" data-live-input>
                </div>
                <select name="role" class="input-control h-10 w-full min-w-0 px-3 py-1.5 text-sm" aria-label="Filter by role" data-live-filter>
                    <option value="">All roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected((string) ($filters['role'] ?? '') === (string) $role->id)>{{ \Illuminate\Support\Str::headline($role->name) }}</option>
                    @endforeach
                </select>
                <select name="status" class="input-control h-10 w-full min-w-0 px-3 py-1.5 text-sm" aria-label="Filter by account status" data-live-filter>
                    <option value="">All Accounts</option>
                    <option value="1" @selected((string) ($filters['status'] ?? '') === '1')>Active</option>
                    <option value="0" @selected((string) ($filters['status'] ?? '') === '0')>Inactive</option>
                </select>
                <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'created_at' }}">
                <input type="hidden" name="direction" value="{{ $filters['direction'] ?? 'desc' }}">
                <button type="submit" class="btn-primary h-10 w-full whitespace-nowrap px-4 py-1.5 text-sm lg:w-auto">Search</button>
                <button type="button" class="btn-secondary h-10 w-full whitespace-nowrap px-4 py-1.5 text-sm lg:w-auto" data-live-clear>Clear</button>
            </form>

            <p class="mb-2 min-h-5 text-sm text-slate-500" role="status" aria-live="polite" data-live-status></p>
            <div id="users-results" data-live-results aria-busy="false">
                @include('users.partials.results')
            </div>
        </div>
    </div>
</section>
@endsection
