<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PatientShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $patientRole = Role::query()
            ->where('name', 'Patient')
            ->where('guard_name', 'web')
            ->firstOrFail();

        $user = User::query()->updateOrCreate(
            ['email' => 'patient@zenvora.local'],
            [
                'first_name' => 'Sofia',
                'middle_name' => null,
                'last_name' => 'Ramirez',
                'password' => Hash::make(LocalRbacSeeder::PASSWORD),
                'email_verified_at' => now(),
                'is_active' => true,
                'must_change_password' => false,
            ],
        );
        $user->syncRoles([$patientRole]);

        Patient::query()->updateOrCreate(
            ['patient_code' => 'PT-ZENVORA-DEMO-001'],
            [
                'user_id' => $user->getKey(),
                'full_name' => 'Sofia Ramirez',
                'email' => $user->email,
                'phone' => '09123456789',
            ],
        );
    }
}
