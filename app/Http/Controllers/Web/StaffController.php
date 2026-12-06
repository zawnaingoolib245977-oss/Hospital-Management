<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Staffs;

class StaffController extends Controller
{
    protected $staffs;

    public function __construct(Staffs $staffs)
    {
        $this->staffs = $staffs;

        parent::__construct($this->staffs);
    }
}
