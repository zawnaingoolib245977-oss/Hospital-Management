<?php

namespace Tests\Unit\Repositories;

use App\Contracts\DispensingInterface;
use App\Models\Consultation;
use App\Models\Department;
use App\Models\Dispensing;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Staff;
use App\Models\User;
use App\Repositories\DispensingRepository;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DispensingRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private DispensingRepository $repository;

    private User $dispenser;

    private Prescription $prescription;

    private PrescriptionItem $prescriptionItem;

    private Medicine $medicine;

    private MedicineBatch $todayBatch;

    private MedicineBatch $earlyBatch;

    private MedicineBatch $laterBatch;

    private MedicineBatch $expiredBatch;

    private MedicineBatch $emptyBatch;

    private MasterDataItem $dispensingCompletedStatus;

    private MasterDataItem $prescriptionPendingStatus;

    private MasterDataItem $prescriptionDispensedStatus;

    protected function setUp(): void
    {
        parent::setUp();

        $statusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $activeStatus = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $visitCategory = MasterDataCategory::create([
            'key' => 'visit-status',
            'name' => 'Visit Status',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $completedVisitStatus = MasterDataItem::create([
            'master_data_category_id' => $visitCategory->id,
            'key' => 'completed',
            'value' => 'Completed',
            'label' => 'Completed',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $prescriptionCategory = MasterDataCategory::create([
            'key' => 'prescription-status',
            'name' => 'Prescription Status',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $this->prescriptionPendingStatus = MasterDataItem::create([
            'master_data_category_id' => $prescriptionCategory->id,
            'key' => 'pending',
            'value' => 'Pending',
            'label' => 'Pending',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->prescriptionDispensedStatus = MasterDataItem::create([
            'master_data_category_id' => $prescriptionCategory->id,
            'key' => 'dispensed',
            'value' => 'Dispensed',
            'label' => 'Dispensed',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $dispensingCategory = MasterDataCategory::create([
            'key' => 'dispensing-status',
            'name' => 'Dispensing Status',
            'sort_order' => 4,
            'is_active' => true,
        ]);

        $this->dispensingCompletedStatus = MasterDataItem::create([
            'master_data_category_id' => $dispensingCategory->id,
            'key' => 'completed',
            'value' => 'Completed',
            'label' => 'Completed',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $department = Department::create([
            'department_code' => 'DEP-DISP',
            'name' => 'Dispensing Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $doctorUser = User::factory()->create();

        $staff = Staff::create([
            'user_id' => $doctorUser->id,
            'full_name' => 'Dispensing Doctor',
            'employee_code' => 'EMP-DISP-1',
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-DISP-1',
            'consultation_fee' => 100,
        ]);

        $patient = Patient::create([
            'patient_code' => 'PT-DISP',
            'full_name' => 'Dispensing Patient',
        ]);

        $visit = PatientVisit::create([
            'visit_code' => 'VIS-DISP-1',
            'patient_id' => $patient->id,
            'appointment_id' => null,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'queue_number' => 1,
            'status_option_id' => $completedVisitStatus->id,
            'checked_in_at' => now(),
        ]);

        $consultation = Consultation::create([
            'consultation_code' => 'CONSULT-DISP-1',
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $doctor->id,
            'consulted_at' => now(),
            'created_by' => $doctorUser->id,
        ]);

        $this->medicine = Medicine::create([
            'medicine_code' => 'MED-DISP-1',
            'medicine_name' => 'Dispensing Medicine',
            'unit_of_measure' => 'tablet',
            'is_active' => true,
        ]);

        $this->todayBatch = $this->makeBatch('BATCH-TODAY', now()->toDateString(), 4);
        $this->earlyBatch = $this->makeBatch('BATCH-EARLY', now()->addDays(10)->toDateString(), 10);
        $this->laterBatch = $this->makeBatch('BATCH-LATER', now()->addDays(30)->toDateString(), 5);
        $this->expiredBatch = $this->makeBatch('BATCH-EXPIRED', now()->subDay()->toDateString(), 100);
        $this->emptyBatch = $this->makeBatch('BATCH-EMPTY', now()->addDays(5)->toDateString(), 0);

        $this->prescription = Prescription::create([
            'prescription_code' => 'RX-DISP-1',
            'consultation_id' => $consultation->id,
            'doctor_profile_id' => $doctor->id,
            'prescribed_at' => now(),
            'status_option_id' => $this->prescriptionPendingStatus->id,
            'created_by' => $doctorUser->id,
        ]);

        $this->prescriptionItem = PrescriptionItem::create([
            'prescription_id' => $this->prescription->id,
            'medicine_id' => $this->medicine->id,
            'dosage' => '1 tablet',
            'frequency' => 'twice daily',
            'duration_days' => 5,
            'quantity' => 10,
        ]);

        $this->dispenser = User::factory()->create();

        $this->repository = app(DispensingRepository::class);
    }

    public function test_interface_resolves_to_dispensing_repository(): void
    {
        $this->assertInstanceOf(
            DispensingRepository::class,
            app(DispensingInterface::class)
        );
    }

    public function test_find_details_loads_required_relationships(): void
    {
        $dispensing = $this->makeDispensing();

        $found = $this->repository->findDetails($dispensing->id);

        $this->assertInstanceOf(Dispensing::class, $found);
        $this->assertSame($dispensing->id, $found->id);

        $this->assertTrue($found->relationLoaded('prescription'));
        $this->assertTrue($found->prescription->relationLoaded('consultation'));
        $this->assertTrue($found->prescription->consultation->relationLoaded('patientVisit'));
        $this->assertTrue($found->prescription->consultation->patientVisit->relationLoaded('patient'));
        $this->assertTrue($found->prescription->consultation->patientVisit->relationLoaded('statusOption'));
        $this->assertTrue($found->prescription->relationLoaded('doctorProfile'));
        $this->assertTrue($found->prescription->doctorProfile->relationLoaded('staff'));
        $this->assertTrue($found->prescription->doctorProfile->staff->relationLoaded('user'));
        $this->assertTrue($found->prescription->doctorProfile->staff->relationLoaded('department'));
        $this->assertTrue($found->prescription->relationLoaded('items'));
        $this->assertTrue($found->prescription->relationLoaded('statusOption'));
        $this->assertTrue($found->relationLoaded('statusOption'));
        $this->assertTrue($found->relationLoaded('dispenser'));
        $this->assertTrue($found->relationLoaded('items'));

        $item = $found->items->first();

        $this->assertNotNull($item);
        $this->assertTrue($item->relationLoaded('prescriptionItem'));
        $this->assertTrue($item->relationLoaded('medicine'));
        $this->assertTrue($item->relationLoaded('medicineBatch'));
        $this->assertTrue($item->prescriptionItem->relationLoaded('medicine'));

        $this->assertSame($this->prescription->id, $found->prescription->id);
        $this->assertSame($this->dispenser->id, $found->dispenser->id);
        $this->assertSame($this->earlyBatch->id, $item->medicineBatch->id);
    }

    public function test_find_details_returns_null_for_unknown_dispensing(): void
    {
        $dispensing = $this->makeDispensing();

        $this->assertNull(
            $this->repository->findDetails($dispensing->id + 1000)
        );
    }

    public function test_find_by_prescription_id_returns_dispensing(): void
    {
        $dispensing = $this->makeDispensing();

        $found = $this->repository->findByPrescriptionId($this->prescription->id);

        $this->assertInstanceOf(Dispensing::class, $found);
        $this->assertSame($dispensing->id, $found->id);
    }

    public function test_find_by_prescription_id_returns_null_when_not_dispensed(): void
    {
        $this->assertNull(
            $this->repository->findByPrescriptionId($this->prescription->id)
        );
    }

    public function test_dispensing_code_exists_detects_existing_and_missing_codes(): void
    {
        $dispensing = $this->makeDispensing();

        $this->assertTrue(
            $this->repository->dispensingCodeExists($dispensing->dispensing_code)
        );
        $this->assertFalse(
            $this->repository->dispensingCodeExists('DSP-MISSING')
        );
    }

    public function test_available_batches_for_medicine_returns_non_expired_stock_in_fefo_order(): void
    {
        $batches = $this->repository->availableBatchesForMedicine($this->medicine->id);

        $this->assertSame(
            [$this->todayBatch->id, $this->earlyBatch->id, $this->laterBatch->id],
            $batches->pluck('id')->all()
        );
    }

    public function test_available_batches_for_medicine_returns_empty_for_unknown_medicine(): void
    {
        $batches = $this->repository->availableBatchesForMedicine($this->medicine->id + 1000);

        $this->assertCount(0, $batches);
    }

    public function test_lock_prescription_for_dispensing_returns_locked_prescription_with_relationships(): void
    {
        $locked = $this->repository->transaction(
            fn (): ?Prescription => $this->repository->lockPrescriptionForDispensing(
                $this->prescription->id
            )
        );

        $this->assertInstanceOf(Prescription::class, $locked);
        $this->assertSame($this->prescription->id, $locked->id);
        $this->assertTrue($locked->relationLoaded('items'));
        $this->assertTrue($locked->items->first()->relationLoaded('medicine'));
        $this->assertTrue($locked->relationLoaded('statusOption'));
    }

    public function test_lock_prescription_for_dispensing_returns_null_for_unknown_prescription(): void
    {
        $locked = $this->repository->transaction(
            fn (): ?Prescription => $this->repository->lockPrescriptionForDispensing(
                $this->prescription->id + 1000
            )
        );

        $this->assertNull($locked);
    }

    public function test_lock_batches_locks_requested_batches_in_fefo_order(): void
    {
        $batches = $this->repository->transaction(
            fn () => $this->repository->lockBatches([
                $this->laterBatch->id,
                $this->earlyBatch->id,
                $this->todayBatch->id,
            ])
        );

        $this->assertSame(
            [$this->todayBatch->id, $this->earlyBatch->id, $this->laterBatch->id],
            $batches->pluck('id')->all()
        );
    }

    public function test_lock_batches_returns_empty_collection_for_no_ids(): void
    {
        $batches = $this->repository->transaction(
            fn () => $this->repository->lockBatches([])
        );

        $this->assertCount(0, $batches);
    }

    public function test_decrement_batch_stock_updates_remaining_quantity(): void
    {
        $updated = $this->repository->decrementBatchStock($this->earlyBatch, 2.5);

        $this->assertSame($this->earlyBatch->id, $updated->id);
        $this->assertEquals(7.5, (float) $updated->quantity_remaining);
        $this->assertDatabaseHas('medicine_batches', [
            'id' => $this->earlyBatch->id,
            'quantity_remaining' => 7.5,
        ]);
    }

    public function test_create_with_items_persists_dispensing_and_items(): void
    {
        $dispensing = $this->repository->createWithItems([
            'dispensing_code' => 'DSP-TEST-1',
            'prescription_id' => $this->prescription->id,
            'dispensed_at' => now(),
            'status_option_id' => $this->dispensingCompletedStatus->id,
            'dispensed_by' => $this->dispenser->id,
            'notes' => 'Dispensed at pharmacy counter.',
        ], [
            $this->makeItemPayload($this->earlyBatch, 2),
            $this->makeItemPayload($this->laterBatch, 1),
        ]);

        $this->assertInstanceOf(Dispensing::class, $dispensing);
        $this->assertSame('DSP-TEST-1', $dispensing->dispensing_code);
        $this->assertDatabaseCount('dispensings', 1);
        $this->assertDatabaseCount('dispensing_items', 2);
        $this->assertCount(2, $dispensing->items);
        $this->assertTrue($dispensing->relationLoaded('prescription'));
        $this->assertTrue($dispensing->relationLoaded('statusOption'));
        $this->assertTrue($dispensing->relationLoaded('dispenser'));
        $this->assertTrue($dispensing->items->first()->relationLoaded('medicine'));
        $this->assertTrue($dispensing->items->first()->relationLoaded('medicineBatch'));
    }

    public function test_create_with_items_rolls_back_when_item_persistence_fails(): void
    {
        try {
            $this->repository->createWithItems([
                'dispensing_code' => 'DSP-ROLLBACK',
                'prescription_id' => $this->prescription->id,
                'dispensed_at' => now(),
                'status_option_id' => $this->dispensingCompletedStatus->id,
                'dispensed_by' => $this->dispenser->id,
            ], [
                ['medicine_id' => $this->medicine->id],
            ]);

            $this->fail('Expected the invalid item payload to fail.');
        } catch (QueryException) {
            // Expected: the missing required columns violate the schema.
        }

        $this->assertDatabaseCount('dispensings', 0);
        $this->assertDatabaseCount('dispensing_items', 0);
    }

    public function test_update_prescription_status_persists_the_new_status(): void
    {
        $updated = $this->repository->updatePrescriptionStatus(
            $this->prescription,
            $this->prescriptionDispensedStatus->id
        );

        $this->assertSame(
            $this->prescriptionDispensedStatus->id,
            (int) $updated->status_option_id
        );
        $this->assertTrue($updated->relationLoaded('statusOption'));
        $this->assertSame('dispensed', $updated->statusOption->key);

        $this->assertDatabaseHas('prescriptions', [
            'id' => $this->prescription->id,
            'status_option_id' => $this->prescriptionDispensedStatus->id,
        ]);
    }

    private function makeBatch(
        string $batchNumber,
        string $expiryDate,
        float $quantityRemaining
    ): MedicineBatch {
        return MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => $batchNumber,
            'expiry_date' => $expiryDate,
            'purchase_price' => 3,
            'selling_price' => 5,
            'quantity_received' => $quantityRemaining,
            'quantity_remaining' => $quantityRemaining,
        ]);
    }

    private function makeDispensing(): Dispensing
    {
        $dispensing = Dispensing::create([
            'dispensing_code' => 'DSP-'.str()->upper(str()->random(8)),
            'prescription_id' => $this->prescription->id,
            'dispensed_at' => now(),
            'status_option_id' => $this->dispensingCompletedStatus->id,
            'dispensed_by' => $this->dispenser->id,
        ]);

        $dispensing->items()->create($this->makeItemPayload($this->earlyBatch, 1));

        return $dispensing;
    }

    /**
     * @return array<string, mixed>
     */
    private function makeItemPayload(MedicineBatch $batch, float $quantity): array
    {
        return [
            'prescription_item_id' => $this->prescriptionItem->id,
            'medicine_id' => $this->medicine->id,
            'medicine_batch_id' => $batch->id,
            'quantity_dispensed' => $quantity,
            'unit_price' => 5,
            'subtotal' => $quantity * 5,
            'instructions' => 'Take after meals.',
        ];
    }
}
