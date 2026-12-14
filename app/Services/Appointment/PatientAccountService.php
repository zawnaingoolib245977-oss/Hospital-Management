<?php

namespace App\Services\Appointment;

use App\Contracts\PatientAccountInterface;
use App\Models\User;
use App\Services\Common;

/**
 * Resolves the Patient record that belongs to an authenticated User.
 *
 * Identity is always taken from patients.user_id. Phone, email and name
 * matching are never used here because they are not proof of ownership.
 */
class PatientAccountService extends Common
{
    public const PATIENT_ROLE = 'Patient';

    public function __construct(private PatientAccountInterface $patientAccounts)
    {
        parent::__construct($patientAccounts);
    }

    public function resolveForBooking(User $user): PatientAccountResolution
    {
        if (! (bool) $user->is_active) {
            return PatientAccountResolution::blocked(
                PatientAccountResolution::INACTIVE_ACCOUNT,
                'Your account is inactive. Please contact the hospital.',
            );
        }

        if (! $user->getRoleNames()->contains(self::PATIENT_ROLE)) {
            return PatientAccountResolution::blocked(
                PatientAccountResolution::MISSING_PATIENT_ROLE,
                'Your account is not registered as a patient account.',
            );
        }

        $linkedPatients = $this->patientAccounts->countByUserId((int) $user->getKey());

        if ($linkedPatients === 0) {
            return PatientAccountResolution::blocked(
                PatientAccountResolution::NO_LINKED_PATIENT,
                'No patient record is linked to your account. Please contact the hospital.',
            );
        }

        if ($linkedPatients > 1) {
            return PatientAccountResolution::blocked(
                PatientAccountResolution::MULTIPLE_LINKED_PATIENTS,
                'Multiple patient records are linked to your account. Please contact the hospital.',
            );
        }

        $patient = $this->patientAccounts->findByUserId((int) $user->getKey());

        if ($patient === null) {
            return PatientAccountResolution::blocked(
                PatientAccountResolution::NO_LINKED_PATIENT,
                'No patient record is linked to your account. Please contact the hospital.',
            );
        }

        return PatientAccountResolution::resolved($patient);
    }
}
