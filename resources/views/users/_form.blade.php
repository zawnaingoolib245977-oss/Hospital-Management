@csrf

@if (isset($user))
    @method('PUT')
    @unless ($user->isHospitalStaffAccount())
        <input type="hidden" name="roles_present" value="1">
    @endunless

    <section class="surface-card p-5 sm:p-6">
        <h2 class="text-sm font-semibold text-slate-900">Account details</h2>
        <p class="mt-1 text-sm text-slate-500">{{ $user->isHospitalStaffAccount() ? 'Update the staff member’s full name.' : 'Update the user’s account information.' }}</p>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            @if ($user->isHospitalStaffAccount())
                <div class="sm:col-span-2">
                    <label for="full_name" class="field-label">Full name</label>
                    <input id="full_name" name="full_name" type="text"
                        value="{{ old('full_name', $user->name) }}"
                        class="input-control" required maxlength="255" autocomplete="name">
                    <x-input-error :messages="$errors->get('full_name')" />
                </div>

                <div>
                    <label for="email" class="field-label">Email address</label>
                    <input id="email" type="email" value="{{ $user->email }}" class="input-control bg-slate-50" readonly aria-readonly="true">
                </div>
            @else
            <div>
                <label for="first_name" class="field-label">First name</label>
                <input id="first_name" name="first_name" type="text"
                    value="{{ old('first_name', $user->first_name) }}"
                    class="input-control" required>
                <x-input-error :messages="$errors->get('first_name')" />
            </div>

            <div>
                <label for="middle_name" class="field-label">Middle name <span class="font-normal text-slate-400">Optional</span></label>
                <input id="middle_name" name="middle_name" type="text"
                    value="{{ old('middle_name', $user->middle_name) }}"
                    class="input-control">
                <x-input-error :messages="$errors->get('middle_name')" />
            </div>

            <div>
                <label for="last_name" class="field-label">Last name</label>
                <input id="last_name" name="last_name" type="text"
                    value="{{ old('last_name', $user->last_name) }}"
                    class="input-control" required>
                <x-input-error :messages="$errors->get('last_name')" />
            </div>

            <div>
                <label for="email" class="field-label">Email address</label>
                <input id="email" name="email" type="email"
                    value="{{ old('email', $user->email) }}"
                    class="input-control" required>
                <x-input-error :messages="$errors->get('email')" />
            </div>
            @endif
        </div>
    </section>

    @if ($user->isHospitalStaffAccount())
        <section class="surface-card space-y-5 p-5 sm:p-6">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Assigned role</h2>
                <p class="mt-2 inline-flex rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                    {{ $user->roles->pluck('name')->map(fn ($roleName) => \Illuminate\Support\Str::headline($roleName))->join(', ') ?: 'No role assigned' }}
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Linked staff</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        {{ $user->staff?->full_name ?: 'No linked Staff record' }}
                        @if ($user->staff?->employee_code)
                            <span class="text-slate-400">({{ $user->staff->employee_code }})</span>
                        @endif
                    </p>
                </div>
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Account status</h2>
                    <p class="mt-2 text-sm {{ $user->is_active ? 'text-emerald-700' : 'text-rose-700' }}">
                        {{ $user->is_active ? 'Active' : 'Inactive' }}
                    </p>
                </div>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-slate-900">Account setup</h2>
                <p class="mt-2 text-sm text-slate-600">
                    {{ $user->must_change_password ? 'Temporary password change required' : 'Initial password change complete' }}
                </p>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-slate-900">Effective permissions</h2>
                <div class="mt-2 flex flex-wrap gap-2">
                    @forelse ($user->getAllPermissions()->sortBy('name') as $permission)
                        <span class="rounded-md bg-slate-100 px-2.5 py-1 text-xs text-slate-600">{{ $permission->name }}</span>
                    @empty
                        <span class="text-sm text-slate-500">No permissions assigned.</span>
                    @endforelse
                </div>
            </div>
        </section>
    @elseif (! $user->isPatientAccount())
        <section class="surface-card p-5 sm:p-6">
            <h2 class="text-sm font-semibold text-slate-900">Role assignment</h2>
            <p class="mt-1 text-sm text-slate-500">Select the roles assigned to this user.</p>

            @if ($roles->isNotEmpty())
                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach ($roles as $role)
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-3 transition hover:border-indigo-200 hover:bg-indigo-50/30">
                            <input type="checkbox" name="roles[]" value="{{ $role->id }}"
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                @checked(in_array($role->id, old('roles', $user->roles->modelKeys())))>

                            <span>
                                <span class="block text-sm font-medium text-slate-700">
                                    {{ \Illuminate\Support\Str::headline($role->name) }}
                            </span>
                            <span class="mt-0.5 block text-xs text-slate-500">
                                {{ $role->permissions_count }} permissions
                            </span>
                        </span>
                        </label>
                    @endforeach
                </div>
            @else
                <p class="mt-4 text-sm text-slate-500">No assignable roles available.</p>
            @endif

            <x-input-error :messages="$errors->get('roles')" />
        </section>
    @endif

@else

    <section class="surface-card p-5 sm:p-6">
        <h2 class="text-sm font-semibold text-slate-900">Account details</h2>
        <p class="mt-1 text-sm text-slate-500">
            Create a hospital user account with a full name and sign-in email.
        </p>

        <div class="mt-5 space-y-4">
            <div>
                <label for="full_name" class="field-label">Full name</label>
                <input id="full_name" name="full_name" type="text"
                    value="{{ old('full_name') }}"
                    class="input-control" required maxlength="255"
                    autocomplete="name" placeholder="Enter full name">
                <x-input-error :messages="$errors->get('full_name')" />
            </div>

            <div>
                <label for="email" class="field-label">Email address</label>
                <input id="email" name="email" type="email"
                    value="{{ old('email') }}"
                    class="input-control" required autocomplete="email"
                    placeholder="Enter email address">
                <x-input-error :messages="$errors->get('email')" />
            </div>
        </div>
    </section>

    <section class="surface-card p-5 sm:p-6"
             x-data="{
                 selectedRoleId: '{{ old('role_id') }}',
                 staffId: '{{ old('staff_id') }}',
                 staffRoleIds: @js($staffRoleIds ?? []),
                 staffByRole: @js($unlinkedStaffByRole ?? [])
             }">
        <h2 class="text-sm font-semibold text-slate-900">Role assignment</h2>
        <p class="mt-1 text-sm text-slate-500">
            Select one predefined hospital role for this account.
        </p>

        <div class="mt-5">
            <label for="role_id" class="field-label">Hospital role</label>
            <select id="role_id" name="role_id" class="input-control" required
                    x-model="selectedRoleId"
                    @change="staffId = ''">
                <option value="">Select a role</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}"
                        @selected((string) old('role_id') === (string) $role->id)>
                        {{ \Illuminate\Support\Str::headline($role->name) }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('role_id')" />
        </div>

        <div class="mt-4 rounded-lg border border-teal-100 bg-teal-50 p-4">
            <div class="flex items-start gap-3">
                <x-icon name="shield-check" class="mt-0.5 h-5 w-5 shrink-0 text-teal-700" />
                <div>
                    <p class="text-sm font-semibold text-teal-900">Temporary password</p>
                    <p class="mt-1 text-sm text-teal-800">
                        A temporary password will be generated automatically.
                        The user must change it after their first login.
                    </p>
                </div>
            </div>
        </div>

        <div class="mt-4"
             x-show="staffRoleIds.includes(String(selectedRoleId))">
            <label for="staff_id" class="field-label">Unlinked Staff <span class="text-rose-600">*</span></label>
            <select id="staff_id" name="staff_id" class="input-control"
                    x-model="staffId"
                    x-bind:required="staffRoleIds.includes(String(selectedRoleId))">
                <option value="">Select matching staff</option>
                <template x-for="staff in (staffByRole[String(selectedRoleId)] || [])" :key="staff.id">
                    <option :value="staff.id"
                            x-text="(staff.full_name || staff.employee_code) + ' — ' + staff.employee_code"></option>
                </template>
            </select>

            <p class="mt-2 text-sm text-slate-500"
               x-show="!(staffByRole[String(selectedRoleId)] || []).length">
                No unlinked Staff is available for this role.
            </p>

            <x-input-error :messages="$errors->get('staff_id')" />
        </div>
    </section>

@endif
