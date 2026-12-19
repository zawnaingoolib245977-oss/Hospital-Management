<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DoctorProfile;
use App\Services\DoctorProfiles;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DoctorProfileController extends Controller
{
    protected $doctorProfiles;

    public function __construct(DoctorProfiles $doctorProfiles)
    {
        $this->doctorProfiles = $doctorProfiles;
        parent::__construct($this->doctorProfiles);
    }

    public function show($id = null): View
    {
        $doctor = $this->resolveDoctor($id);

        $this->authorize('view', $doctor);

        return view('doctors.show', [
            'doctor' => $doctor,
            'data' => $doctor,
        ]);
    }

    public function publicImage(DoctorProfile $doctor): StreamedResponse
    {
        $doctor->loadMissing(['staff.user.media', 'staff.employmentStatusOption']);

        abort_unless($doctor->staff?->employmentStatusOption?->key === 'active', 404);

        $media = $doctor->staff?->user?->profileImage();
        abort_unless($media && Storage::disk('private')->exists($media->url), 404);

        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'public, max-age=3600'],
        );
    }

    public function editPage($id = null): View
    {
        $doctor = $this->resolveDoctor($id);

        $this->authorize('update', $doctor);

        return view('doctors.edit', array_merge(
            $this->doctorProfiles->getIndexData(),
            [
                'doctor' => $doctor,
                'data' => $doctor,
            ]
        ));
    }

    private function resolveDoctor(mixed $id = null): DoctorProfile
    {
        $routeDoctor = request()->route('doctor');
        $doctorId = $routeDoctor instanceof DoctorProfile
            ? (int) $routeDoctor->getKey()
            : (int) ($routeDoctor ?? $id);

        abort_if($doctorId <= 0, 404);

        return $this->doctorProfiles->findById($doctorId);
    }

    public function deactivate(string $roleSlug, DoctorProfile $doctor): RedirectResponse
    {
        $this->authorize('update', $doctor);

        $this->doctorProfiles->deactivate((int) $doctor->getKey());

        return redirect()
            ->route('role.doctors.index', ['roleSlug' => $roleSlug])
            ->with('success', 'Doctor deactivated.');
    }

    public function reactivate(string $roleSlug, DoctorProfile $doctor): RedirectResponse
    {
        $this->authorize('update', $doctor);

        $this->doctorProfiles->reactivate((int) $doctor->getKey());

        return redirect()
            ->route('role.doctors.index', ['roleSlug' => $roleSlug])
            ->with('success', 'Doctor reactivated.');
    }
}
