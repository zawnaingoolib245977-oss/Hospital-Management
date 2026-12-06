<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DoctorProfiles;

class DoctorProfileController extends Controller
{
    protected $doctorProfiles;

    public function __construct(DoctorProfiles $doctorProfiles)
    {
        $this->doctorProfiles = $doctorProfiles;
        parent::__construct($this->doctorProfiles);
    }
}
