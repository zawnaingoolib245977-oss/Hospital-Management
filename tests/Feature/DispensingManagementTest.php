<?php

namespace Tests\Feature;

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
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\DispensingStatusResolver;
use App\Services\PrescriptionStatusResolver;
use App\Services\VisitStatusResolver;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DispensingManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $pharmacist;

    private User $dispensingViewer;

    private User $prescriptionUser;

    private string $pharmacistSlug;

    private string $dispensingViewerSlug;

    private string $prescriptionUserSlug;

    private Prescription $prescription;

    private Medicine $medicine;

    private MedicineBatch $batch;

    private MasterDataItem $dispensingCompletedStatus;

    private MasterDataItem $dispensingCancelledStatus;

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

        $pendingPrescriptionStatus = MasterDataItem::create([
            'master_data_category_id' => $prescriptionCategory->id,
            'key' => PrescriptionStatusResolver::PENDING_KEY,
            'value' => 'Pending',
            'label' => 'Pending',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->prescriptionDispensedStatus = MasterDataItem::create([
            'master_data_category_id' => $prescriptionCategory->id,
            'key' => PrescriptionStatusResolver::DISPENSED_KEY,
            'value' => 'Dispensed',
            'label' => 'Dispensed',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $dispensingCategory = MasterDataCategory::create([
            'key' => DispensingStatusResolver::CATEGORY_KEY,
            'name' => 'Dispensing Status',
            'sort_order' => 4,
            'is_active' => true,
        ]);

        $this->dispensingCompletedStatus = MasterDataItem::create([
            'master_data_category_id' => $dispensingCategory->id,
            'key' => DispensingStatusResolver::COMPLETED_KEY,
            'value' => 'Completed',
            'label' => 'Completed',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->dispensingCancelledStatus = MasterDataItem::create([
            'master_data_category_id' => $dispensingCategory->id,
            'key' => DispensingStatusResolver::CANCELLED_KEY,
            'value' => 'Cancelled',
            'label' => 'Cancelled',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $department = Department::create([
            'department_code' => 'DEP-DISPENSING-HTTP',
            'name' => 'Dispensing HTTP Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $doctorUser = User::factory()->create();

        $staff = Staff::create([
            'user_id' => $doctorUser->id,
            'full_name' => $doctorUser->name,
            'employee_code' => 'EMP-DISPENSING-HTTP',
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-DISPENSING-HTTP',
            'consultation_fee' => 100,
        ]);

        $patient = Patient::create([
            'patient_code' => 'PT-DISPENSING-HTTP',
            'full_name' => 'Dispensing HTTP Patient',
        ]);

        $completedVisitStatus = MasterDataItem::query()
            ->where('master_data_category_id', $visitCategory->id)
            ->where('key', VisitStatusResolver::COMPLETED_KEY)
            ->firstOrFail();

        $visit = PatientVisit::create([
            'visit_code' => 'VIS-DISPENSING-HTTP',
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'queue_number' => 1,
            'status_option_id' => $completedVisitStatus->id,
            'checked_in_at' => now(),
        ]);

        $consultation = Consultation::create([
            'consultation_code' => 'CON-DISPENSING-HTTP',
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $doctor->id,
            'consulted_at' => now(),
            'created_by' => $doctorUser->id,
        ]);

        $this->medicine = Medicine::create([
            'medicine_code' => 'MED-DISPENSING-HTTP',
            'medicine_name' => 'Paracetamol',
            'unit_of_measure' => 'tablet',
            'reorder_level' => 0,
            'is_active' => true,
        ]);

        $this->batch = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-DISPENSING-HTTP',
            'expiry_date' => now()->addDays(10)->toDateString(),
            'purchase_price' => 3,
            'selling_price' => 5,
            'quantity_received' => 20,
            'quantity_remaining' => 20,
        ]);

        $this->prescription = Prescription::create([
            'prescription_code' => 'RX-DISPENSING-HTTP',
            'consultation_id' => $consultation->id,
            'doctor_profile_id' => $doctor->id,
            'prescribed_at' => now(),
            'status_option_id' => $pendingPrescriptionStatus->id,
            'created_by' => $doctorUser->id,
        ]);

        $this->prescription->items()->create([
            'medicine_id' => $this->medicine->id,
            'dosage' => '1 tablet',
            'frequency' => 'Twice daily',
            'duration_days' => 5,
            'quantity' => 10,
            'instructions' => 'After meals',
        ]);

        $pharmacistRole = $this->makeRole('Pharmacist', [
            'dispensings.view',
            'prescriptions.dispense',
        ]);
        $viewerRole = $this->makeRole('Dispensing Viewer', ['dispensings.view']);
        $prescriptionRole = $this->makeRole('Prescription User', ['prescriptions.view']);

        $this->pharmacist = User::factory()->create();
        $this->pharmacist->assignRole($pharmacistRole);

        $this->dispensingViewer = User::factory()->create();
        $this->dispensingViewer->assignRole($viewerRole);

        $this->prescriptionUser = User::factory()->create();
        $this->prescriptionUser->assignRole($prescriptionRole);

        $this->pharmacistSlug = AdminDashboardAccess::slugFor($pharmacistRole);
        $this->dispensingViewerSlug = AdminDashboardAccess::slugFor($viewerRole);
        $this->prescriptionUserSlug = AdminDashboardAccess::slugFor($prescriptionRole);
    }

    public function test_pharmacist_can_dispense_a_pending_prescription(): void
    {
        $response = $this->actingAs($this->pharmacist)
            ->post($this->storeUrl(), [
                'notes' => 'Dispensed at the pharmacy counter.',
            ]);

        $dispensing = Dispensing::query()->firstOrFail();

        $response
            ->assertRedirect(route('role.dispensings.show', [
                'roleSlug' => $this->pharmacistSlug,
                'dispensing' => $dispensing->id,
            ]))
            ->assertSessionHas('success');

        $this->assertMatchesRegularExpression('/^DSP-[A-Z0-9]{10}$/', $dispensing->dispensing_code);
        $this->assertSame($this->prescription->id, (int) $dispensing->prescription_id);
        $this->assertSame($this->pharmacist->id, (int) $dispensing->dispensed_by);
        $this->assertSame($this->dispensingCompletedStatus->id, (int) $dispensing->status_option_id);
        $this->assertSame('Dispensed at the pharmacy counter.', $dispensing->notes);

        $this->assertDatabaseHas('prescriptions', [
            'id' => $this->prescription->id,
            'status_option_id' => $this->prescriptionDispensedStatus->id,
        ]);
        $this->assertDatabaseHas('dispensing_items', [
            'dispensing_id' => $dispensing->id,
            'medicine_id' => $this->medicine->id,
            'medicine_batch_id' => $this->batch->id,
            'quantity_dispensed' => 10,
            'unit_price' => 5,
            'subtotal' => 50,
        ]);
        $this->assertEquals(10, (float) $this->batch->refresh()->quantity_remaining);
    }

    public function test_client_supplied_stock_batch_price_subtotal_and_status_are_ignored(): void
    {
        $this->actingAs($this->pharmacist)
            ->post($this->storeUrl(), [
                'notes' => 'Use server calculations.',
                'dispensing_code' => 'DSP-CLIENT',
                'status_option_id' => $this->dispensingCancelledStatus->id,
                'dispensing_status' => 'cancelled',
                'quantity_dispensed' => 999,
                'unit_price' => 0.01,
                'subtotal' => 0.01,
                'medicine_batch_id' => 999999,
                'items' => [
                    [
                        'medicine_batch_id' => 999999,
                        'quantity_dispensed' => 999,
                        'unit_price' => 0.01,
                        'subtotal' => 0.01,
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $dispensing = Dispensing::query()->firstOrFail();
        $item = $dispensing->items()->firstOrFail();

        $this->assertNotSame('DSP-CLIENT', $dispensing->dispensing_code);
        $this->assertSame($this->dispensingCompletedStatus->id, (int) $dispensing->status_option_id);
        $this->assertSame($this->batch->id, (int) $item->medicine_batch_id);
        $this->assertEquals(10, (float) $item->quantity_dispensed);
        $this->assertEquals(5, (float) $item->unit_price);
        $this->assertEquals(50, (float) $item->subtotal);
        $this->assertEquals(10, (float) $this->batch->refresh()->quantity_remaining);
    }

    public function test_user_with_dispensings_view_can_list_and_view_records(): void
    {
        $dispensing = $this->dispenseAsPharmacist();

        $this->actingAs($this->dispensingViewer)
            ->get(route('role.dispensings.index', ['roleSlug' => $this->dispensingViewerSlug]))
            ->assertOk()
            ->assertJsonPath('data.0.id', $dispensing->id)
            ->assertJsonPath('data.0.dispensing_code', $dispensing->dispensing_code);

        $this->actingAs($this->dispensingViewer)
            ->get(route('role.dispensings.show', [
                'roleSlug' => $this->dispensingViewerSlug,
                'dispensing' => $dispensing->id,
            ]))
            ->assertOk()
            ->assertJsonPath('data.id', $dispensing->id)
            ->assertJsonPath('data.dispensing_code', $dispensing->dispensing_code)
            ->assertJsonPath('data.items.0.quantity_dispensed', '10.000');
    }

    public function test_user_without_dispense_permission_cannot_dispense(): void
    {
        $this->actingAs($this->dispensingViewer)
            ->post($this->storeUrlFor($this->dispensingViewerSlug), [
                'notes' => 'No permission.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('dispensings', 0);
        $this->assertEquals(20, (float) $this->batch->refresh()->quantity_remaining);
    }

    public function test_user_without_dispensings_view_permission_cannot_list_or_view_dispensings(): void
    {
        $dispensing = $this->dispenseAsPharmacist();

        $this->actingAs($this->prescriptionUser)
            ->get(route('role.dispensings.index', ['roleSlug' => $this->prescriptionUserSlug]))
            ->assertForbidden();

        $this->actingAs($this->prescriptionUser)
            ->get(route('role.dispensings.show', [
                'roleSlug' => $this->prescriptionUserSlug,
                'dispensing' => $dispensing->id,
            ]))
            ->assertForbidden();
    }

    public function test_notes_are_validated_before_dispensing(): void
    {
        $this->actingAs($this->pharmacist)
            ->from('/')
            ->post($this->storeUrl(), [
                'notes' => str_repeat('a', 5001),
            ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('notes');

        $this->assertDatabaseCount('dispensings', 0);
        $this->assertEquals(20, (float) $this->batch->refresh()->quantity_remaining);
    }

    public function test_workflow_failure_is_returned_as_a_validation_style_error(): void
    {
        $this->batch->update(['quantity_remaining' => 3]);

        $this->actingAs($this->pharmacist)
            ->from('/')
            ->post($this->storeUrl())
            ->assertRedirect('/')
            ->assertSessionHas('error', 'Available stock is insufficient to dispense the full prescribed quantity.');

        $this->assertDatabaseCount('dispensings', 0);
        $this->assertEquals(3, (float) $this->batch->refresh()->quantity_remaining);
        $this->assertDatabaseHas('prescriptions', [
            'id' => $this->prescription->id,
            'status_option_id' => $this->prescription->status_option_id,
        ]);
    }

    public function test_a_prescription_cannot_be_dispensed_twice(): void
    {
        $dispensing = $this->dispenseAsPharmacist();

        $this->actingAs($this->pharmacist)
            ->from('/')
            ->post($this->storeUrl())
            ->assertRedirect('/')
            ->assertSessionHas('error', 'A dispensing already exists for this prescription.');

        $this->assertDatabaseCount('dispensings', 1);
        $this->assertDatabaseCount('dispensing_items', 1);
        $this->assertDatabaseHas('dispensings', [
            'id' => $dispensing->id,
            'dispensing_code' => $dispensing->dispensing_code,
        ]);
        $this->assertEquals(10, (float) $this->batch->refresh()->quantity_remaining);
    }

    public function test_workflow_failure_returns_json_reason_for_json_requests(): void
    {
        $this->batch->update(['quantity_remaining' => 3]);

        $this->actingAs($this->pharmacist)
            ->postJson($this->storeUrl(), ['notes' => 'Too much to dispense.'])
            ->assertStatus(422)
            ->assertJsonPath('reason_code', 'insufficient_stock')
            ->assertJsonPath(
                'message',
                'Available stock is insufficient to dispense the full prescribed quantity.'
            );

        $this->assertDatabaseCount('dispensings', 0);
        $this->assertEquals(3, (float) $this->batch->refresh()->quantity_remaining);
    }

    private function dispenseAsPharmacist(): Dispensing
    {
        $this->actingAs($this->pharmacist)
            ->post($this->storeUrl())
            ->assertRedirect()
            ->assertSessionHas('success');

        return Dispensing::query()->firstOrFail();
    }

    private function storeUrl(): string
    {
        return $this->storeUrlFor($this->pharmacistSlug);
    }

    private function storeUrlFor(string $roleSlug): string
    {
        return route('role.dispensings.store', [
            'roleSlug' => $roleSlug,
            'prescription' => $this->prescription->id,
        ]);
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function makeRole(string $name, array $permissions): Role
    {
        $role = Role::firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);

        foreach ($permissions as $permissionName) {
            $role->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        return $role;
    }
}
