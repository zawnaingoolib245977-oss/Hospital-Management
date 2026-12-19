<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment(['local', 'testing'])) {
            $this->call(LocalRbacSeeder::class);
            $this->call(PatientShowcaseSeeder::class);
            $this->call(MessageSeeder::class);
            $this->call(MasterDataCategorySeeder::class);
            $this->call(MasterDataItemSeeder::class);
            $this->call(DoctorShowcaseSeeder::class);
            $this->call(ReceptionistShowcaseSeeder::class);
            $this->call(PharmacistShowcaseSeeder::class);
            $this->call(AccountantShowcaseSeeder::class);
            $this->call(MyanmarAdministrativeDivisionSeeder::class);
            $this->call(MedicineSeeder::class);
        }
    }
}
