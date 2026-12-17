<?php

namespace Tests\Feature;

use App\Models\Medicine;
use Database\Seeders\MedicineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicineSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_medicines_and_links_batches_without_relying_on_csv_ids(): void
    {
        Medicine::query()->create([
            'medicine_code' => 'MED-EXISTING',
            'medicine_name' => 'Existing medicine',
            'unit_of_measure' => 'tablet',
        ]);

        $this->seed(MedicineSeeder::class);

        $paracetamol = Medicine::query()->where('medicine_code', 'MED-0001')->firstOrFail();
        $this->assertNotSame(1, $paracetamol->getKey());
        $this->assertDatabaseCount('medicines', 21);
        $this->assertDatabaseCount('medicine_batches', 25);
        $this->assertDatabaseHas('medicine_batches', [
            'medicine_id' => $paracetamol->getKey(),
            'batch_number' => 'PCM-2601',
            'quantity_remaining' => 1000,
        ]);

        $this->seed(MedicineSeeder::class);

        $this->assertDatabaseCount('medicines', 21);
        $this->assertDatabaseCount('medicine_batches', 25);
    }
}
