<?php

namespace App\Repositories;

use App\Contracts\ConsultationDiagnosisInterface;

class ConsultationDiagnosisRepository extends BaseRepository implements ConsultationDiagnosisInterface
{
    public function __construct()
    {
        parent::__construct('ConsultationDiagnosis');
    }

    public function createManyForConsultation(
        int $consultationId,
        array $diagnoses,
        ?int $createdBy = null
    ): int {
        $created = 0;

        foreach ($diagnoses as $diagnosis) {
            if (! is_array($diagnosis)) {
                continue;
            }

            $name = trim((string) ($diagnosis['diagnosis_name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $this->create([
                'consultation_id' => $consultationId,
                'diagnosis_code' => null,
                'diagnosis_name' => $name,
                'description' => $this->normalizedDescription($diagnosis['description'] ?? null),
                'is_primary' => filter_var(
                    $diagnosis['is_primary'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                ),
                'created_by' => $createdBy,
            ]);

            $created++;
        }

        return $created;
    }

    private function normalizedDescription(mixed $description): ?string
    {
        if (! is_string($description)) {
            return null;
        }

        $description = trim($description);

        return $description === '' ? null : $description;
    }
}
