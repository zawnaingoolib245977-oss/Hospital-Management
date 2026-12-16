@extends('layouts.app')

@section('title', 'Recover Existing Staff Account')
@section('description', 'Update a linked staff login email and issue a new temporary password.')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <a href="{{ route('role.users.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-800">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to users
    </a>

    @if (session('temporary_password'))
        <section class="surface-card border-teal-200 bg-teal-50 p-5">
            <h2 class="font-semibold text-teal-900">Account recovered</h2>
            <p class="mt-1 text-sm text-teal-800">The temporary password was also sent to the updated email address.</p>
            <code class="mt-3 inline-block rounded-lg bg-white px-3 py-2 font-mono text-sm">{{ session('temporary_password') }}</code>
            <p class="mt-2 text-xs text-teal-800">The staff member must change this password after login.</p>
        </section>
    @endif

    <section class="surface-card p-5 sm:p-6" x-data="{
        staffId: '{{ old('staff_id') }}',
        accounts: @js($staffAccounts->map(fn ($staff) => [
            'id' => (string) $staff->id,
            'name' => $staff->full_name ?: $staff->employee_code,
            'employeeCode' => $staff->employee_code,
            'role' => $staff->role?->name ?: 'Doctor',
            'email' => $staff->user->email,
        ])->values()),
        get selectedAccount() { return this.accounts.find(account => account.id === String(this.staffId)); }
    }">
        <h1 class="text-lg font-semibold text-slate-900">Recover Existing Account</h1>
        <p class="mt-1 text-sm text-slate-500">Select a staff record that already has a linked login account. Recovery keeps its current account and history.</p>

        <form method="POST" action="{{ route('role.users.recover-account.store') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="staff_id" class="field-label">Linked staff account</label>
                <select id="staff_id" name="staff_id" class="input-control" x-model="staffId" required>
                    <option value="">Select a staff account</option>
                    <template x-for="account in accounts" :key="account.id">
                        <option :value="account.id" x-text="`${account.name} — ${account.employeeCode} (${account.role})`"></option>
                    </template>
                </select>
                <x-input-error :messages="$errors->get('staff_id')" />
            </div>

            <div x-show="selectedAccount" x-cloak class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm">
                <span class="font-medium text-slate-700">Current email:</span>
                <span class="text-slate-600" x-text="selectedAccount?.email"></span>
            </div>

            <div>
                <label for="email" class="field-label">New login email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="input-control" required maxlength="255" autocomplete="email" placeholder="Enter the correct email address">
                <x-input-error :messages="$errors->get('email')" />
            </div>

            <div class="rounded-lg border border-teal-100 bg-teal-50 p-4 text-sm text-teal-800">
                A new temporary password will be generated and emailed. The account's active or inactive status will not change.
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('role.users.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Recover account</button>
            </div>
        </form>
    </section>
</div>
@endsection
