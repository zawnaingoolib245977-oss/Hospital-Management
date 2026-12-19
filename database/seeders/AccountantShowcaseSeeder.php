<?php

namespace Database\Seeders;

use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\StaffEmployeeCodeGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AccountantShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $accountantRole = Role::query()
            ->where('name', 'Accountant')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $activeStatus = MasterDataItem::query()
            ->where('key', 'active')
            ->whereHas('category', fn ($query) => $query->where('key', 'status'))
            ->firstOrFail();

        $user = User::query()->updateOrCreate(
            ['email' => 'accountant@zenvora.local'],
            [
                'first_name' => 'Emma',
                'middle_name' => null,
                'last_name' => 'Wilson',
                'password' => Hash::make(LocalRbacSeeder::PASSWORD),
                'email_verified_at' => now(),
                'is_active' => true,
                'must_change_password' => false,
            ],
        );
        $user->syncRoles([$accountantRole]);

        $staff = Staff::query()->firstOrNew(['user_id' => $user->getKey()]);
        if (! $staff->exists) {
            $staff->employee_code = app(StaffEmployeeCodeGenerator::class)->next();
        }
        $staff->fill([
            'role_id' => $accountantRole->getKey(),
            'full_name' => 'Emma Wilson',
            'employment_status_option_id' => $activeStatus->getKey(),
        ])->save();
    }
}
