<?php

namespace App\Repositories;

use App\Contracts\DepartmentInterface;
use App\Models\DoctorProfile;

class DepartmentRepository extends BaseRepository implements DepartmentInterface
{
    public function __construct()
    {
        parent::__construct('Department');
    }

    public function totalDoctors(): int
    {
        return (int) DoctorProfile::query()->distinct('id')->count('id');
    }
}
