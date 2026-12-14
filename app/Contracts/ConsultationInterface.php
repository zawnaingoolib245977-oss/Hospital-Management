<?php

namespace App\Contracts;

use App\Models\Consultation;
use Illuminate\Support\Collection;

interface ConsultationInterface extends BaseInterface
{
    public function findByPatientVisitId(int $patientVisitId): ?Consultation;

    public function findConsultationDetails(int $consultationId): ?Consultation;

    public function paginatedConsultations(array $filters = [], ?int $doctorProfileId = null): mixed;

    public function recentConsultationsForDoctor(int $doctorProfileId, int $limit = 5): Collection;

    public function consultationCodeExists(
        string $consultationCode,
        ?int $ignoreConsultationId = null
    ): bool;
}
