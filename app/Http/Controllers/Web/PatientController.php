<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Services\Patients;
use Illuminate\Contracts\View\View;

class PatientController extends Controller
{
    protected $patients;

    public function __construct(Patients $patients)
    {
        $this->patients = $patients;
        parent::__construct($this->patients);
    }

    public function show($id): View
    {
        $patientId = (int) (request()->route('patient') ?? $id);
        $patient = $this->patients->findById($patientId);

        $this->authorize('view', $patient);

        return view('patients.show', [
            'patient' => $patient,
        ]);
    }

    public function editPage($id = null): View
    {
        $patientId = (int) (request()->route('patient') ?? $id);
        $patient = $this->patients->findById($patientId);

        $this->authorize('update', $patient);

        return view('patients.edit', array_merge(
            $this->patients->getIndexData(),
            ['patient' => $patient, 'data' => $patient]
        ));
    }
}
