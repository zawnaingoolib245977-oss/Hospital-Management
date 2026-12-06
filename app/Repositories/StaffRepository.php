<?php

namespace App\Repositories;

use App\Contracts\StaffInterface;

class StaffRepository extends BaseRepository implements StaffInterface
{
    public function __construct()
    {
        parent::__construct('Staff');
    }
}
