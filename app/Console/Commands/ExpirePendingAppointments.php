<?php

namespace App\Console\Commands;

use App\Services\Appointment\AppointmentExpirationService;
use Illuminate\Console\Command;

class ExpirePendingAppointments extends Command
{
    protected $signature = 'appointments:expire-pending';

    protected $description = 'Expire pending appointments past their request or scheduled end cutoff.';

    public function handle(AppointmentExpirationService $expiration): int
    {
        $count = $expiration->expireOverduePending();
        $this->info("Expired {$count} pending appointment(s).");

        return self::SUCCESS;
    }
}
