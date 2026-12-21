<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Builder;

interface PatientInterface extends BaseInterface
{
    public function queryForDoctor(int $doctorProfileId): Builder;
}
