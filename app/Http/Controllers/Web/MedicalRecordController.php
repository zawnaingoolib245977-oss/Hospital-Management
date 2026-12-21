<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PatientMedicalRecordRequest;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\PatientMedicalRecord;
use App\Services\MedicalRecords;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;

class MedicalRecordController extends Controller
{
    public function __construct(private MedicalRecords $medicalRecords)
    {
        parent::__construct($medicalRecords);
    }

    public function listing(Request $request, string $roleSlug): View
    {
        $this->authorize('viewAny', PatientMedicalRecord::class);

        $filters = validator($request->query(), [
            'search' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return view('medical-records.index', [
            'patients' => $this->medicalRecords->paginatedPatients($filters, $request->user()),
            'search' => trim((string) ($filters['search'] ?? '')),
        ]);
    }

    public function showRecord(string $roleSlug, Patient $patient): View
    {
        $this->authorize('view', [PatientMedicalRecord::class, $patient]);

        return view('medical-records.show', [
            'patient' => $patient->load(['genderOption']),
            'medicalRecord' => $this->medicalRecords->forPatient($patient),
            'history' => $this->medicalRecords->historyForPatient($patient, request()->user()),
            'canCreateRecord' => request()->user()->can('create', [PatientMedicalRecord::class, $patient]),
            'canUpdateRecord' => request()->user()->can('update', [PatientMedicalRecord::class, $patient]),
        ]);
    }

    public function create(string $roleSlug, Patient $patient): View|RedirectResponse
    {
        $this->authorize('create', [PatientMedicalRecord::class, $patient]);

        if ($this->medicalRecords->forPatient($patient) !== null) {
            return redirect()->route('role.medical-records.show', [
                'roleSlug' => $roleSlug,
                'patient' => $patient->getKey(),
            ]);
        }

        return $this->form($patient, $roleSlug, null);
    }

    public function edit(string $roleSlug, Patient $patient): View
    {
        $this->authorize('update', [PatientMedicalRecord::class, $patient]);

        return $this->form($patient, $roleSlug, $this->medicalRecords->forPatient($patient));
    }

    public function save(PatientMedicalRecordRequest $request, string $roleSlug, Patient $patient): RedirectResponse
    {
        $this->authorize(
            $this->medicalRecords->forPatient($patient) === null ? 'create' : 'update',
            [PatientMedicalRecord::class, $patient]
        );

        $this->medicalRecords->saveForPatient($patient, $request->validated(), $request->user());

        return redirect()->route('role.medical-records.show', [
            'roleSlug' => $roleSlug,
            'patient' => $patient->getKey(),
        ])->with('success', 'Medical record saved.');
    }

    private function form(Patient $patient, string $roleSlug, mixed $medicalRecord): View
    {
        return view('medical-records.form', [
            'patient' => $patient,
            'medicalRecord' => $medicalRecord,
            'bloodGroups' => MasterDataItem::query()
                ->whereHas('category', fn ($query) => $query->where('key', 'blood-group'))
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(),
            'roleSlug' => $roleSlug,
        ]);
    }
}
