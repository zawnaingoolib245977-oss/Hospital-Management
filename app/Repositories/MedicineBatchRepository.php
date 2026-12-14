<?php

namespace App\Repositories;

use App\Contracts\MedicineBatchInterface;

class MedicineBatchRepository extends BaseRepository implements MedicineBatchInterface
{
    public function __construct()
    {
        parent::__construct('MedicineBatch');
    }
}
