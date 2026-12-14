<?php

namespace App\Services;

use App\Contracts\DoctorProfileInterface;
use App\Contracts\MedicineInterface;
use App\Contracts\PrescriptionInterface;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class Prescriptions extends Common
{
    public function __construct(
        protected PrescriptionInterface $prescription,
        protected DoctorProfileInterface $doctorProfiles,
        protected MedicineInterface $medicines,
    ) {
        parent::__construct($prescription);
    }

    public function allByRole(?string $role = null)
    {
        $filters = [
            'search' => trim((string) request()->query('search', '')),
        ];

        validator($filters, [
            'search' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $doctorProfileId = null;
        $user = Auth::user();

        if ($user instanceof User && ! $user->hasRole(['Hospital Admin', 'super-admin'])) {
            $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

            if ($doctor !== null) {
                $doctorProfileId = (int) $doctor->getKey();
            }
        }

        return $this->prescription->paginatedPrescriptions($filters, $doctorProfileId);
    }

    public function getIndexData(): array
    {
        return [
            'search' => trim((string) request()->query('search', '')),
        ];
    }

    public function findPrescriptionDetails(int $prescriptionId): ?Prescription
    {
        return $this->prescription->findDetails($prescriptionId);
    }

    public function findForConsultation(int $consultationId): ?Prescription
    {
        return $this->prescription->findByConsultationId($consultationId);
    }

    public function activeMedicines(): Collection
    {
        return $this->medicines->query()
            ->where('is_active', true)
            ->orderBy('medicine_name')
            ->get();
    }
}
