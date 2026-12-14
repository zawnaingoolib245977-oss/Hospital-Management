<?php

namespace App\Repositories;

use App\Contracts\PatientAccountInterface;
use App\Models\Patient;

class PatientAccountRepository extends BaseRepository implements PatientAccountInterface
{
    public function __construct()
    {
        parent::__construct('Patient');
    }

    public function findByUserId(int $userId): ?Patient
    {
        return Patient::query()
            ->where('user_id', $userId)
            ->first();
    }

    public function countByUserId(int $userId): int
    {
        return Patient::query()
            ->where('user_id', $userId)
            ->count();
    }
}
