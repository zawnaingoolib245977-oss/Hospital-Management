<?php

namespace Database\Seeders;

use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\StaffEmployeeCodeGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ReceptionistShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $receptionistRole = Role::query()
            ->where('name', 'Receptionist')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $activeStatus = MasterDataItem::query()
            ->where('key', 'active')
            ->whereHas('category', fn ($query) => $query->where('key', 'status'))
            ->firstOrFail();

        $user = User::query()->updateOrCreate(
            ['email' => 'receptionist@zenvora.local'],
            [
                'first_name' => 'Lily',
                'middle_name' => null,
                'last_name' => 'Martinez',
                'password' => Hash::make(LocalRbacSeeder::PASSWORD),
                'email_verified_at' => now(),
                'is_active' => true,
                'must_change_password' => false,
            ],
        );
        $user->syncRoles([$receptionistRole]);

        $staff = Staff::query()->firstOrNew(['user_id' => $user->getKey()]);
        if (! $staff->exists) {
            $staff->employee_code = app(StaffEmployeeCodeGenerator::class)->next();
        }
        $staff->fill([
            'role_id' => $receptionistRole->getKey(),
            'full_name' => 'Lily Martinez',
            'employment_status_option_id' => $activeStatus->getKey(),
        ])->save();
    }
}
