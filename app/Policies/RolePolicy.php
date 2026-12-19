<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('roles.view')
            || $user->can('manage roles');
    }

    public function view(User $user, Role $role): bool
    {
        return $role->guard_name === 'web'
            && strtolower($role->name) !== 'nurse'
            && (
                $user->can('roles.view')
                || $user->can('manage roles')
            );
    }

    public function create(User $user): bool
    {
        return $user->can('roles.create')
            || $user->can('manage roles');
    }

    public function update(User $user, Role $role): bool
    {
        if ($role->guard_name !== 'web' || strtolower($role->name) === 'nurse') {
            return false;
        }

        if (
            ! $user->can('roles.update')
            && ! $user->can('manage roles')
        ) {
            return false;
        }

        // Super Admin can manage all web roles.
        if (AdminDashboardAccess::isSuperAdmin($user)) {
            return true;
        }

        // Hospital Admin may manage hospital roles. The reserved
        // system role is managed only by the Super Admin.
        if (strtolower($role->name) === 'super-admin') {
            return false;
        }

        return true;
    }

    public function delete(User $user, Role $role): bool
    {
        if ($role->guard_name !== 'web' || strtolower($role->name) === 'nurse') {
            return false;
        }

        if (
            ! $user->can('roles.delete')
            && ! $user->can('manage roles')
        ) {
            return false;
        }

        if (AdminDashboardAccess::isSuperAdmin($user)) {
            return true;
        }

        // Allow deletion of all managed hospital roles while preventing
        // deletion of the reserved super-admin role.
        return strtolower($role->name) !== 'super-admin';
    }

    public function assign(User $user): bool
    {
        return $user->can('roles.assign')
            || $user->can('manage roles');
    }
}
