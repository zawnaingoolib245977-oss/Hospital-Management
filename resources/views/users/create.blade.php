@extends('layouts.app')

@section('title', 'Create New User')
@section('description', 'Create a hospital user account and assign a role.')

@section('content')
<div class="mx-auto max-w-3xl">

    <a href="{{ route('role.users.index') }}"
       class="mb-5 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-800">
        <x-icon name="arrow-left" class="h-4 w-4" />
        Back to users
    </a>

    @if (session('temporary_password'))
        <section class="mb-5 rounded-xl border border-teal-200 bg-teal-50 p-5"
                 x-data="{ copied: false }">
            <div class="flex items-start gap-3">
                <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-teal-700" />

                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-semibold text-teal-900">
                        User account created successfully
                    </h2>

                    <p class="mt-1 text-sm text-teal-800">
                        Copy this temporary password and provide it to the user.
                        It will not be displayed again after leaving this page.
                    </p>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <code id="temporary-password"
                              class="rounded-lg border border-teal-200 bg-white px-3 py-2 font-mono text-sm text-slate-900">
                            {{ session('temporary_password') }}
                        </code>

                        <button type="button"
                                @click="navigator.clipboard.writeText(document.getElementById('temporary-password').innerText); copied = true"
                                class="rounded-lg bg-teal-700 px-3 py-2 text-sm font-medium text-white hover:bg-teal-800"
                                x-text="copied ? 'Password copied' : 'Copy password'">
                            Copy password
                        </button>
                    </div>

                    <p x-show="copied" class="mt-2 text-xs text-teal-800">
                        Password copied to clipboard.
                    </p>

                    <p class="mt-3 text-xs text-teal-800">
                        The user must change this password after their first login.
                    </p>
                </div>
            </div>
        </section>
    @endif

    <form action="{{ route('role.users.store') }}"
          method="POST"
          class="space-y-5"
          x-data="{ submitting: false }"
          @submit="submitting = true">

        @include('users._form')

        <div class="flex justify-end gap-3">
            <a href="{{ route('role.users.index') }}" class="btn-secondary">
                Cancel
            </a>

            <x-loading-button loading="Creating user">
                Create user
            </x-loading-button>
        </div>
    </form>
</div>
@endsection
