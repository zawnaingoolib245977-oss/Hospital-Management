@extends('layouts.app')

@section('title', $medicalRecord ? 'Update Medical Record' : 'Create Medical Record')
@section('description', 'Maintain longitudinal medical information for this patient.')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <x-crud.page-heading
        :title="$medicalRecord ? 'Update Medical Record' : 'Create Medical Record'"
        :description="'Longitudinal health information for ' . $patient->full_name"
        :back-url="route('role.medical-records.show', ['roleSlug' => $roleSlug, 'patient' => $patient->id])"
        back-label="Back to Medical Record"
    />

    <x-crud.panel>
        <form method="POST" action="{{ route('role.medical-records.store', ['roleSlug' => $roleSlug, 'patient' => $patient->id]) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <label class="field-label" for="blood_group_option_id">Blood Group
                    <select id="blood_group_option_id" name="blood_group_option_id" class="input-control mt-2">
                        <option value="">Not recorded</option>
                        @foreach ($bloodGroups as $bloodGroup)
                            <option value="{{ $bloodGroup->id }}" @selected(old('blood_group_option_id', $medicalRecord?->blood_group_option_id) == $bloodGroup->id)>{{ $bloodGroup->label ?: $bloodGroup->value }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('blood_group_option_id')" />
                </label>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 text-sm text-slate-600">
                    <span class="font-semibold text-slate-800">Patient</span><br>{{ $patient->full_name }} · {{ $patient->patient_code }}
                </div>
            </div>

            @foreach ([
                'allergies' => 'Allergies',
                'chronic_conditions' => 'Chronic Conditions',
                'past_medical_history' => 'Past Medical History',
                'family_medical_history' => 'Family Medical History',
                'notes' => 'Additional Notes',
            ] as $field => $label)
                <label class="block" for="{{ $field }}">
                    <span class="field-label">{{ $label }}</span>
                    <textarea id="{{ $field }}" name="{{ $field }}" rows="3" maxlength="20000" class="input-control mt-2">{{ old($field, $medicalRecord?->{$field}) }}</textarea>
                    <x-input-error :messages="$errors->get($field)" />
                </label>
            @endforeach

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('role.medical-records.show', ['roleSlug' => $roleSlug, 'patient' => $patient->id]) }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Save Medical Record</button>
            </div>
        </form>
    </x-crud.panel>
</div>
@endsection
