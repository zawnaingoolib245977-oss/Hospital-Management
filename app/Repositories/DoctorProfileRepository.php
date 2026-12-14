<?php

namespace App\Repositories;

use App\Contracts\DoctorProfileInterface;
use App\Models\DoctorProfile;

class DoctorProfileRepository extends BaseRepository implements DoctorProfileInterface
{
    public function __construct()
    {
        parent::__construct('DoctorProfile');
    }

    public function findByUserId(int $userId): ?DoctorProfile
    {
        return DoctorProfile::query()
            ->whereHas('staff', fn ($query) => $query->where('user_id', $userId))
            ->first();
    }
}
