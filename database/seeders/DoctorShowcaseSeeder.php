<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataItem;
use App\Models\Media;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\StaffEmployeeCodeGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DoctorShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $activeStatus = MasterDataItem::query()
            ->where('key', 'active')
            ->whereHas('category', fn ($query) => $query->where('key', 'status'))
            ->firstOrFail();
        $inactiveStatus = MasterDataItem::query()
            ->where('key', 'inactive')
            ->whereHas('category', fn ($query) => $query->where('key', 'status'))
            ->firstOrFail();
        $doctorRole = Role::query()->where('name', 'Doctor')->where('guard_name', 'web')->firstOrFail();

        $retiredShowcaseUser = User::query()->where('email', 'ethan.brooks@zenvora.local')->first();
        $retiredShowcaseStaff = $retiredShowcaseUser?->staff;
        if ($retiredShowcaseStaff?->doctorProfile) {
            $retiredShowcaseStaff->update([
                'employment_status_option_id' => $inactiveStatus->getKey(),
            ]);
        }

        $departments = [
            'CARD' => ['Cardiology', 'Heart and cardiovascular care.'],
            'NEUR' => ['Neurology', 'Brain and nervous system care.'],
            'PEDI' => ['Pediatrics', 'Medical care for infants, children, and adolescents.'],
            'ORTH' => ['Orthopedics', 'Bone, joint, and musculoskeletal care.'],
        ];

        $departmentRecords = [];
        foreach ($departments as $code => [$name, $description]) {
            $departmentCode = 'DEPT-'.$code;
            $departmentByName = Department::query()->where('name', $name)->first();
            $departmentByCode = Department::query()->where('department_code', $departmentCode)->first();
            $department = $departmentByName ?? $departmentByCode;

            if (! $department) {
                $department = new Department(['department_code' => $departmentCode]);
            } elseif (! Department::query()
                ->where('department_code', $departmentCode)
                ->where('id', '!=', $department->getKey())
                ->exists()) {
                $department->department_code = $departmentCode;
            }

            $department->fill([
                'name' => $name,
                'description' => $description,
                'location' => 'Main Hospital',
                'status_option_id' => $activeStatus->getKey(),
            ])->save();
            $departmentRecords[$code] = $department;
        }

        $doctors = [
            [
                'email' => 'ava.morgan@zenvora.local',
                'first_name' => 'Ava',
                'last_name' => 'Morgan',
                'employee_name' => 'Dr. Ava Morgan',
                'department' => 'CARD',
                'license' => 'ZENVORA-LIC-AVA-001',
                'specialization' => 'Cardiology',
                'qualification' => 'MBBS, MD (Cardiology)',
                'consultation_fee' => 30000,
                'image' => 'doctor 1.jpg',
            ],
            [
                'email' => 'noah.patel@zenvora.local',
                'first_name' => 'Noah',
                'last_name' => 'Patel',
                'employee_name' => 'Dr. Noah Patel',
                'department' => 'NEUR',
                'license' => 'ZENVORA-LIC-NOAH-002',
                'specialization' => 'Neurology',
                'qualification' => 'MBBS, MD (Neurology)',
                'consultation_fee' => 30000,
                'image' => 'doctor 2.jpg',
            ],
            [
                'email' => 'mia.chen@zenvora.local',
                'first_name' => 'Mia',
                'last_name' => 'Chen',
                'employee_name' => 'Dr. Mia Chen',
                'department' => 'PEDI',
                'license' => 'ZENVORA-LIC-MIA-003',
                'specialization' => 'Pediatrics',
                'qualification' => 'MBBS, MD (Pediatrics)',
                'consultation_fee' => 25000,
                'image' => 'doctor 3.jpg',
            ],
        ];

        foreach ($doctors as $doctor) {
            $user = User::query()->updateOrCreate(
                ['email' => $doctor['email']],
                [
                    'first_name' => $doctor['first_name'],
                    'middle_name' => null,
                    'last_name' => $doctor['last_name'],
                    'password' => Hash::make(LocalRbacSeeder::PASSWORD),
                    'email_verified_at' => null,
                    'is_active' => true,
                    'must_change_password' => false,
                ],
            );
            $user->syncRoles([$doctorRole]);

            $staff = Staff::query()->firstOrNew(['user_id' => $user->getKey()]);
            if (! $staff->exists) {
                $staff->employee_code = app(StaffEmployeeCodeGenerator::class)->next();
            }
            $staff->fill([
                'role_id' => $doctorRole->getKey(),
                'full_name' => $doctor['employee_name'],
                'department_id' => $departmentRecords[$doctor['department']]->getKey(),
                'employment_status_option_id' => $activeStatus->getKey(),
            ])->save();

            DoctorProfile::query()->updateOrCreate(
                ['staff_id' => $staff->getKey()],
                [
                    'license_number' => $doctor['license'],
                    'specialization' => $doctor['specialization'],
                    'qualification' => $doctor['qualification'],
                    'consultation_fee' => $doctor['consultation_fee'],
                ],
            );

            $this->seedProfileImage($user, $doctor['image']);
        }
    }

    private function seedProfileImage(User $user, string $filename): void
    {
        $source = public_path('image/doctors/'.$filename);
        if (! is_file($source)) {
            throw new RuntimeException("Doctor showcase image not found: {$source}");
        }

        $path = 'uploads/doctor-showcase/'.str_replace(' ', '-', $filename);
        $contents = file_get_contents($source);
        if ($contents === false) {
            throw new RuntimeException("Unable to read doctor showcase image: {$source}");
        }

        if (! Storage::disk('private')->put($path, $contents)) {
            throw new RuntimeException("Unable to store doctor showcase image: {$path}");
        }

        $storedPath = Storage::disk('private')->path($path);
        if (! chmod(dirname($storedPath), 0755) || ! chmod($storedPath, 0644)) {
            throw new RuntimeException("Unable to make doctor showcase image readable by the web process: {$path}");
        }

        $attributes = [
            'url' => $path,
            'original_filename' => $filename,
            'mime_type' => mime_content_type($source) ?: 'image/jpeg',
            'size' => filesize($source) ?: 0,
            'uploaded_at' => now(),
        ];
        /** @var Media $media */
        $media = $user->media()->updateOrCreate([], $attributes);
    }
}
