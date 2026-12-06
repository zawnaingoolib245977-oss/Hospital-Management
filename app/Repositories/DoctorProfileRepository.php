<?php

namespace App\Repositories;

use App\Contracts\DoctorProfileInterface;

class DoctorProfileRepository extends BaseRepository implements DoctorProfileInterface
{
    public function __construct()
    {
        parent::__construct('DoctorProfile');
    }
}
