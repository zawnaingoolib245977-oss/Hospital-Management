<?php

namespace App\Policies;

use App\Models\Dispensing;
use App\Models\Prescription;
use App\Models\User;

class DispensingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('dispensings.view');
    }

    public function view(User $user, Dispensing $dispensing): bool
    {
        return $user->can('dispensings.view');
    }

    public function dispense(User $user, Prescription $prescription): bool
    {
        return $user->hasRole('Pharmacist')
            && $user->can('prescriptions.dispense');
    }
}
