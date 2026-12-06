<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Departments;

class DepartmentController extends Controller
{
    protected $departments;

    public function __construct(Departments $departments)
    {
        $this->departments = $departments;

        parent::__construct($this->departments);
    }
}