<?php

namespace App\Repositories;

use App\Contracts\MedicineInterface;

class MedicineRepository extends BaseRepository implements MedicineInterface
{
    public function __construct()
    {
        parent::__construct('Medicine');
    }
}
