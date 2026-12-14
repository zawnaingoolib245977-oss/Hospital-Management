<?php

namespace Tests\Unit\Services;

use App\Models\Medicine;
use App\Services\Medicines;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicinesTest extends TestCase
{
    use RefreshDatabase;

    public function test_medicine_service_generates_code_and_creates_active_medicine(): void
    {
        $service = app(Medicines::class);

        $medicine = $service->create([
            'medicine_name' => 'Paracetamol',
            'generic_name' => 'Acetaminophen',
            'unit_of_measure' => 'tablet',
            'reorder_level' => 10,
            'is_active' => true,
        ]);

        $this->assertInstanceOf(Medicine::class, $medicine);
        $this->assertStringStartsWith('MED-', $medicine->medicine_code);
        $this->assertTrue($medicine->is_active);
        $this->assertDatabaseHas('medicines', [
            'id' => $medicine->id,
            'medicine_code' => $medicine->medicine_code,
            'medicine_name' => 'Paracetamol',
        ]);
    }

    public function test_medicine_update_preserves_generated_code(): void
    {
        $service = app(Medicines::class);

        $medicine = $service->create([
            'medicine_name' => 'Amoxicillin',
            'unit_of_measure' => 'capsule',
            'reorder_level' => 5,
        ]);
        $originalCode = $medicine->medicine_code;

        $updated = $service->update($medicine->id, [
            'medicine_code' => 'MED-USER-TAMPER',
            'medicine_name' => 'Amoxicillin 500mg',
            'is_active' => false,
        ]);

        $this->assertSame($originalCode, $updated->medicine_code);
        $this->assertSame('Amoxicillin 500mg', $updated->medicine_name);
        $this->assertFalse($updated->is_active);
    }

    public function test_medicine_index_data_reports_active_and_inactive_counts(): void
    {
        Medicine::create([
            'medicine_code' => 'MED-ACTIVE',
            'medicine_name' => 'Active Medicine',
            'unit_of_measure' => 'tablet',
            'reorder_level' => 10,
            'is_active' => true,
        ]);

        Medicine::create([
            'medicine_code' => 'MED-INACTIVE',
            'medicine_name' => 'Inactive Medicine',
            'unit_of_measure' => 'bottle',
            'reorder_level' => 2,
            'is_active' => false,
        ]);

        $indexData = app(Medicines::class)->getIndexData();

        $this->assertSame(2, $indexData['totalMedicines']);
        $this->assertSame(1, $indexData['activeMedicines']);
        $this->assertSame(1, $indexData['inactiveMedicines']);
    }
}
