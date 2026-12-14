<?php

namespace App\Contracts;

use App\Models\Patient;

interface PatientAccountInterface extends BaseInterface
{
    /**
     * Find the patient record linked to a user account.
     */
    public function findByUserId(int $userId): ?Patient;

    /**
     * Count patient records linked to a user account.
     */
    public function countByUserId(int $userId): int;
}
