<?php

namespace App\Repositories;

use App\Contracts\PatientInterface;
use Illuminate\Database\Eloquent\Builder;

class PatientRepository extends BaseRepository implements PatientInterface
{
    public function __construct()
    {
        parent::__construct('Patient');
    }

    public function queryForDoctor(int $doctorProfileId): Builder
    {
        return $this->query()->where(function ($related) use ($doctorProfileId): void {
            $related->whereHas('appointments', fn ($appointments) => $appointments->where('doctor_profile_id', $doctorProfileId))
                ->orWhereHas('visits', fn ($visits) => $visits->where('doctor_profile_id', $doctorProfileId))
                ->orWhereHas('visits.consultation', fn ($consultations) => $consultations->where('doctor_profile_id', $doctorProfileId));
        });
    }
}
