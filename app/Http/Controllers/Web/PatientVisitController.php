<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PatientVisit;
use App\Services\PatientQueues;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class PatientVisitController extends Controller
{
    public function __construct(
        private PatientQueues $patientQueues,
    ) {
        parent::__construct($patientQueues);
    }

    public function index(): View|JsonResponse
    {
        $this->authorize('viewAny', PatientVisit::class);

        $role = current_role() ?? 'guest';
        $items = $this->patientQueues->allByRole($role);
        $extraData = $this->patientQueues->getIndexData();
        $serviceName = strtolower(class_basename(PatientQueues::class));

        $viewData = array_merge(
            [$serviceName => $this->formatModelData($items)],
            $extraData,
        );

        $viewName = $this->getBladePath() ?: 'patient-visits.index';

        return $this->isApiRequest()
            ? $this->apiResponse($viewData)
            : view($viewName, $viewData);
    }

    public function show($id = null, $patientVisit = null): View|JsonResponse
    {
        $this->authorize('viewAny', PatientVisit::class);

        $visitId = $this->resolveVisitId($id, $patientVisit);
        $visit = $this->patientQueues->findVisitDetails($visitId, request()->user());

        abort_if($visit === null, 404);

        $this->authorize('view', $visit);

        $viewName = $this->getBladePath() ?: 'patient-visits.show';
        $viewData = [
            'patientVisit' => $visit,
            'patientvisit' => $visit,
            'data' => $visit,
        ];

        return $this->isApiRequest()
            ? $this->apiResponse($this->formatModelData($visit))
            : view($viewName, $viewData);
    }

    private function resolveVisitId(mixed $id, mixed $patientVisit): int
    {
        $routeVisit = request()->route('patientVisit')
            ?? request()->route('patientQueue')
            ?? request()->route('id');

        if ($routeVisit instanceof PatientVisit) {
            return (int) $routeVisit->getKey();
        }

        if ($routeVisit !== null) {
            return (int) $routeVisit;
        }

        if ($patientVisit instanceof PatientVisit) {
            return (int) $patientVisit->getKey();
        }

        return (int) ($patientVisit ?? $id);
    }
}
