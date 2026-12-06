<?php

namespace App\Policies;

use App\Models\DoctorProfile;
use App\Models\User;

class DoctorProfilePolicy
{
    public function viewAny(User $user): bool { return $user->can('doctors.manage'); }
    public function view(User $user, DoctorProfile $doctor): bool { return $user->can('doctors.manage'); }
    public function create(User $user): bool { return $user->can('doctors.manage'); }
    public function update(User $user, DoctorProfile $doctor): bool { return $user->can('doctors.manage'); }
    public function delete(User $user, DoctorProfile $doctor): bool { return $user->can('doctors.manage'); }
}
