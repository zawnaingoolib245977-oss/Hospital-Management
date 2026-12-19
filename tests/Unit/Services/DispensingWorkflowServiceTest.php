<?php

namespace Tests\Unit\Services;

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
use App\Models\Staff;
use App\Models\User;
use App\Repositories\DispensingRepository;
use App\Services\Dispensing\DispensingWorkflowService;
use App\Services\DispensingStatusResolver;
use App\Services\PrescriptionStatusResolver;
use App\Services\VisitStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DispensingWorkflowServiceTest extends TestCase
{
    use RefreshDatabase;

    private DispensingWorkflowService $service;

    private User $dispenser;

    private Consultation $consultation;

    private DoctorProfile $doctor;

    private User $doctorUser;

    private Medicine $medicine;

    private Medicine $secondMedicine;

    /** @var array<string, MasterDataItem> */
    private array $prescriptionStatuses = [];

    /** @var array<string, MasterDataItem> */
    private array $dispensingStatuses = [];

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
            'key' => VisitStatusResolver::CATEGORY_KEY,
            'name' => 'Visit Status',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        foreach (VisitStatusResolver::REQUIRED_KEYS as $index => $key) {
            MasterDataItem::create([
                'master_data_category_id' => $visitCategory->id,
                'key' => $key,
                'value' => ucfirst(str_replace('_', ' ', $key)),
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }

        $prescriptionCategory = MasterDataCategory::create([
            'key' => PrescriptionStatusResolver::CATEGORY_KEY,
            'name' => 'Prescription Status',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        foreach ([
            PrescriptionStatusResolver::PENDING_KEY,
            PrescriptionStatusResolver::DISPENSED_KEY,
            PrescriptionStatusResolver::CANCELLED_KEY,
        ] as $index => $key) {
            $this->prescriptionStatuses[$key] = MasterDataItem::create([
                'master_data_category_id' => $prescriptionCategory->id,
                'key' => $key,
                'value' => ucfirst($key),
                'label' => ucfirst($key),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }

        $dispensingCategory = MasterDataCategory::create([
            'key' => DispensingStatusResolver::CATEGORY_KEY,
            'name' => 'Dispensing Status',
            'sort_order' => 4,
            'is_active' => true,
        ]);

        foreach ([
            DispensingStatusResolver::COMPLETED_KEY,
            DispensingStatusResolver::CANCELLED_KEY,
        ] as $index => $key) {
            $this->dispensingStatuses[$key] = MasterDataItem::create([
                'master_data_category_id' => $dispensingCategory->id,
                'key' => $key,
                'value' => ucfirst($key),
                'label' => ucfirst($key),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }

        $department = Department::create([
            'department_code' => 'DEP-DISPENSING-WORKFLOW',
            'name' => 'Dispensing Workflow Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $this->doctorUser = User::factory()->create();

        $staff = Staff::create([
            'user_id' => $this->doctorUser->id,
            'full_name' => $this->doctorUser->name,
            'employee_code' => 'EMP-DISPENSING-WORKFLOW',
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-DISPENSING-WORKFLOW',
            'consultation_fee' => 100,
        ]);

        $patient = Patient::create([
            'patient_code' => 'PT-DISPENSING-WORKFLOW',
            'full_name' => 'Dispensing Workflow Patient',
        ]);

        $visit = PatientVisit::create([
            'visit_code' => 'VIS-DISPENSING-WORKFLOW',
            'patient_id' => $patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'visit_date' => now()->toDateString(),
            'queue_number' => 1,
            'status_option_id' => MasterDataItem::query()
                ->where('master_data_category_id', $visitCategory->id)
                ->where('key', VisitStatusResolver::COMPLETED_KEY)
                ->firstOrFail()
                ->id,
            'checked_in_at' => now(),
        ]);

        $this->consultation = Consultation::create([
            'consultation_code' => 'CON-DISPENSING-WORKFLOW',
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $this->doctor->id,
            'consulted_at' => now(),
            'created_by' => $this->doctorUser->id,
        ]);

        $this->medicine = Medicine::create([
            'medicine_code' => 'MED-DISPENSING-1',
            'medicine_name' => 'Paracetamol',
            'unit_of_measure' => 'tablet',
            'reorder_level' => 0,
            'is_active' => true,
        ]);

        $this->secondMedicine = Medicine::create([
            'medicine_code' => 'MED-DISPENSING-2',
            'medicine_name' => 'Amoxicillin',
            'unit_of_measure' => 'capsule',
            'reorder_level' => 0,
            'is_active' => true,
        ]);

        $this->dispenser = User::factory()->create();

        $this->service = app(DispensingWorkflowService::class);
    }

    public function test_dispenses_full_quantity_across_earliest_batches_with_batch_prices(): void
    {
        $prescription = $this->makePrescription($this->pendingStatus(), [
            $this->itemPayload($this->medicine, 10, 'Take after meals.'),
        ]);

        $earlyBatch = $this->makeBatch($this->medicine, 'BATCH-EARLY', now()->addDays(5)->toDateString(), 4, 5);
        $laterBatch = $this->makeBatch($this->medicine, 'BATCH-LATER', now()->addDays(10)->toDateString(), 10, 7.5);
        $expiredBatch = $this->makeBatch($this->medicine, 'BATCH-EXPIRED', now()->subDay()->toDateString(), 100, 1);
        $emptyBatch = $this->makeBatch($this->medicine, 'BATCH-EMPTY', now()->addDay()->toDateString(), 0, 2);

        $result = $this->service->dispense($prescription, $this->dispenser, 'Dispensed at the counter.');

        $this->assertTrue($result->successful);
        $this->assertNotNull($result->dispensing);
        $this->assertMatchesRegularExpression('/^DSP-[A-Z0-9]{10}$/', $result->dispensing->dispensing_code);
        $this->assertSame($prescription->id, (int) $result->dispensing->prescription_id);
        $this->assertSame($this->dispenser->id, (int) $result->dispensing->dispensed_by);
        $this->assertSame('Dispensed at the counter.', $result->dispensing->notes);
        $this->assertSame(
            $this->dispensingStatuses[DispensingStatusResolver::COMPLETED_KEY]->id,
            (int) $result->dispensing->status_option_id
        );
        $this->assertSame('completed', $result->dispensing->statusOption->key);

        $this->assertCount(2, $result->dispensing->items);
        $this->assertSame(
            [$earlyBatch->id, $laterBatch->id],
            $result->dispensing->items->pluck('medicine_batch_id')->map(fn ($id): int => (int) $id)->all()
        );

        $firstItem = $result->dispensing->items->firstWhere('medicine_batch_id', $earlyBatch->id);
        $secondItem = $result->dispensing->items->firstWhere('medicine_batch_id', $laterBatch->id);

        $this->assertEquals(4, (float) $firstItem->quantity_dispensed);
        $this->assertEquals(5, (float) $firstItem->unit_price);
        $this->assertEquals(20, (float) $firstItem->subtotal);
        $this->assertSame('Take after meals.', $firstItem->instructions);

        $this->assertEquals(6, (float) $secondItem->quantity_dispensed);
        $this->assertEquals(7.5, (float) $secondItem->unit_price);
        $this->assertEquals(45, (float) $secondItem->subtotal);

        $this->assertDatabaseHas('dispensings', [
            'id' => $result->dispensing->id,
            'prescription_id' => $prescription->id,
            'status_option_id' => $this->dispensingStatuses[DispensingStatusResolver::COMPLETED_KEY]->id,
            'dispensed_by' => $this->dispenser->id,
        ]);
        $this->assertDatabaseCount('dispensing_items', 2);

        $this->assertEquals(0, (float) $earlyBatch->refresh()->quantity_remaining);
        $this->assertEquals(4, (float) $laterBatch->refresh()->quantity_remaining);
        $this->assertEquals(100, (float) $expiredBatch->refresh()->quantity_remaining);
        $this->assertEquals(0, (float) $emptyBatch->refresh()->quantity_remaining);

        $this->assertDatabaseHas('prescriptions', [
            'id' => $prescription->id,
            'status_option_id' => $this->prescriptionStatuses[PrescriptionStatusResolver::DISPENSED_KEY]->id,
        ]);
        $this->assertSame('dispensed', $result->dispensing->prescription->statusOption->key);
    }

    public function test_non_pending_prescription_is_rejected_without_changing_stock(): void
    {
        $prescription = $this->makePrescription($this->cancelledStatus(), [
            $this->itemPayload($this->medicine, 5),
        ]);
        $batch = $this->makeBatch($this->medicine, 'BATCH-CANCELLED', now()->addDays(5)->toDateString(), 10);

        $result = $this->service->dispense($prescription, $this->dispenser);

        $this->assertFalse($result->successful);
        $this->assertSame('prescription_not_pending', $result->reasonCode);
        $this->assertDatabaseCount('dispensings', 0);
        $this->assertEquals(10, (float) $batch->refresh()->quantity_remaining);
        $this->assertDatabaseHas('prescriptions', [
            'id' => $prescription->id,
            'status_option_id' => $this->cancelledStatus()->id,
        ]);
    }

    public function test_second_dispensing_for_the_same_prescription_is_rejected(): void
    {
        $prescription = $this->makePrescription($this->pendingStatus(), [
            $this->itemPayload($this->medicine, 5),
        ]);

        Dispensing::create([
            'dispensing_code' => 'DSP-EXISTING',
            'prescription_id' => $prescription->id,
            'dispensed_at' => now(),
            'status_option_id' => $this->dispensingStatuses[DispensingStatusResolver::COMPLETED_KEY]->id,
            'dispensed_by' => $this->dispenser->id,
        ]);

        $batch = $this->makeBatch($this->medicine, 'BATCH-DUPLICATE', now()->addDays(5)->toDateString(), 10);

        $result = $this->service->dispense($prescription, $this->dispenser);

        $this->assertFalse($result->successful);
        $this->assertSame('already_dispensed', $result->reasonCode);
        $this->assertDatabaseCount('dispensings', 1);
        $this->assertEquals(10, (float) $batch->refresh()->quantity_remaining);
        $this->assertDatabaseHas('prescriptions', [
            'id' => $prescription->id,
            'status_option_id' => $this->pendingStatus()->id,
        ]);
    }

    public function test_insufficient_total_stock_fails_without_partial_dispensing(): void
    {
        $prescription = $this->makePrescription($this->pendingStatus(), [
            $this->itemPayload($this->medicine, 10),
        ]);
        $batch = $this->makeBatch($this->medicine, 'BATCH-SHORT', now()->addDays(5)->toDateString(), 3);
        $expiredBatch = $this->makeBatch($this->medicine, 'BATCH-EXPIRED-SHORT', now()->subDay()->toDateString(), 100);

        $result = $this->service->dispense($prescription, $this->dispenser);

        $this->assertFalse($result->successful);
        $this->assertSame('insufficient_stock', $result->reasonCode);
        $this->assertDatabaseCount('dispensings', 0);
        $this->assertDatabaseCount('dispensing_items', 0);
        $this->assertEquals(3, (float) $batch->refresh()->quantity_remaining);
        $this->assertEquals(100, (float) $expiredBatch->refresh()->quantity_remaining);
        $this->assertDatabaseHas('prescriptions', [
            'id' => $prescription->id,
            'status_option_id' => $this->pendingStatus()->id,
        ]);
    }

    public function test_expired_batches_are_not_dispensed_or_deducted(): void
    {
        $prescription = $this->makePrescription($this->pendingStatus(), [
            $this->itemPayload($this->medicine, 5),
        ]);
        $expiredBatch = $this->makeBatch(
            $this->medicine,
            'BATCH-ONLY-EXPIRED',
            now()->subDay()->toDateString(),
            10,
        );

        $result = $this->service->dispense($prescription, $this->dispenser);

        $this->assertFalse($result->successful);
        $this->assertSame('insufficient_stock', $result->reasonCode);
        $this->assertDatabaseCount('dispensings', 0);
        $this->assertDatabaseCount('dispensing_items', 0);
        $this->assertEquals(10, (float) $expiredBatch->refresh()->quantity_remaining);
        $this->assertDatabaseHas('prescriptions', [
            'id' => $prescription->id,
            'status_option_id' => $this->pendingStatus()->id,
        ]);
    }

    public function test_database_failure_rolls_back_stock_dispensing_records_and_prescription_status(): void
    {
        $prescription = $this->makePrescription($this->pendingStatus(), [
            $this->itemPayload($this->medicine, 5),
        ]);
        $batch = $this->makeBatch(
            $this->medicine,
            'BATCH-ROLLBACK',
            now()->addDays(5)->toDateString(),
            10,
        );

        $failingRepository = new class extends DispensingRepository
        {
            public function createWithItems(array $attributes, array $items): Dispensing
            {
                throw new RuntimeException('Simulated dispensing record insert failure.');
            }
        };
        $service = new DispensingWorkflowService(
            $failingRepository,
            app(PrescriptionStatusResolver::class),
            app(DispensingStatusResolver::class),
        );

        try {
            $service->dispense($prescription, $this->dispenser);
            $this->fail('Expected simulated dispensing persistence failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated dispensing record insert failure.', $exception->getMessage());
        }

        $this->assertDatabaseCount('dispensings', 0);
        $this->assertDatabaseCount('dispensing_items', 0);
        $this->assertEquals(10, (float) $batch->refresh()->quantity_remaining);
        $this->assertDatabaseHas('prescriptions', [
            'id' => $prescription->id,
            'status_option_id' => $this->pendingStatus()->id,
        ]);
    }

    public function test_multiple_prescription_items_are_allocated_from_their_own_medicine_stock(): void
    {
        $prescription = $this->makePrescription($this->pendingStatus(), [
            $this->itemPayload($this->medicine, 5),
            $this->itemPayload($this->secondMedicine, 3),
        ]);

        $firstEarly = $this->makeBatch($this->medicine, 'BATCH-FIRST-EARLY', now()->addDays(2)->toDateString(), 2, 4);
        $firstLater = $this->makeBatch($this->medicine, 'BATCH-FIRST-LATER', now()->addDays(6)->toDateString(), 8, 6);
        $secondBatch = $this->makeBatch($this->secondMedicine, 'BATCH-SECOND', now()->addDays(4)->toDateString(), 10, 9);

        $result = $this->service->dispense($prescription, $this->dispenser);

        $this->assertTrue($result->successful);
        $this->assertCount(3, $result->dispensing->items);

        $this->assertEquals(0, (float) $firstEarly->refresh()->quantity_remaining);
        $this->assertEquals(5, (float) $firstLater->refresh()->quantity_remaining);
        $this->assertEquals(7, (float) $secondBatch->refresh()->quantity_remaining);

        $this->assertDatabaseHas('dispensing_items', [
            'dispensing_id' => $result->dispensing->id,
            'medicine_id' => $this->medicine->id,
            'medicine_batch_id' => $firstEarly->id,
            'quantity_dispensed' => 2,
            'unit_price' => 4,
            'subtotal' => 8,
        ]);
        $this->assertDatabaseHas('dispensing_items', [
            'dispensing_id' => $result->dispensing->id,
            'medicine_id' => $this->medicine->id,
            'medicine_batch_id' => $firstLater->id,
            'quantity_dispensed' => 3,
            'unit_price' => 6,
            'subtotal' => 18,
        ]);
        $this->assertDatabaseHas('dispensing_items', [
            'dispensing_id' => $result->dispensing->id,
            'medicine_id' => $this->secondMedicine->id,
            'medicine_batch_id' => $secondBatch->id,
            'quantity_dispensed' => 3,
            'unit_price' => 9,
            'subtotal' => 27,
        ]);
    }

    public function test_prescription_without_items_is_rejected(): void
    {
        $prescription = $this->makePrescription($this->pendingStatus(), []);

        $result = $this->service->dispense($prescription, $this->dispenser);

        $this->assertFalse($result->successful);
        $this->assertSame('no_items', $result->reasonCode);
        $this->assertDatabaseCount('dispensings', 0);
    }

    public function test_missing_prescription_is_rejected(): void
    {
        $prescription = new Prescription;
        $prescription->id = 999999;

        $result = $this->service->dispense($prescription, $this->dispenser);

        $this->assertFalse($result->successful);
        $this->assertSame('prescription_not_found', $result->reasonCode);
        $this->assertDatabaseCount('dispensings', 0);
    }

    public function test_unauthenticated_dispenser_is_rejected(): void
    {
        $prescription = $this->makePrescription($this->pendingStatus(), [
            $this->itemPayload($this->medicine, 5),
        ]);

        $result = $this->service->dispense($prescription);

        $this->assertFalse($result->successful);
        $this->assertSame('unauthenticated', $result->reasonCode);
        $this->assertDatabaseCount('dispensings', 0);
    }

    private function pendingStatus(): MasterDataItem
    {
        return $this->prescriptionStatuses[PrescriptionStatusResolver::PENDING_KEY];
    }

    private function cancelledStatus(): MasterDataItem
    {
        return $this->prescriptionStatuses[PrescriptionStatusResolver::CANCELLED_KEY];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function makePrescription(MasterDataItem $status, array $items): Prescription
    {
        $prescription = Prescription::create([
            'prescription_code' => 'RX-DISPENSING-'.strtoupper(str()->random(8)),
            'consultation_id' => $this->consultation->id,
            'doctor_profile_id' => $this->doctor->id,
            'prescribed_at' => now(),
            'status_option_id' => $status->id,
            'created_by' => $this->doctorUser->id,
        ]);

        foreach ($items as $item) {
            $prescription->items()->create($item);
        }

        return $prescription;
    }

    /**
     * @return array<string, mixed>
     */
    private function itemPayload(Medicine $medicine, float $quantity, ?string $instructions = null): array
    {
        return [
            'medicine_id' => $medicine->id,
            'dosage' => '1 unit',
            'frequency' => 'Twice daily',
            'duration_days' => 5,
            'quantity' => $quantity,
            'instructions' => $instructions,
        ];
    }

    private function makeBatch(
        Medicine $medicine,
        string $batchNumber,
        string $expiryDate,
        float $quantity,
        float $sellingPrice = 5
    ): MedicineBatch {
        return MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_number' => $batchNumber,
            'expiry_date' => $expiryDate,
            'purchase_price' => 3,
            'selling_price' => $sellingPrice,
            'quantity_received' => $quantity,
            'quantity_remaining' => $quantity,
        ]);
    }
}
