<?php

namespace App\Services;

use App\Contracts\ConsultationInterface;
use App\Contracts\DoctorProfileInterface;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class Consultations extends Common
{
    public function __construct(
        protected ConsultationInterface $consultation,
        protected DoctorProfileInterface $doctorProfiles,
    ) {
        parent::__construct($consultation);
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

        return $this->consultation->paginatedConsultations($filters, $doctorProfileId);
    }

    public function getIndexData(): array
    {
        return [
            'search' => trim((string) request()->query('search', '')),
        ];
    }

    public function findConsultationDetails(int $consultationId): ?Consultation
    {
        return $this->consultation->findConsultationDetails($consultationId);
    }
}
