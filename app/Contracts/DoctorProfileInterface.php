<?php

namespace App\Contracts;

use App\Models\DoctorProfile;

interface DoctorProfileInterface extends BaseInterface
{
    public function findByUserId(int $userId): ?DoctorProfile;
}
