<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteConsultationRequest;
use App\Http\Requests\ConsultationListRequest;
use App\Models\Consultation;
use App\Models\PatientVisit;
use App\Services\Consultation\ConsultationWorkflowService;
use App\Services\Consultations;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ConsultationController extends Controller
{
    public function __construct(
        private ConsultationWorkflowService $consultationWorkflowService,
        Consultations $consultations,
    ) {
        parent::__construct($consultations);
    }

    public function start(string $roleSlug, PatientVisit $patientVisit): RedirectResponse
    {
        $this->authorize('start', [Consultation::class, $patientVisit]);

        $result = $this->consultationWorkflowService->start(
            (int) $patientVisit->getKey(),
            request()->user(),
        );

        if (! $result->successful) {
            return back()->with('error', $result->message ?? 'The consultation could not be started.');
        }

        return redirect()
            ->route('role.consultations.show', [
                'roleSlug' => $roleSlug,
                'consultation' => $result->consultation->getKey(),
            ])
            ->with('success', 'Consultation started successfully.');
    }

    public function show($id = null, $consultation = null): View
    {
        $consultationId = $consultation instanceof Consultation
            ? (int) $consultation->getKey()
            : ($consultation !== null ? (int) $consultation : (int) $id);

        $consultation = $this->service->findConsultationDetails($consultationId);

        abort_if($consultation === null, 404);
        $this->authorize('view', $consultation);

        return view('consultations.show', [
            'consultation' => $consultation,
        ]);
    }

    public function complete(
        CompleteConsultationRequest $request,
        string $roleSlug,
        Consultation $consultation,
    ): RedirectResponse {
        $this->authorize('complete', $consultation);

        $result = $this->consultationWorkflowService->complete(
            $consultation,
            $request->validated(),
            $request->user(),
        );

        if (! $result->successful) {
            return back()->with('error', $result->message ?? 'The consultation could not be completed.');
        }

        return redirect()
            ->route('role.consultations.show', [
                'roleSlug' => $roleSlug,
                'consultation' => $result->consultation->getKey(),
            ])
            ->with('success', 'Consultation completed successfully.');
    }

    public function index(?ConsultationListRequest $request = null)
    {
        return parent::index();
    }
}
