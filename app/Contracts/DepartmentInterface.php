<?php

namespace App\Contracts;

interface DepartmentInterface extends BaseInterface
{
    public function totalDoctors(): int;
}
