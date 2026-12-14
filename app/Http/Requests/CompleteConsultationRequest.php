<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CompleteConsultationRequest extends FormRequest
{
    /**
     * Drop diagnosis rows the doctor left completely blank, so an unused
     * form row does not trigger the required diagnosis_name rule.
     */
    protected function prepareForValidation(): void
    {
        $diagnoses = $this->input('diagnoses');

        if (! is_array($diagnoses)) {
            return;
        }

        $diagnoses = array_values(array_filter(
            $diagnoses,
            fn ($diagnosis): bool => ! is_array($diagnosis) || $this->diagnosisRowHasContent($diagnosis)
        ));

        $this->merge(['diagnoses' => $diagnoses]);
    }

    /**
     * A row counts as filled when it has a name, a description, or is
     * flagged as primary. Malformed non-array rows are kept so validation
     * can reject them instead of silently discarding user input.
     */
    private function diagnosisRowHasContent(array $diagnosis): bool
    {
        $name = is_string($diagnosis['diagnosis_name'] ?? null)
            ? trim($diagnosis['diagnosis_name'])
            : '';

        $description = is_string($diagnosis['description'] ?? null)
            ? trim($diagnosis['description'])
            : '';

        $isPrimary = filter_var($diagnosis['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return $name !== '' || $description !== '' || $isPrimary;
    }

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('consultations.update');
    }

    public function rules(): array
    {
        return [
            'chief_complaint' => ['nullable', 'string', 'max:10000'],
            'symptoms' => ['nullable', 'string', 'max:10000'],
            'medical_history' => ['nullable', 'string', 'max:10000'],
            'physical_examination' => ['nullable', 'string', 'max:10000'],

            'temperature' => ['nullable', 'numeric', 'regex:/^\d{1,3}(\.\d{1})?$/', 'between:0,999.9'],
            'pulse_rate' => ['nullable', 'integer', 'between:0,65535'],
            'respiratory_rate' => ['nullable', 'integer', 'between:0,65535'],
            'systolic_bp' => ['nullable', 'integer', 'between:0,65535'],
            'diastolic_bp' => ['nullable', 'integer', 'between:0,65535'],

            'weight' => ['nullable', 'numeric', 'regex:/^\d{1,4}(\.\d{1,2})?$/', 'between:0,9999.99'],
            'height' => ['nullable', 'numeric', 'regex:/^\d{1,3}(\.\d{1,2})?$/', 'between:0,999.99'],
            'oxygen_saturation' => ['nullable', 'numeric', 'regex:/^\d{1,3}(\.\d{1,2})?$/', 'between:0,100'],

            'assessment' => ['nullable', 'string', 'max:10000'],
            'treatment_plan' => ['nullable', 'string', 'max:10000'],
            'doctor_notes' => ['nullable', 'string', 'max:10000'],

            'diagnoses' => ['nullable', 'array'],
            'diagnoses.*' => ['array'],
            'diagnoses.*.diagnosis_name' => ['required', 'string', 'max:255'],
            'diagnoses.*.description' => ['nullable', 'string', 'max:10000'],
            'diagnoses.*.is_primary' => ['nullable', 'boolean'],
        ];
    }

    /**
     * At most one diagnosis may be marked primary; zero is allowed.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $diagnoses = $this->input('diagnoses');

            if (! is_array($diagnoses)) {
                return;
            }

            $primaryCount = 0;

            foreach ($diagnoses as $diagnosis) {
                if (! is_array($diagnosis)) {
                    continue;
                }

                if (filter_var($diagnosis['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    $primaryCount++;
                }
            }

            if ($primaryCount > 1) {
                $validator->errors()->add(
                    'diagnoses',
                    'Only one diagnosis may be marked as primary.'
                );
            }
        });
    }
}
