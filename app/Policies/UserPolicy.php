<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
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
                && $this->canManageAccessOf($actor, $user));
    }

    public function updateOwnProfile(User $actor, User $user): bool
    {
        return $actor->is($user);
    }

    public function delete(User $actor, User $user): bool
    {
        return $actor->is($user)
            ? false
            : (($actor->can('users.manage-status') || $actor->can('manage users'))
                && $this->canManageAccessOf($actor, $user));
    }

    public function resetTemporaryPassword(User $actor, User $user): bool
    {
        if ($actor->is($user)) {
            return false;
        }

        if ($actor->can('manage users')
            || $actor->hasRole('Hospital Admin')
            || \App\Support\AdminDashboardAccess::isSuperAdmin($actor)
        ) {
            return true;
        }

        return $actor->can('users.update')
            && $this->canManageAccessOf($actor, $user);
    }

    private function canManageAccessOf(User $actor, User $user): bool
    {
        return array_diff(
            $user->getAllPermissions()->modelKeys(),
            $actor->getAllPermissions()->modelKeys()
        ) === [];
    }
}
