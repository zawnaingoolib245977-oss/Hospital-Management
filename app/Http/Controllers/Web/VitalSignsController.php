<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecordVitalSignsRequest;
use App\Models\PatientVisit;
use App\Services\Consultation\VitalSignsWorkflowService;
use App\Services\PatientQueues;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VitalSignsController extends Controller
{
    public function __construct(
        private PatientQueues $patientQueues,
        private VitalSignsWorkflowService $vitalSigns,
    ) {}

    public function form(string $roleSlug, PatientVisit $patientVisit): View
    {
        $visit = $this->patientQueues->findVisitDetails((int) $patientVisit->getKey(), request()->user());
        abort_if($visit === null, 404);
        $this->authorize('viewVitals', $visit);

        return view('vital-signs.show', [
            'patientVisit' => $visit,
            'consultation' => $visit->consultation,
            'canUpdateVitals' => request()->user()->can('updateVitals', $visit),
        ]);
    }

    public function save(
        RecordVitalSignsRequest $request,
        string $roleSlug,
        PatientVisit $patientVisit,
    ): RedirectResponse {
        $visit = $this->patientQueues->findVisitDetails((int) $patientVisit->getKey(), $request->user());
        abort_if($visit === null, 404);
        $this->authorize('updateVitals', $visit);

        $this->vitalSigns->record($visit, $request->validated(), $request->user());

        return redirect()
            ->route('role.patient-visits.vitals.show', [
                'roleSlug' => $roleSlug,
                'patientVisit' => $visit->getKey(),
            ])
            ->with('success', 'Vital signs saved.');
    }
}
