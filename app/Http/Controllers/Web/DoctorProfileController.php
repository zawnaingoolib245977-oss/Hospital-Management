<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DoctorProfiles;
use Illuminate\Http\RedirectResponse;

class DoctorProfileController extends Controller
{
    protected $doctorProfiles;

    public function __construct(DoctorProfiles $doctorProfiles)
    {
        $this->doctorProfiles = $doctorProfiles;
        parent::__construct($this->doctorProfiles);
    }

    public function deactivate(string $roleSlug, $doctor): RedirectResponse
    {
        $this->authorize('update', $doctor);

        $this->doctorProfiles->deactivate((int) $doctor->getKey());

        return redirect()
            ->route('role.doctors.index', ['roleSlug' => $roleSlug])
            ->with('success', 'Doctor deactivated.');
    }

    public function reactivate(string $roleSlug, $doctor): RedirectResponse
    {
        $this->authorize('update', $doctor);

        $this->doctorProfiles->reactivate((int) $doctor->getKey());

        return redirect()
            ->route('role.doctors.index', ['roleSlug' => $roleSlug])
            ->with('success', 'Doctor reactivated.');
    }
}
