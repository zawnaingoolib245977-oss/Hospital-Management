<?php

namespace App\Repositories;

use App\Contracts\PatientInterface;

class PatientRepository extends BaseRepository implements PatientInterface
{
    public function __construct()
    {
        parent::__construct('Patient');
    }
}
