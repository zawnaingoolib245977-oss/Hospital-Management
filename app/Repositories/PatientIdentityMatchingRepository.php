<?php

namespace App\Repositories;

use App\Contracts\PatientIdentityMatchingInterface;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\Patient;
use App\Support\PatientContactNormalizer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PatientIdentityMatchingRepository extends BaseRepository implements PatientIdentityMatchingInterface
{
    public function __construct()
    {
        parent::__construct('Patient');
    }

    public function lockPendingById(int $id): ?GuestAppointmentPendingBooking
    {
        return GuestAppointmentPendingBooking::query()
            ->whereKey($id)
            ->lockForUpdate()
            ->first();
    }

    public function findCandidatePatients(?string $normalizedPhone, ?string $normalizedEmail): Collection
    {
        if ($normalizedPhone === null && $normalizedEmail === null) {
            return new Collection;
        }

        $matches = [];

        Patient::query()
            ->select(['id', 'patient_code', 'full_name', 'phone', 'email', 'user_id'])
            ->where(function ($query): void {
                $query->whereNotNull('phone')->orWhereNotNull('email');
            })
            ->orderBy('id')
            ->chunkById(500, function (Collection $patients) use (
                $normalizedPhone,
                $normalizedEmail,
                &$matches
            ): void {
                foreach ($patients as $patient) {
                    $phoneMatches = $normalizedPhone !== null
                        && PatientContactNormalizer::phone($patient->phone) === $normalizedPhone;

                    $emailMatches = $normalizedEmail !== null
                        && PatientContactNormalizer::email($patient->email) === $normalizedEmail;

                    if ($phoneMatches || $emailMatches) {
                        $matches[(int) $patient->getKey()] = $patient;
                    }
                }
            });

        return new Collection(array_values($matches));
    }

    public function findPatientById(int $id): ?Patient
    {
        return Patient::query()->find($id);
    }

    public function savePending(GuestAppointmentPendingBooking $pending): GuestAppointmentPendingBooking
    {
        $pending->save();

        return $pending->refresh();
    }

    public function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }
}
