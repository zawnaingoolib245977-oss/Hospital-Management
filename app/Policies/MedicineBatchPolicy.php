<?php

namespace App\Policies;

use App\Models\MedicineBatch;
use App\Models\User;

class MedicineBatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('medicines.view')
            || $user->can('medicines.expiry.view')
            || $user->can('medicines.manage')
            || $user->can('medicines.expiry.manage');
    }

    public function view(User $user, MedicineBatch $batch): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('medicines.manage')
            || $user->can('medicines.expiry.manage');
    }

    public function update(User $user, MedicineBatch $batch): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, MedicineBatch $batch): bool
    {
        return false;
    }
}
