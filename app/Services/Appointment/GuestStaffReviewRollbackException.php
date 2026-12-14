<?php

namespace App\Services\Appointment;

use RuntimeException;

class GuestStaffReviewRollbackException extends RuntimeException
{
    public function __construct(public readonly GuestStaffReviewResult $result)
    {
        parent::__construct($result->message ?? $result->reasonCode);
    }
}
