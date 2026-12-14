<?php

namespace App\Contracts;

interface ConsultationDiagnosisInterface extends BaseInterface
{
    /**
     * Persist a set of free-text diagnoses for a single consultation.
     *
     * @param  array<int, array{diagnosis_name?: string, description?: string|null, is_primary?: mixed}>  $diagnoses
     * @return int Number of diagnosis rows created.
     */
    public function createManyForConsultation(
        int $consultationId,
        array $diagnoses,
        ?int $createdBy = null
    ): int;
}
