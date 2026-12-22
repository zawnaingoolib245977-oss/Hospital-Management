@extends(($roleDashboard ?? false) ? 'layouts.app' : 'layouts.public')

@section('title', 'My profile')

@push('styles')
<style>
    #siteNav .profile-nav-pill {
        box-shadow: 0 10px 30px -15px rgba(0,0,0,.35);
    }
</style>
@endpush

@section('content')
@php
    $profileOnlyRole = ($roleDashboard ?? false)
        && in_array(strtolower((string) ($activeRole ?? null)?->name), [
            'doctor',
            'receptionist',
            'accountant',
            'pharmacist',
            'hospital admin',
            'super-admin',
            'user-administrator',
            'role-administrator',
            'permission-administrator',
        ], true);
    $activeTab = session('status') === 'password-updated'
        ? 'profile'
        : ($profileOnlyRole
        ? 'profile'
        : (in_array(request()->query('tab'), ['overview', 'booking', 'profile', 'medical-records'], true)
        ? request()->query('tab')
        : 'profile'));
@endphp
@if ($roleDashboard ?? false)
<section class="relative isolate overflow-hidden rounded-3xl border border-[#E2ECF3] bg-gradient-to-br from-[#F3F8FD] via-[#F8FBFE] to-[#EFF8F6] p-4 shadow-sm sm:p-6" x-data="{ activeTab: '{{ $activeTab }}' }">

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

    {{-- Main Content --}}
    <div class="relative z-10 space-y-4">
@else
<section class="mx-auto max-w-5xl px-4 pb-10 pt-28 sm:px-6 lg:px-8" x-data="{ activeTab: '{{ $activeTab }}' }">
@endif
    @unless(($activeRole ?? null)?->name === 'Doctor')
    @endunless

    @unless($profileOnlyRole)
    <div class="mb-6 flex flex-wrap gap-2 rounded-full border border-neutral-200 bg-white p-1.5 text-[12px]">
        <button type="button" x-on:click="activeTab = 'profile'" :class="activeTab === 'profile' ? 'bg-[#0e0e0e] text-white' : 'text-neutral-600 hover:text-[#0e0e0e]'" class="rounded-full px-5 py-2.5 transition">Profile</button>
        <button type="button" x-on:click="activeTab = 'overview'" :class="activeTab === 'overview' ? 'bg-[#0e0e0e] text-white' : 'text-neutral-600 hover:text-[#0e0e0e]'" class="rounded-full px-5 py-2.5 transition">Overview</button>
        <button type="button" x-on:click="activeTab = 'booking'" :class="activeTab === 'booking' ? 'bg-[#0e0e0e] text-white' : 'text-neutral-600 hover:text-[#0e0e0e]'" class="rounded-full px-5 py-2.5 transition">Booking Appointment</button>
    </div>
    @endunless

    @unless($profileOnlyRole)
    @include('profile.partials.overview-tab')
    @include('profile.partials.booking-tab')
    @include('profile.partials.medical-records-tab')
    @endunless

    <div x-cloak x-show="activeTab === 'profile'" x-transition.opacity>
    <div class="mb-6 surface-card p-5 sm:p-6">
        <div class="flex flex-wrap items-center gap-4" x-data="{ preview: null, previewUrl: null, uploadingPhoto: false, cancelPhotoSelection() { if (this.previewUrl) URL.revokeObjectURL(this.previewUrl); this.previewUrl = null; this.preview = null; this.$refs.profilePhoto.value = ''; this.$dispatch('close-modal', 'confirm-profile-photo-upload') } }" x-on:keydown.escape.window="if (previewUrl) cancelPhotoSelection()">
            @php
                $profileMedia = $user->profileImage();
                $imageVersion = $profileMedia ? sha1($profileMedia->url) : null;
            @endphp

            @if ($profileMedia)
                <img
                    src="{{ route('profile.image', ['user' => $user]) }}?v={{ $imageVersion }}"
                    alt="{{ $user->name }}"
                    class="h-16 w-16 rounded-full object-cover ring-4 ring-slate-100"
                >
            @else
                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-indigo-50 text-xl font-semibold text-indigo-700">
                    {{ strtoupper(substr($user->name ?: $user->email, 0, 1)) }}
                </span>
            @endif
            <div class="min-w-0 flex-1">
                <h2 class="truncate text-base font-semibold text-slate-900">{{ $isPatientProfile && $patient ? $patient->full_name : $user->name }}</h2>
                <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
                @if ($isPatientProfile)
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <span class="rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Patient Code: {{ $patient?->patient_code ?: 'Not linked' }}</span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                @endif
                <form method="POST" action="{{ ($roleDashboard ?? false) ? route('role.profile.image.update', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('profile.image.update') }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2" x-on:submit="uploadingPhoto = true">
                    @csrf
                    <label class="btn-secondary cursor-pointer px-3">
                        <input x-ref="profilePhoto" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="if ($event.target.files.length) { if (previewUrl) URL.revokeObjectURL(previewUrl); previewUrl = URL.createObjectURL($event.target.files[0]); preview = previewUrl; uploadingPhoto = false; $dispatch('open-modal', 'confirm-profile-photo-upload') }">
                        Change photo
                    </label>
                    @if ($user->profileImage())
                        <button type="button" x-on:click="$dispatch('open-modal', 'confirm-profile-photo-removal')" class="text-sm font-medium text-rose-600 hover:text-rose-700" aria-haspopup="dialog">Remove</button>
                    @endif
                    <x-modal name="confirm-profile-photo-upload" maxWidth="md">
                        <div class="p-6 sm:p-7">
                            <h2 class="text-lg font-semibold text-slate-900">Confirm profile photo</h2>
                            <p class="mt-1 text-sm text-slate-500">Preview your selected photo before saving it.</p>
                            <div class="mt-5 flex justify-center rounded-2xl bg-slate-50 p-4">
                                <img x-bind:src="preview" alt="Preview of selected profile photo" class="h-40 w-40 rounded-full object-cover ring-4 ring-white shadow-sm">
                            </div>
                            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                <button type="button" x-on:click="cancelPhotoSelection()" class="btn-secondary justify-center">Cancel</button>
                                <button type="submit" x-bind:disabled="uploadingPhoto || !preview" class="btn-primary justify-center disabled:cursor-not-allowed disabled:opacity-60" x-text="uploadingPhoto ? 'Uploading…' : 'Confirm and upload'"></button>
                            </div>
                        </div>
                    </x-modal>
                </form>
                <x-modal name="confirm-profile-photo-removal" maxWidth="md">
                    <form method="POST" action="{{ ($roleDashboard ?? false) ? route('role.profile.image.delete', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('profile.image.delete') }}" x-on:submit="uploadingPhoto = true">
                        @csrf
                        @method('DELETE')
                        <div class="p-6 sm:p-7">
                            <h2 class="text-lg font-semibold text-slate-900">Remove profile photo?</h2>
                            <p class="mt-2 text-sm leading-6 text-slate-600">Your current profile photo will be removed after you confirm.</p>
                            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                <button type="button" x-on:click="$dispatch('close-modal', 'confirm-profile-photo-removal')" class="btn-secondary justify-center">Cancel</button>
                                <button type="submit" x-bind:disabled="uploadingPhoto" class="btn-primary justify-center bg-rose-600 hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60" x-text="uploadingPhoto ? 'Removing…' : 'Confirm removal'"></button>
                            </div>
                        </div>
                    </form>
                </x-modal>
                <x-input-error :messages="$errors->get('image')" class="mt-2" />
            </div>
            <span @class([
                'rounded-full px-2.5 py-1 text-xs font-medium',
                'bg-emerald-50 text-emerald-700' => $user->hasVerifiedEmail(),
                'bg-amber-50 text-amber-700' => !$user->hasVerifiedEmail(),
            ])>
                {{ $user->hasVerifiedEmail() ? 'Verified email' : 'Email not verified' }}
            </span>
        </div>
        @if ($user->roles->isNotEmpty())
            <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                @foreach ($user->roles as $role)
                    <span class="rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ \Illuminate\Support\Str::headline($role->name) }}</span>
                @endforeach
            </div>
        @endif
    </div>


    @if ($isPatientProfile)
        @if ($patient)
            @include('profile.partials.patient-profile')
        @else
            <section class="surface-card rounded-2xl border border-dashed border-slate-300 p-8 text-center">
                <x-icon name="contact-round" class="mx-auto h-8 w-8 text-slate-300" />
                <h2 class="mt-3 text-base font-semibold text-slate-900">Patient record not linked</h2>
                <p class="mt-1 text-sm text-slate-500">Contact the hospital to link your patient record to this account.</p>
            </section>
        @endif
    @elseif (in_array(($activeRole ?? null)?->name, ['Doctor', 'Accountant', 'Pharmacist', 'Receptionist'], true))
        <section class="surface-card mb-6 p-5 sm:p-6">
            <h2 class="text-base font-semibold text-slate-900">Personal Information and Address</h2>
            <p class="mt-1 text-sm text-slate-500">This information is read only and managed by Hospital Administration.</p>
            <div class="mt-5 grid gap-6 sm:grid-cols-2">
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Personal Information</h3>
                    <dl class="mt-3 space-y-3">
                        <div>
                            <dt class="text-xs text-slate-500">Name</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-800">{{ $user->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Email</dt>
                            <dd class="mt-1 break-all text-sm font-medium text-slate-800">{{ $user->email }}</dd>
                        </div>
                        @if (($activeRole ?? null)?->name === 'Doctor')
                            <div>
                                <dt class="text-xs text-slate-500">Department</dt>
                                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $user->staff?->department?->name ?: 'Not assigned' }}</dd>
                                <p class="mt-1 text-xs text-slate-500">Managed by Hospital Administration</p>
                            </div>
                        @endif
                    </dl>
                </div>
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Address</h3>
                    @if ($staffAddress)
                        <p class="mt-3 text-sm leading-6 text-slate-700">
                            {{ collect([$staffAddress->address_line_1, $staffAddress->address_line_2, $staffAddress->country?->name])->filter()->implode(', ') }}
                        </p>
                    @else
                        <p class="mt-3 text-sm text-slate-500">No staff address has been added.</p>
                    @endif
                </div>
            </div>
        </section>
    @else
    {{-- Saved addresses --}}
    <section class="surface-card mb-6 p-5 sm:p-6"
             x-data="{ addressFormOpen: {{ (old('_address_form') || request()->filled('edit_address')) ? 'true' : 'false' }} }">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">My addresses</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Your saved delivery and contact addresses.
                </p>
            </div>

            <button type="button"
                    class="btn-primary"
                    @click="addressFormOpen = !addressFormOpen">
                <span x-text="addressFormOpen ? 'Close form' : 'Add address'"></span>
            </button>
        </div>

        <div class="mt-5 space-y-3">
            @forelse ($addresses as $savedAddress)
                <div class="rounded-lg border border-slate-200 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-medium text-slate-900">
                            {{ $savedAddress->building_name ?: 'Saved address' }}
                        </p>

                        <div class="flex items-center gap-2">
                            @if ($savedAddress->is_default)
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                    Default
                                </span>
                            @endif

                            <a href="{{ request()->fullUrlWithQuery([
                                'edit_address' => $savedAddress->getKey()
                            ]) }}#address-form"
                               class="btn-secondary">
                                Edit
                            </a>
                        </div>
                    </div>

                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        {{ collect([
                            $savedAddress->address_line_1,
                            $savedAddress->address_line_2,
                            $savedAddress->unit_number,
                            $savedAddress->ward?->name,
                            $savedAddress->township?->name,
                            $savedAddress->district?->name,
                            $savedAddress->state?->name,
                            $savedAddress->country?->name,
                            $savedAddress->postal_code,
                        ])->filter()->implode(', ') }}
                    </p>

                    @if ($savedAddress->landmark)
                        <p class="mt-1 text-xs text-slate-500">
                            Landmark: {{ $savedAddress->landmark }}
                        </p>
                    @endif
                </div>
            @empty
                <div class="rounded-lg border border-dashed border-slate-300 px-4 py-6 text-center">
                    <p class="text-sm font-medium text-slate-700">
                        No saved addresses yet.
                    </p>
                    <p class="mt-1 text-sm text-slate-500">
                        Click Add address to create your first address.
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Inline address creation / editing form --}}
        <div id="address-form" x-cloak x-show="addressFormOpen" x-transition class="mt-5">
            <div class="mb-4">
                <h3 class="text-sm font-semibold text-slate-900">
                    {{ $address->exists ? 'Edit your address' : 'Create your address' }}
                </h3>
                <p class="mt-1 text-sm text-slate-500">
                    Enter your address and select your Myanmar administrative locations.
                </p>
            </div>

            <form method="POST"
                  action="{{ $address->exists
                      ? route('addresses.update', $address)
                      : route('addresses.store') }}">
                @csrf

                @if ($address->exists)
                    @method('PUT')
                @endif

                <input type="hidden" name="_address_form" value="1">

                @include('addresses._form', [
                    'address' => $address,
                    'countries' => $countries,
                    'locationOptions' => $locationOptions,
                ])

                <div class="mt-4 flex justify-end gap-3">
                    <a href="{{ request()->url() }}" class="btn-secondary">
                        Cancel
                    </a>

                    <button type="submit" class="btn-primary">
                        {{ $address->exists ? 'Update address' : 'Save address' }}
                    </button>
                </div>
            </form>
        </div>

    </section>
    @endif

    <div class="space-y-5 {{ $isPatientProfile ? 'mt-6' : '' }}">
        @if (! $isPatientProfile && ! in_array(($activeRole ?? null)?->name, ['Accountant', 'Doctor', 'Pharmacist', 'Receptionist'], true))
        <section class="surface-card p-5 sm:p-6">
            @include('profile.partials.update-profile-information-form', ['user' => $user])
        </section>
        @endif
        {{-- <section class="surface-card p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-slate-900">Two-factor authentication</p>
                    <p class="mt-1 text-sm leading-6 text-slate-500">
                        {{ $user->two_factor_enabled ? 'Two-factor authentication is active on this account.' : 'Add an authenticator app for an extra sign-in step.' }}
                    </p>
                </div>
                <a href="{{ route(($roleDashboard ?? false) ? 'role.twofactor.setup' : 'twofactor.setup') }}" class="btn-secondary">
                    {{ $user->two_factor_enabled ? 'Manage 2FA' : 'Set up 2FA' }}
                </a>
            </div>
        </section> --}}
        <section id="password-update-section" class="surface-card p-5 sm:p-6">
            @include('profile.partials.update-password-form')
        </section>
        @if (! $isPatientProfile)
            @can('delete', $user)
                <section class="surface-card border-rose-200 p-5 sm:p-6">
                    @include('profile.partials.delete-user-form')
                </section>
            @endcan
        @endif
    </div>
    </div>
@if ($roleDashboard ?? false)
    </div>
@endif
</section>
@endsection
