<?php

namespace App\Services\Consultation;

use App\Contracts\ConsultationInterface;
use App\Contracts\PatientVisitInterface;
use App\Models\Consultation;
use App\Models\PatientVisit;
use App\Models\User;
use App\Services\VisitStatusResolver;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class VitalSignsWorkflowService
{
    private const VITAL_FIELDS = [
        'temperature',
        'pulse_rate',
        'respiratory_rate',
        'systolic_bp',
        'diastolic_bp',
        'weight',
        'height',
        'oxygen_saturation',
    ];

    public function __construct(
        private ConsultationInterface $consultations,
        private PatientVisitInterface $patientVisits,
        private VisitStatusResolver $visitStatusResolver,
    ) {}

    public function record(PatientVisit $patientVisit, array $data, User $actor): Consultation
    {
        return $this->patientVisits->transaction(function () use ($patientVisit, $data, $actor): Consultation {
            $visit = $this->patientVisits->lockVisitForConsultation((int) $patientVisit->getKey());

            if ($visit === null) {
                throw ValidationException::withMessages(['patient_visit' => 'This visit could not be found.']);
            }

            $status = $visit->statusOption?->key;
            if (! in_array($status, [VisitStatusResolver::WAITING_KEY, VisitStatusResolver::IN_CONSULTATION_KEY], true)) {
                throw ValidationException::withMessages(['patient_visit' => 'Vital signs can only be changed before or during consultation.']);
            }

            $consultation = $this->consultations->findByPatientVisitId((int) $visit->getKey());
            if ($consultation !== null && (int) $consultation->doctor_profile_id !== (int) $visit->doctor_profile_id) {
                throw ValidationException::withMessages(['patient_visit' => 'The consultation doctor does not match this visit.']);
            }

            $attributes = array_intersect_key($data, array_flip(self::VITAL_FIELDS));
            $values = array_merge(
                array_fill_keys(self::VITAL_FIELDS, null),
                $consultation?->only(self::VITAL_FIELDS) ?? [],
                $attributes,
            );

            $weight = (float) ($values['weight'] ?? 0);
            $heightCm = (float) ($values['height'] ?? 0);
            $attributes['bmi'] = $weight > 0 && $heightCm > 0
                ? round($weight / (($heightCm / 100) ** 2), 2)
                : null;
            $attributes['vitals_recorded_by'] = $actor->getKey();
            $attributes['vitals_recorded_at'] = now();

            if ($consultation === null) {
                $consultation = $this->consultations->create(array_merge($attributes, [
                    'consultation_code' => $this->generateConsultationCode(),
                    'patient_visit_id' => $visit->getKey(),
                    'doctor_profile_id' => $visit->doctor_profile_id,
                    'consulted_at' => null,
                    'created_by' => $actor->getKey(),
                ]));
            } else {
                $this->consultations->update($consultation->getKey(), $attributes);
            }

            return $this->consultations->findConsultationDetails((int) $consultation->getKey()) ?? $consultation->refresh();
        });
    }

    private function generateConsultationCode(): string
    {
        do {
            $code = 'CON-'.Str::upper(Str::random(10));
        } while ($this->consultations->consultationCodeExists($code));

        return $code;
    }
}
