<?php

namespace App\Http\Controllers\Web;

use App\Contracts\DispensingInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDispensingRequest;
use App\Models\Dispensing;
use App\Models\Prescription;
use App\Services\Dispensing\DispensingWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DispensingController extends Controller
{
    private const INDEX_RELATIONS = [
        'prescription.consultation.patientVisit.patient',
        'prescription.doctorProfile.staff.user',
        'statusOption',
        'dispenser',
    ];

    public function __construct(
        private DispensingWorkflowService $dispensingWorkflowService,
        private DispensingInterface $dispensings,
    ) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Dispensing::class);

        $dispensings = $this->dispensings->query()
            ->with(self::INDEX_RELATIONS)
            ->orderByDesc('dispensed_at')
            ->orderByDesc('id')
            ->paginate(10);

        return response()->json([
            'data' => $dispensings->items(),
            'meta' => [
                'current_page' => $dispensings->currentPage(),
                'last_page' => $dispensings->lastPage(),
                'per_page' => $dispensings->perPage(),
                'total' => $dispensings->total(),
            ],
        ]);
    }

    public function history(string $roleSlug): View
    {
        $this->authorize('viewAny', Dispensing::class);

        $dispensings = $this->dispensings->query()
            ->with([
                'prescription.consultation.patientVisit.patient',
                'prescription.doctorProfile.staff.user',
                'prescription.items.medicine',
                'statusOption',
                'dispenser',
                'items.prescriptionItem.medicine',
                'items.medicine',
                'items.medicineBatch',
            ])
            ->orderByDesc('dispensed_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('dispensings.history', compact('dispensings'));
    }

    public function store(
        Request $request,
        ?string $roleSlug = null,
        $prescription = null,
    ): RedirectResponse|JsonResponse {
        $routePrescription = request()->route('prescription');
        $prescription = $routePrescription instanceof Prescription
            ? $routePrescription
            : Prescription::findOrFail((int) ($routePrescription ?? $prescription));

        $this->authorize('dispense', [Dispensing::class, $prescription]);

        // Only the free-text note is accepted from the client. Stock, batches,
        // prices, subtotals, and status are resolved by the workflow service.
        $validated = app(StoreDispensingRequest::class)->validated();

        $result = $this->dispensingWorkflowService->dispense(
            $prescription,
            $request->user(),
            $validated['notes'] ?? null,
        );

        if (! $result->successful) {
            $message = $result->message ?? 'The prescription could not be dispensed.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'reason_code' => $result->reasonCode,
                ], 422);
            }

            return back()
                ->withInput()
                ->with('error', $message);
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => $result->dispensing], 201);
        }

        return redirect()
            ->route('role.prescriptions.show', [
                'roleSlug' => $roleSlug ?? $request->route('roleSlug'),
                'prescription' => $prescription->getKey(),
            ])
            ->with('success', 'Prescription dispensed successfully.');
    }

    public function show($id = null, $dispensing = null): JsonResponse
    {
        $routeDispensing = request()->route('dispensing');

        $dispensing = $this->dispensings->findDetails((int) (
            $routeDispensing instanceof Dispensing
                ? $routeDispensing->getKey()
                : ($routeDispensing ?? $dispensing ?? $id)
        ));

        abort_if($dispensing === null, 404);

        $this->authorize('view', $dispensing);

        return response()->json(['data' => $dispensing]);
    }
}
