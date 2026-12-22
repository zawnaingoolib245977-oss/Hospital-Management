<?php

namespace App\Http\Controllers\Web;

use App\Contracts\ConsultationInterface;
use App\Contracts\DoctorProfileInterface;
use App\Contracts\PatientInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\RecordHandwrittenPrescriptionRequest;
use App\Http\Requests\PrescriptionListRequest;
use App\Http\Requests\StorePrescriptionRequest;
use App\Models\Consultation;
use App\Models\Prescription;
use App\Services\Prescription\PrescriptionWorkflowService;
use App\Services\Dispensing\DispensingWorkflowService;
use App\Services\Prescriptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class PrescriptionController extends Controller
{
    public function __construct(
        private PrescriptionWorkflowService $prescriptionWorkflowService,
        private ConsultationInterface $consultations,
        private PatientInterface $patients,
        private DoctorProfileInterface $doctorProfiles,
        private DispensingWorkflowService $dispensingWorkflowService,
        Prescriptions $prescriptions,
    ) {
        parent::__construct($prescriptions);
    }

    public function index(?PrescriptionListRequest $request = null)
    {
        return parent::index();
    }

    public function recordPage(string $roleSlug): View
    {
        $this->authorize('recordHandwritten', Prescription::class);

        $patients = $this->patients->query()
            ->orderBy('full_name')
            ->orderBy('id')
            ->get();
        $doctors = $this->doctorProfiles->query()
            ->with(['staff.user', 'staff.employmentStatusOption.category'])
            ->whereHas('staff.employmentStatusOption', fn ($query) => $query
                ->where('key', 'active')
                ->whereHas('category', fn ($category) => $category->where('key', 'status')))
            ->orderBy('id')
            ->get();

        return view('prescriptions.handwritten-record', [
            'patients' => $patients,
            'doctors' => $doctors,
            'medicines' => $this->service->activeMedicines(),
        ]);
    }

    public function record(RecordHandwrittenPrescriptionRequest $request, string $roleSlug): RedirectResponse
    {
        $this->authorize('recordHandwritten', Prescription::class);
        $data = $request->validated();

        $result = $this->prescriptionWorkflowService->recordHandwritten(
            $data,
            $request->user(),
        );

        if (! $result->successful || $result->prescription === null) {
            return back()
                ->withInput()
                ->withErrors(['prescription' => $result->message ?? 'The prescription could not be recorded.']);
        }

        $image = $request->file('original_image');
        if ($image !== null) {
            $path = $image->store('uploads', 'private');

            try {
                $result->prescription->media()->create([
                    'url' => $path,
                    'original_filename' => $image->getClientOriginalName(),
                    'mime_type' => $image->getMimeType(),
                    'size' => $image->getSize(),
                    'uploaded_at' => now(),
                ]);
            } catch (\Throwable $exception) {
                Storage::disk('private')->delete($path);
                throw $exception;
            }
        }

        return redirect()
            ->route('role.prescriptions.show', [
                'roleSlug' => $roleSlug,
                'prescription' => $result->prescription->getKey(),
            ])
            ->with('success', 'Handwritten prescription recorded successfully.');
    }

    public function create(string $roleSlug, Consultation $consultation): View|RedirectResponse
    {
        $consultation = $this->consultations->findConsultationDetails(
            (int) $consultation->getKey()
        );

        abort_if($consultation === null, 404);

        $this->authorize('create', [Prescription::class, $consultation]);

        $existing = $this->service->findForConsultation((int) $consultation->getKey());

        if ($existing !== null) {
            return redirect()
                ->route('role.prescriptions.show', [
                    'roleSlug' => $roleSlug,
                    'prescription' => $existing->getKey(),
                ])
                ->with('error', 'A prescription already exists for this consultation.');
        }

        return view('prescriptions.create', [
            'consultation' => $consultation,
            'medicines' => $this->service->activeMedicines(),
            'medicineCatalogContext' => Crypt::encryptString(implode('|', [
                (int) request()->user()->getKey(),
                $roleSlug,
                (int) $consultation->getKey(),
            ])),
        ]);
    }

    public function store(
        \Illuminate\Http\Request $request,
        ?string $roleSlug = null,
        $consultation = null,
    ): RedirectResponse {
        $routeConsultation = request()->route('consultation');
        $consultation = $consultation instanceof Consultation
            ? $consultation
            : ($routeConsultation instanceof Consultation
                ? $routeConsultation
                : Consultation::findOrFail((int) ($routeConsultation ?? $consultation)));

        $this->authorize('create', [Prescription::class, $consultation]);

        $result = $this->prescriptionWorkflowService->create(
            $consultation,
            app(StorePrescriptionRequest::class)->validated(),
            $request->user(),
        );

        if (! $result->successful) {
            return back()
                ->withInput()
                ->with('error', $result->message ?? 'The prescription could not be created.');
        }

        return redirect()
            ->route('role.prescriptions.show', [
                'roleSlug' => $roleSlug,
                'prescription' => $result->prescription->getKey(),
            ])
            ->with('success', 'Prescription created successfully.');
    }

    public function show($id = null, $prescription = null): View
    {
        $routePrescription = request()->route('prescription');

        if ($routePrescription instanceof Prescription) {
            $prescription = $routePrescription;
        } elseif (! $prescription instanceof Prescription) {
            $prescription = Prescription::findOrFail((int) ($routePrescription ?? $prescription ?? $id));
        }

        $prescription = $this->service->findPrescriptionDetails(
            (int) $prescription->getKey()
        );

        abort_if($prescription === null, 404);
        $this->authorize('view', $prescription);

        return view('prescriptions.show', [
            'prescription' => $prescription,
            'hasPaidInvoice' => $this->dispensingWorkflowService->hasPaidInvoice($prescription),
        ]);
    }

    public function originalImage(string $roleSlug, Prescription $prescription)
    {
        $this->authorize('view', $prescription);

        $media = $prescription->media()->first();
        abort_if($media === null || ! Storage::disk('private')->exists($media->url), 404);

        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Content-Type' => $media->mime_type ?: 'application/octet-stream'],
        );
    }
}
