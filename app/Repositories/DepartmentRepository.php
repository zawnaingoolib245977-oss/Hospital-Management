<?php

namespace App\Repositories;

use App\Contracts\DepartmentInterface;

class DepartmentRepository extends BaseRepository implements DepartmentInterface
{
    public function __construct()
    {
        parent::__construct('Department');
    }
}
