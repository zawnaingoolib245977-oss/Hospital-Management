<?php

namespace App\Repositories;

use App\Contracts\PatientIdentityMatchingInterface;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\Patient;
use App\Support\PatientContactNormalizer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

    public function findCandidatePatientsByEmail(string $normalizedEmail): Collection
    {
        $matches = [];

        Patient::query()
            ->with('user:id,email')
            ->select(['id', 'patient_code', 'full_name', 'phone', 'email', 'user_id'])
            ->where(function ($query): void {
                $query->whereNotNull('email')->orWhereNotNull('user_id');
            })
            ->orderBy('id')->chunkById(500, function (Collection $patients) use ($normalizedEmail, &$matches): void {
                foreach ($patients as $patient) {
                    $emailMatches = $normalizedEmail !== null
                        && (PatientContactNormalizer::email($patient->email) === $normalizedEmail
                            || PatientContactNormalizer::email($patient->user?->email) === $normalizedEmail);

                    if ($emailMatches) {
                        $matches[(int) $patient->getKey()] = $patient;
                    }
                }
            });

        return new Collection(array_values($matches));
    }

    public function lockEmailMatchKey(string $emailHmac): void
    {
        DB::table('guest_patient_email_match_locks')->insertOrIgnore([
            'email_hmac' => $emailHmac,
        ]);

        DB::table('guest_patient_email_match_locks')
            ->where('email_hmac', $emailHmac)
            ->lockForUpdate()
            ->first();
    }

    public function findPatientById(int $id): ?Patient
    {
        return Patient::query()->find($id);
    }

    public function createGuestPatient(array $attributes): Patient
    {
        $attributes['user_id'] = null;

        do {
            $attributes['patient_code'] = 'PT-'.Str::upper(Str::random(8));
        } while (Patient::query()->where('patient_code', $attributes['patient_code'])->exists());

        return Patient::create($attributes);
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
