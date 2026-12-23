<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Role;

class WebsiteSettingPolicy
{
    public function manage(User $user): bool
    {
        $activeRole = request()->attributes->get('activeRole');
        return $user->can('website-settings.manage')
            && $activeRole instanceof Role
            && strcasecmp($activeRole->name, 'Hospital Admin') === 0;
    }
}
