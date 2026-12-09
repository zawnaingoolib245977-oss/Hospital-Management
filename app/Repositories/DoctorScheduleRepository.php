<?php

namespace App\Repositories;

use App\Contracts\DoctorScheduleInterface;

class DoctorScheduleRepository extends BaseRepository implements DoctorScheduleInterface
{
    public function __construct()
    {
        parent::__construct('DoctorSchedule');
    }
}
