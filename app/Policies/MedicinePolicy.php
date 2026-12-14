<?php

namespace App\Policies;

use App\Models\Medicine;
use App\Models\User;

class MedicinePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('medicines.view') || $user->can('medicines.manage');
    }

    public function view(User $user, Medicine $medicine): bool
    {
        return $user->can('medicines.view') || $user->can('medicines.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('medicines.manage');
    }

    public function update(User $user, Medicine $medicine): bool
    {
        return $user->can('medicines.manage');
    }

    public function delete(User $user, Medicine $medicine): bool
    {
        return false;
    }
}
