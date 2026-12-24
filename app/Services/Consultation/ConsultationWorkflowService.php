<?php

namespace App\Services\Consultation;

use App\Contracts\ConsultationDiagnosisInterface;
use App\Contracts\ConsultationInterface;
use App\Contracts\DoctorProfileInterface;
use App\Contracts\PatientVisitInterface;
use App\Models\Consultation;
use App\Models\User;
use App\Services\VisitStatusResolver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Start and complete workflow for consultations.
 *
 * The patient visit row is locked for the whole transaction so concurrent
 * starts or completions for the same visit serialize. Consultation codes are
 * checked through the repository, while the unique column remains the final
 * safety net. Authorization (whether the actor may consult at all) belongs to
 * the caller; this service verifies that the doctor owns the visit.
 */
class ConsultationWorkflowService
{
    private const CONSULTATION_CODE_PREFIX = 'CON-';

    private const CLINICAL_FIELDS = [
        'chief_complaint',
        'symptoms',
        'medical_history',
        'physical_examination',
        'temperature',
        'pulse_rate',
        'respiratory_rate',
        'systolic_bp',
        'diastolic_bp',
        'weight',
        'height',
        'oxygen_saturation',
        'assessment',
        'treatment_plan',
        'doctor_notes',
    ];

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
        private ConsultationDiagnosisInterface $consultationDiagnoses,
        private PatientVisitInterface $patientVisits,
        private DoctorProfileInterface $doctorProfiles,
        private VisitStatusResolver $visitStatusResolver,
    ) {}

    public function start(int $patientVisitId, ?User $doctor = null): ConsultationResult
    {
        $doctor ??= Auth::user();

        if (! $doctor instanceof User) {
            return ConsultationResult::failed(
                'unauthenticated',
                'An authenticated doctor is required to start a consultation.'
            );
        }

        $doctorProfile = $this->doctorProfiles->findByUserId($doctor->getKey());

        if ($doctorProfile === null) {
            return ConsultationResult::failed(
                'doctor_profile_not_found',
                'No doctor profile is linked to the authenticated user.'
            );
        }

        $waitingStatus = $this->visitStatusResolver->resolve(
            VisitStatusResolver::WAITING_KEY
        );
        $inConsultationStatus = $this->visitStatusResolver->resolve(
            VisitStatusResolver::IN_CONSULTATION_KEY
        );

        return $this->patientVisits->transaction(function () use (
            $patientVisitId,
            $doctor,
            $doctorProfile,
            $waitingStatus,
            $inConsultationStatus
        ): ConsultationResult {
            $visit = $this->patientVisits->lockVisitForConsultation($patientVisitId);

            if ($visit === null) {
                return ConsultationResult::failed(
                    'visit_not_found',
                    'The patient visit no longer exists.'
                );
            }

            if ((int) $visit->doctor_profile_id !== (int) $doctorProfile->getKey()) {
                return ConsultationResult::failed(
                    'not_visit_owner',
                    'The patient visit does not belong to the authenticated doctor.'
                );
            }

            $appointmentStatusKey = $visit->appointment?->statusOption?->key;

            if ($appointmentStatusKey === 'no_show') {
                return ConsultationResult::failed(
                    'appointment_no_show',
                    'A no-show appointment cannot start a consultation.'
                );
            }

            if ($appointmentStatusKey === 'expired') {
                return ConsultationResult::failed(
                    'appointment_expired',
                    'An expired appointment cannot start a consultation.'
                );
            }

            $consultation = $this->consultations->findByPatientVisitId($patientVisitId);

            if ($consultation !== null && $consultation->consulted_at !== null) {
                return ConsultationResult::failed(
                    'consultation_already_exists',
                    'A consultation already exists for this patient visit.'
                );
            }

            if ((int) $visit->status_option_id !== (int) $waitingStatus->getKey()) {
                return ConsultationResult::failed(
                    'invalid_visit_status',
                    'Only waiting visits can start a consultation.'
                );
            }

            if ($consultation !== null) {
                if (
                    $consultation->consulted_at !== null
                    || (int) $consultation->doctor_profile_id !== (int) $doctorProfile->getKey()
                ) {
                    return ConsultationResult::failed(
                        'consultation_already_exists',
                        'A consultation already exists for this patient visit.'
                    );
                }

                $this->consultations->update($consultation->getKey(), [
                    'consulted_at' => now(),
                    'consultation_fee' => $doctorProfile->consultation_fee,
                    'updated_by' => $doctor->getKey(),
                ]);
                $consultation->refresh();
            } else {
                /** @var Consultation $consultation */
                $consultation = $this->consultations->create([
                    'consultation_code' => $this->generateConsultationCode(),
                    'patient_visit_id' => $visit->getKey(),
                    'doctor_profile_id' => $doctorProfile->getKey(),
                    'consultation_fee' => $doctorProfile->consultation_fee,
                    'consulted_at' => now(),
                    'created_by' => $doctor->getKey(),
                ]);
            }

            $updatedVisit = $this->patientVisits->updateVisitStatus(
                $visit,
                (int) $inConsultationStatus->getKey()
            );

            return ConsultationResult::started($consultation, $updatedVisit);
        });
    }

    public function complete(
        Consultation $consultation,
        array $clinicalData,
        ?User $doctor = null
    ): ConsultationResult {
        $doctor ??= Auth::user();

        if (! $doctor instanceof User) {
            return ConsultationResult::failed(
                'unauthenticated',
                'An authenticated doctor is required to complete a consultation.'
            );
        }

        $doctorProfile = $this->doctorProfiles->findByUserId($doctor->getKey());

        if ($doctorProfile === null) {
            return ConsultationResult::failed(
                'doctor_profile_not_found',
                'No doctor profile is linked to the authenticated user.'
            );
        }

        $inConsultationStatus = $this->visitStatusResolver->resolve(
            VisitStatusResolver::IN_CONSULTATION_KEY
        );
        $completedStatus = $this->visitStatusResolver->resolve(
            VisitStatusResolver::COMPLETED_KEY
        );

        return $this->patientVisits->transaction(function () use (
            $consultation,
            $clinicalData,
            $doctor,
            $doctorProfile,
            $inConsultationStatus,
            $completedStatus
        ): ConsultationResult {
            $visit = $this->patientVisits->lockVisitForConsultation(
                (int) $consultation->patient_visit_id
            );

            if ($visit === null) {
                return ConsultationResult::failed(
                    'visit_not_found',
                    'The patient visit no longer exists.'
                );
            }

            if (
                (int) $visit->doctor_profile_id !== (int) $doctorProfile->getKey()
                || (int) $consultation->doctor_profile_id !== (int) $doctorProfile->getKey()
            ) {
                return ConsultationResult::failed(
                    'not_visit_owner',
                    'The consultation does not belong to the authenticated doctor.'
                );
            }

            if ((int) $visit->status_option_id !== (int) $inConsultationStatus->getKey()) {
                return ConsultationResult::failed(
                    'invalid_visit_status',
                    'Only in-consultation visits can be completed.'
                );
            }

            $diagnoses = $this->normalizedDiagnoses($clinicalData['diagnoses'] ?? null);

            if ($this->primaryDiagnosisCount($diagnoses) > 1) {
                return ConsultationResult::failed(
                    'multiple_primary_diagnoses',
                    'Only one diagnosis may be marked as primary.'
                );
            }

            $attributes = $this->permittedClinicalFields($clinicalData);
            $attributes['updated_by'] = $doctor->getKey();
            $attributes['consultation_fee'] ??= $consultation->consultation_fee ?? $doctorProfile->consultation_fee;

            if (array_intersect(self::VITAL_FIELDS, array_keys($clinicalData)) !== []) {
                $values = array_merge($consultation->only(self::VITAL_FIELDS), $attributes);
                $weight = (float) ($values['weight'] ?? 0);
                $heightCm = (float) ($values['height'] ?? 0);
                $attributes['bmi'] = $weight > 0 && $heightCm > 0
                    ? round($weight / (($heightCm / 100) ** 2), 2)
                    : null;
                $attributes['vitals_recorded_by'] = $doctor->getKey();
                $attributes['vitals_recorded_at'] = now();
            }

            $this->consultations->update($consultation->getKey(), $attributes);

            if ($diagnoses !== []) {
                $this->consultationDiagnoses->createManyForConsultation(
                    (int) $consultation->getKey(),
                    $diagnoses,
                    (int) $doctor->getKey()
                );
            }

            $updatedVisit = $this->patientVisits->updateVisitStatus(
                $visit,
                (int) $completedStatus->getKey()
            );

            $updatedConsultation = $this->consultations->findConsultationDetails(
                $consultation->getKey()
            );

            return ConsultationResult::completed(
                $updatedConsultation ?? $consultation,
                $updatedVisit
            );
        });
    }

    private function generateConsultationCode(): string
    {
        do {
            $code = self::CONSULTATION_CODE_PREFIX.Str::upper(Str::random(10));
        } while ($this->consultations->consultationCodeExists($code));

        return $code;
    }

    private function permittedClinicalFields(array $clinicalData): array
    {
        return array_intersect_key(
            $clinicalData,
            array_flip(self::CLINICAL_FIELDS)
        );
    }

    /**
     * Keep only usable diagnosis rows. Validation already guarantees the
     * shape, but the service also guards direct callers.
     *
     * @return array<int, array<string, mixed>>
     */
    private function normalizedDiagnoses(mixed $diagnoses): array
    {
        if (! is_array($diagnoses)) {
            return [];
        }

        return array_values(array_filter(
            $diagnoses,
            static fn ($diagnosis): bool => is_array($diagnosis)
                && trim((string) ($diagnosis['diagnosis_name'] ?? '')) !== ''
        ));
    }

    /**
     * @param  array<int, array<string, mixed>>  $diagnoses
     */
    private function primaryDiagnosisCount(array $diagnoses): int
    {
        return count(array_filter(
            $diagnoses,
            static fn (array $diagnosis): bool => filter_var(
                $diagnosis['is_primary'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            )
        ));
    }
}
