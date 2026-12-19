<?php

namespace App\Services\Appointment;

use App\Models\Appointment;
use App\Services\AppointmentStatusResolver;

class AppointmentExpirationService
{
    public function __construct(
        private AppointmentStatusResolver $statuses,
        private AppointmentStatusService $transitions,
        private PendingAppointmentExpiration $expiration,
    ) {}

    /** Expire eligible Pending appointments once; status transitions lock and recheck each row. */
    public function expireOverduePending(): int
    {
        $pendingId = $this->statuses->resolveStatus('pending')->getKey();
        $expired = 0;

        Appointment::query()
            ->where('status_option_id', $pendingId)
            ->orderBy('id')
            ->chunkById(100, function ($appointments) use (&$expired): void {
                foreach ($appointments as $appointment) {
                    if (! $this->expiration->isExpired($appointment)) {
                        continue;
                    }

                    $result = $this->transitions->transition(
                        (int) $appointment->getKey(),
                        'expired',
                        null,
                    );

                    if ($result->transitioned) {
                        $expired++;
                    }
                }
            });

        return $expired;
    }
}
