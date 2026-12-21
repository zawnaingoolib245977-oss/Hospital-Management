<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function recoverStaffAccount(User $actor): bool
    {
        return $actor->hasRole('Hospital Admin')
            || \App\Support\AdminDashboardAccess::isSuperAdmin($actor);
    }

    public function viewAny(User $actor): bool
    {
        return $actor->can('users.view')
            || $actor->can('manage users');
    }

    public function create(User $actor): bool
    {
        return $actor->can('users.create')
            || $actor->can('manage users');
    }

    public function view(User $actor, User $user): bool
    {
        return $actor->can('users.view')
            || $actor->can('manage users')
            || $actor->is($user);
    }

    public function update(User $actor, User $user): bool
    {
        return $actor->is($user)
            ? false
            : (($actor->can('users.update') || $actor->can('manage users'))
                && $this->canManageAccount($actor, $user));
    }

    public function updateOwnProfile(User $actor, User $user): bool
    {
        return $actor->is($user);
    }

    public function delete(User $actor, User $user): bool
    {
        if ($actor->is($user)) {
            return ! $actor->isHospitalStaffAccount() && ! $actor->isPatientAccount();
        }

        return ($actor->can('users.manage-status') || $actor->can('manage users'))
            && $this->canManageAccessOf($actor, $user);
    }

    public function manageStatus(User $actor, User $user): bool
    {
        return ! $actor->is($user)
            && ($actor->can('users.manage-status') || $actor->can('manage users'))
            && $this->canManageAccount($actor, $user);
    }


    private function canManageAccessOf(User $actor, User $user): bool
    {
        return array_diff(
            $user->getAllPermissions()->modelKeys(),
            $actor->getAllPermissions()->modelKeys()
        ) === [];
    }

    private function canManageAccount(User $actor, User $user): bool
    {
        if ($actor->hasRole('Hospital Admin')) {
            return $user->isHospitalStaffAccount()
                && ! $user->isPatientAccount()
                && ! $user->hasAnyRole([
                    'super-admin',
                    'user-administrator',
                    'role-administrator',
                    'permission-administrator',
                ])
                && ! $user->hasAnyPermission([
                    'manage users',
                    'manage roles',
                    'manage permissions',
                    'manage master data',
                    'manage system permissions',
                ])
                && ! \App\Support\AdminDashboardAccess::isSuperAdmin($user);
        }

        return $this->canManageAccessOf($actor, $user);
    }
}
