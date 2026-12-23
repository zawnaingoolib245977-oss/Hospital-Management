@extends('layouts.app')

@section('title', 'Prescription')
@section('description', 'Review a patient prescription and its medicines.')

@section('content')
@php
    $consultation = $prescription->consultation;
    $visit = $consultation?->patientVisit;
    $patient = $prescription->patient ?: $visit?->patient;
    $doctor = $prescription->doctorProfile;
    $recordedBy = $prescription->creator;
    $originalImage = $prescription->media()->first();
    $statusKey = $prescription->statusOption?->key;
    $statusLabel = $prescription->statusOption?->label ?: ucfirst(str_replace('-', ' ', (string) $statusKey));
    $canDispense = auth()->user()?->hasRole('Pharmacist')
        && auth()->user()?->can('prescriptions.dispense')
        && $statusKey === 'pending'
        && $prescription->items->isNotEmpty()
        && ! $prescription->dispensing()->exists()
        && ($hasPaidInvoice ?? false);
    $statusClasses = match ($statusKey) {
        'active' => 'bg-emerald-50 text-emerald-700',
        'inactive', 'archived' => 'bg-slate-100 text-slate-700',
        'pending' => 'bg-amber-50 text-amber-700',
        'rejected' => 'bg-rose-50 text-rose-700',
        default => 'bg-sky-50 text-sky-700',
    };
    $formatQuantity = static function ($value): string {
        return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
    };
@endphp

<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Prescription</p>
                <h1 class="mt-1 font-mono text-lg font-bold text-slate-900">{{ $prescription->prescription_code }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $patient?->full_name ?: 'Unknown Patient' }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('role.prescriptions.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary inline-flex items-center gap-2">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    Back to prescriptions
                </a>
            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">
                {{ $statusLabel ?: '—' }}
            </span>
            </div>
        </div>
    </div>

    @if ($canDispense)
        <form method="POST" action="{{ route('role.dispensings.store', ['roleSlug' => request()->route('roleSlug'), 'prescription' => $prescription->id]) }}" class="surface-card flex flex-wrap items-end justify-between gap-4 p-5">
            @csrf
            <div class="min-w-56 flex-1">
                <label for="dispensing-notes" class="text-sm font-semibold text-slate-800">Dispensing notes <span class="font-normal text-slate-500">(optional)</span></label>
                <textarea id="dispensing-notes" name="notes" rows="2" maxlength="5000" class="input-control mt-2" placeholder="Add any notes for this dispensing">{{ old('notes') }}</textarea>
            </div>
            <button type="submit" class="btn-primary inline-flex items-center justify-center">Dispense Prescription</button>
        </form>
    @elseif (auth()->user()?->hasRole('Pharmacist')
        && auth()->user()?->can('prescriptions.dispense')
        && $statusKey === 'pending'
        && $prescription->items->isNotEmpty()
        && ! $prescription->dispensing()->exists()
        && ! ($hasPaidInvoice ?? false))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800" role="status">
            Dispensing is locked until a paid cash invoice for this patient and visit is recorded.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="surface-card p-6 lg:col-span-1">
            <h2 class="text-base font-bold text-slate-900">Patient & Doctor</h2>
            <dl class="mt-5 space-y-4">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Patient</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ $patient?->full_name ?: 'Unknown Patient' }}</dd>
                    <dd class="mt-1 text-sm text-slate-500">{{ $patient?->patient_code ?: 'No patient code' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Doctor</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ $doctor?->staff?->name ?: 'Unknown Doctor' }}</dd>
                    <dd class="mt-1 text-sm text-slate-500">{{ $doctor?->license_number ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Consultation</dt>
                    <dd class="mt-1 font-mono text-sm font-semibold text-slate-800">{{ $consultation?->consultation_code ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Prescribed At</dt>
                    <dd class="mt-1 text-sm text-slate-600">{{ $prescription->prescribed_at ? $prescription->prescribed_at->format('M d, Y g:i A') : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Created By</dt>
                    <dd class="mt-1 text-sm text-slate-600">{{ $prescription->creator?->name ?: '—' }}</dd>
                </div>
                @if ($recordedBy?->hasRole('Pharmacist'))
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Handwritten Prescription Recorded By</dt>
                        <dd class="mt-1 text-sm text-slate-600">{{ $recordedBy->name }}</dd>
                    </div>
                @endif
            </dl>

            @if ($consultation)
                <a href="{{ route('role.consultations.show', ['roleSlug' => request()->route('roleSlug'), 'consultation' => $consultation->id]) }}" class="btn-secondary mt-6 inline-flex w-full items-center justify-center gap-2">
                    <x-icon name="stethoscope" class="h-4 w-4" /> View Consultation
                </a>
            @endif
        </section>

        <section class="surface-card overflow-hidden lg:col-span-2">
            <div class="border-b border-slate-100 px-6 py-5">
                <h2 class="text-base font-bold text-slate-900">Prescribed Medicines</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $prescription->items->count() }} {{ \Illuminate\Support\Str::plural('medicine', $prescription->items->count()) }} on this prescription.</p>
            </div>

            @if ($prescription->items->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-4">Medicine</th>
                                <th class="px-5 py-4">Dosage</th>
                                <th class="px-5 py-4">Frequency</th>
                                <th class="px-5 py-4">Duration</th>
                                <th class="px-5 py-4">Quantity</th>
                                <th class="px-5 py-4">Instructions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($prescription->items as $item)
                                @php($medicine = $item->medicine)
                                <tr class="align-top hover:bg-slate-50/70">
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-slate-800">{{ $medicine?->medicine_name ?: 'Unknown Medicine' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ collect([$medicine?->strength, $medicine?->dosage_form, $medicine?->medicine_code])->filter()->implode(' · ') ?: '—' }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-700">{{ $item->dosage }}</td>
                                    <td class="px-5 py-4 text-sm text-slate-700">{{ $item->frequency }}</td>
                                    <td class="px-5 py-4 text-sm text-slate-700">{{ $item->duration_days ? $item->duration_days.' days' : '—' }}</td>
                                    <td class="px-5 py-4 text-sm font-semibold text-slate-800">{{ $formatQuantity($item->quantity) }} {{ $medicine?->unit_of_measure }}</td>
                                    <td class="px-5 py-4 text-sm text-slate-600">{{ $item->instructions ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-16 text-center">
                    <h3 class="font-semibold text-slate-900">No medicines on this prescription</h3>
                    <p class="mt-1 text-sm text-slate-500">This prescription does not contain any items.</p>
                </div>
            @endif
        </section>
    </div>

    @if ($prescription->notes)
        <section class="surface-card p-6">
            <h2 class="text-base font-bold text-slate-900">Prescription Notes</h2>
            <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $prescription->notes }}</p>
        </section>
    @endif

    @if ($originalImage)
        <section class="surface-card p-6">
            <h2 class="text-base font-bold text-slate-900">Original Handwritten Prescription</h2>
            <a href="{{ route('role.prescriptions.original-image', ['roleSlug' => request()->route('roleSlug'), 'prescription' => $prescription->id]) }}" target="_blank" rel="noopener" class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-[#117D73] hover:underline">
                View original image: {{ $originalImage->original_filename ?: 'prescription image' }}
            </a>
        </section>
    @endif
</div>
@endsection
