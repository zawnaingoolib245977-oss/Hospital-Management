<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Appointments;

class AppointmentController extends Controller
{
    public function __construct(Appointments $appointments)
    {
        parent::__construct($appointments);
    }
}
