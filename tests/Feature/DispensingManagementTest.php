<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\Department;
use App\Models\Dispensing;
use App\Models\DoctorProfile;
use App\Models\Invoice;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\InAppAlert;
use App\Services\DispensingStatusResolver;
use App\Services\PrescriptionStatusResolver;
use App\Services\VisitStatusResolver;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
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
            'dashboard.view',
            'dispensings.view',
            'prescriptions.view',
            'prescriptions.create',
            'prescriptions.dispense',
            'medicines.view',
            'medicines.manage',
            'medicines.expiry.view',
        ]);
        $viewerRole = $this->makeRole('Dispensing Viewer', ['dispensings.view']);
        $prescriptionRole = $this->makeRole('Prescription User', ['prescriptions.view']);

        $this->pharmacist = User::factory()->create(['email_verified_at' => now()]);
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
        $this->createInvoiceForVisit($this->prescription->consultation->patientVisit);
        $doctor = $this->prescription->doctorProfile->staff->user;
        $doctor->assignRole($this->makeRole('Doctor', ['prescriptions.view']));
        $this->actingAs($this->pharmacist)
            ->get(route('role.prescriptions.show', [
                'roleSlug' => $this->pharmacistSlug,
                'prescription' => $this->prescription->id,
            ]))
            ->assertOk()
            ->assertSeeText('Prescription')
            ->assertSeeText('Dispensing History')
            ->assertDontSeeText('Prescription Recording')
            ->assertSee('Dispense Prescription')
            ->assertSee($this->storeUrl(), false);

        $response = $this->actingAs($this->pharmacist)
            ->post($this->storeUrl(), [
                'notes' => 'Dispensed at the pharmacy counter.',
            ]);

        $dispensing = Dispensing::query()->firstOrFail();

        $prescriptionUrl = route('role.prescriptions.show', [
                'roleSlug' => $this->pharmacistSlug,
                'prescription' => $this->prescription->id,
            ]);

        $response
            ->assertRedirect($prescriptionUrl)
            ->assertSessionHas('success', 'Prescription dispensed successfully.');

        $this->actingAs($this->pharmacist)
            ->get($prescriptionUrl)
            ->assertOk()
            ->assertSee('Prescription dispensed successfully.')
            ->assertSee('Dispensed')
            ->assertDontSee('Dispense Prescription');

        $this->assertMatchesRegularExpression('/^DSP-[A-Z0-9]{10}$/', $dispensing->dispensing_code);
        $this->assertSame($this->prescription->id, (int) $dispensing->prescription_id);
        $this->assertSame($this->pharmacist->id, (int) $dispensing->dispensed_by);
        $this->assertSame($this->dispensingCompletedStatus->id, (int) $dispensing->status_option_id);
        $this->assertSame('Dispensed at the pharmacy counter.', $dispensing->notes);
        $doctorAlert = $doctor->notifications()->where('type', InAppAlert::class)->firstOrFail();
        $this->assertSame('dispensing:'.$dispensing->id.':completed', $doctorAlert->data['event_key']);
        $this->assertSame('Prescription dispensed', $doctorAlert->data['title']);
        $this->assertStringContainsString($this->prescription->prescription_code, $doctorAlert->data['message']);
        $this->assertStringContainsString('Dispensing HTTP Patient', $doctorAlert->data['message']);
        $this->assertSame('/doctor/prescriptions/'.$this->prescription->id, $doctorAlert->data['action_url']);
        $this->assertSame(0, $this->pharmacist->notifications()->where('type', InAppAlert::class)->count());
        $this->actingAs($doctor)->get($doctorAlert->data['action_url'])->assertOk();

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

    public function test_dashboard_low_stock_count_uses_updated_batch_quantity_after_dispensing(): void
    {
        $this->createInvoiceForVisit($this->prescription->consultation->patientVisit);
        $this->medicine->update(['reorder_level' => 15]);

        $response = $this->actingAs($this->pharmacist)
            ->post($this->storeUrl());
        $response->assertRedirect();
        $this->assertEquals(10, (float) $this->batch->refresh()->quantity_remaining);

        $this->actingAs($this->pharmacist)
            ->get(route('role.dashboard', ['roleSlug' => $this->pharmacistSlug]))
            ->assertOk()
            ->assertSeeTextInOrder(['Low Stock Medicines', '1']);
    }

    public function test_doctor_alert_and_stock_changes_roll_back_with_failed_outer_transaction(): void
    {
        $this->createInvoiceForVisit($this->prescription->consultation->patientVisit);
        $doctor = $this->prescription->doctorProfile->staff->user;
        $doctor->assignRole($this->makeRole('Doctor', ['prescriptions.view']));
        $quantityBefore = (float) $this->batch->quantity_remaining;

        DB::beginTransaction();
        try {
            $result = app(\App\Services\Dispensing\DispensingWorkflowService::class)
                ->dispense($this->prescription, $this->pharmacist);
            $this->assertTrue($result->successful);
            $this->assertSame(0, $doctor->notifications()->where('type', InAppAlert::class)->count());
        } finally {
            DB::rollBack();
        }

        $this->assertSame(0, Dispensing::query()->count());
        $this->assertEquals($quantityBefore, (float) $this->batch->fresh()->quantity_remaining);
        $this->assertSame(0, $doctor->notifications()->where('type', InAppAlert::class)->count());
    }

    public function test_handwritten_prescription_without_a_visit_invoice_cannot_be_dispensed(): void
    {
        Storage::fake('private');

        $patient = $this->prescription->consultation->patientVisit->patient;
        $recordUrl = route('role.prescriptions.record', ['roleSlug' => $this->pharmacistSlug]);

        $this->actingAs($this->pharmacist)
            ->get($recordUrl)
            ->assertOk()
            ->assertSee('Prescription Recording')
            ->assertSee('Prescription')
            ->assertSee('Dispensing History')
            ->assertSee($this->prescription->consultation->patientVisit->patient->full_name)
            ->assertSee('Never guess unclear handwriting');

        $response = $this->actingAs($this->pharmacist)
            ->post(route('role.prescriptions.record.store', ['roleSlug' => $this->pharmacistSlug]), [
                'patient_id' => $patient->id,
                'doctor_profile_id' => $this->prescription->doctor_profile_id,
                'prescribed_at' => now()->subDay()->toDateString(),
                'clarification_confirmed' => '1',
                'items' => [[
                    'medicine_id' => $this->medicine->id,
                    'dosage' => '1 tablet',
                    'frequency' => 'Once daily',
                    'duration_days' => 5,
                    'quantity' => 5,
                    'instructions' => 'Take after meals.',
                ]],
                'original_image' => UploadedFile::fake()->image('handwritten-prescription.png'),
            ]);

        $recorded = Prescription::query()->where('created_by', $this->pharmacist->id)->latest('id')->firstOrFail();
        $showUrl = route('role.prescriptions.show', [
            'roleSlug' => $this->pharmacistSlug,
            'prescription' => $recorded->id,
        ]);

        $response->assertRedirect($showUrl)->assertSessionHas('success');
        $this->assertSame(0, $this->pharmacist->notifications()->where('type', InAppAlert::class)->count(), 'The pharmacist must not be notified about their own handwritten prescription.');
        $this->assertSame($this->pharmacist->id, (int) $recorded->created_by);
        $this->assertNull($recorded->consultation_id);
        $this->assertSame($patient->id, (int) $recorded->patient_id);
        $this->assertSame($this->prescription->doctor_profile_id, (int) $recorded->doctor_profile_id);
        $this->assertSame(now()->subDay()->toDateString(), $recorded->prescribed_at->toDateString());
        $this->assertDatabaseHas('prescription_items', [
            'prescription_id' => $recorded->id,
            'medicine_id' => $this->medicine->id,
            'dosage' => '1 tablet',
            'frequency' => 'Once daily',
            'duration_days' => 5,
            'quantity' => 5,
        ]);
        $media = $recorded->media()->firstOrFail();
        Storage::disk('private')->assertExists($media->url);

        $this->actingAs($this->pharmacist)
            ->get(route('role.prescriptions.original-image', [
                'roleSlug' => $this->pharmacistSlug,
                'prescription' => $recorded->id,
            ]))
            ->assertOk();

        $this->actingAs($this->pharmacist)
            ->from($showUrl)
            ->post(route('role.dispensings.store', [
                'roleSlug' => $this->pharmacistSlug,
                'prescription' => $recorded->id,
            ]))
            ->assertRedirect($showUrl)
            ->assertSessionHas('error', 'A paid cash invoice for this patient and visit is required before dispensing.');

        $this->assertDatabaseMissing('dispensings', ['prescription_id' => $recorded->id]);
        $this->assertEquals(20, (float) $this->batch->refresh()->quantity_remaining);
    }

    public function test_only_a_pharmacist_can_access_handwritten_prescription_recording(): void
    {
        $doctorRecorderRole = $this->makeRole('Prescription Recorder', [
            'prescriptions.view',
            'prescriptions.create',
        ]);
        $doctorRecorder = User::factory()->create();
        $doctorRecorder->assignRole($doctorRecorderRole);
        $slug = AdminDashboardAccess::slugFor($doctorRecorderRole);

        $this->actingAs($doctorRecorder)
            ->get(route('role.prescriptions.record', ['roleSlug' => $slug]))
            ->assertForbidden();

        $this->actingAs($doctorRecorder)
            ->get(route('role.prescriptions.index', ['roleSlug' => $slug]))
            ->assertOk()
            ->assertDontSee('Prescription Recording');
    }

    public function test_handwritten_prescription_requires_confirmation_of_doctor_clarification(): void
    {
        $this->actingAs($this->pharmacist)
            ->from(route('role.prescriptions.record', ['roleSlug' => $this->pharmacistSlug]))
            ->post(route('role.prescriptions.record.store', ['roleSlug' => $this->pharmacistSlug]), [
                'consultation_id' => $this->prescription->consultation_id,
                'prescribed_at' => now()->toDateString(),
                'items' => [[
                    'medicine_id' => $this->medicine->id,
                    'dosage' => '1 tablet',
                    'frequency' => 'Once daily',
                    'quantity' => 5,
                ]],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('clarification_confirmed');

        $this->assertSame(1, Prescription::query()->count());
        $this->assertDatabaseCount('dispensings', 0);
        $this->assertEquals(20, (float) $this->batch->refresh()->quantity_remaining);
    }

    public function test_prescription_viewer_without_dispense_permission_does_not_see_dispense_action(): void
    {
        $prescriptionViewerRole = $this->makeRole('Prescription Viewer', ['prescriptions.view']);
        $prescriptionViewer = User::factory()->create();
        $prescriptionViewer->assignRole($prescriptionViewerRole);
        $prescriptionViewerSlug = AdminDashboardAccess::slugFor($prescriptionViewerRole);

        $this->actingAs($prescriptionViewer)
            ->get(route('role.prescriptions.show', [
                'roleSlug' => $prescriptionViewerSlug,
                'prescription' => $this->prescription->id,
            ]))
            ->assertOk()
            ->assertDontSee('Dispense Prescription');
    }

    public function test_dispense_action_is_hidden_for_non_pending_or_empty_prescriptions(): void
    {
        $statusCategory = MasterDataCategory::query()
            ->where('key', PrescriptionStatusResolver::CATEGORY_KEY)
            ->firstOrFail();
        $pendingStatus = MasterDataItem::query()
            ->where('master_data_category_id', $statusCategory->id)
            ->where('key', PrescriptionStatusResolver::PENDING_KEY)
            ->firstOrFail();
        $cancelledStatus = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => PrescriptionStatusResolver::CANCELLED_KEY,
            'value' => 'Cancelled',
            'label' => 'Cancelled',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        foreach ([$this->prescriptionDispensedStatus, $cancelledStatus] as $status) {
            $this->prescription->update(['status_option_id' => $status->id]);

            $this->actingAs($this->pharmacist)
                ->get(route('role.prescriptions.show', [
                    'roleSlug' => $this->pharmacistSlug,
                    'prescription' => $this->prescription->id,
                ]))
                ->assertOk()
                ->assertDontSee('Dispense Prescription');
        }

        $this->prescription->update(['status_option_id' => $pendingStatus->id]);
        $this->prescription->items()->delete();

        $this->actingAs($this->pharmacist)
            ->get(route('role.prescriptions.show', [
                'roleSlug' => $this->pharmacistSlug,
                'prescription' => $this->prescription->id,
            ]))
            ->assertOk()
            ->assertDontSee('Dispense Prescription');
    }

    public function test_client_supplied_stock_batch_price_subtotal_and_status_are_ignored(): void
    {
        $this->createInvoiceForVisit($this->prescription->consultation->patientVisit);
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

    public function test_non_pharmacist_with_dispense_permission_cannot_see_or_use_dispense_action(): void
    {
        $role = $this->makeRole('Dispense Permission Only', [
            'prescriptions.view',
            'prescriptions.dispense',
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);
        $slug = AdminDashboardAccess::slugFor($role);

        $this->actingAs($user)
            ->get(route('role.prescriptions.show', [
                'roleSlug' => $slug,
                'prescription' => $this->prescription->id,
            ]))
            ->assertOk()
            ->assertDontSee('Dispense Prescription');

        $this->post(route('role.dispensings.store', [
            'roleSlug' => $slug,
            'prescription' => $this->prescription->id,
        ]))->assertForbidden();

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
        $this->createInvoiceForVisit($this->prescription->consultation->patientVisit);
        $this->batch->update(['quantity_remaining' => 3]);
        $prescriptionUrl = route('role.prescriptions.show', [
            'roleSlug' => $this->pharmacistSlug,
            'prescription' => $this->prescription->id,
        ]);

        $this->actingAs($this->pharmacist)
            ->get($prescriptionUrl)
            ->assertOk()
            ->assertSee('Dispense Prescription');

        $this->actingAs($this->pharmacist)
            ->from($prescriptionUrl)
            ->post($this->storeUrl())
            ->assertRedirect($prescriptionUrl)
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

    public function test_dispensing_is_blocked_without_an_invoice_or_with_an_unpaid_invoice(): void
    {
        $this->assertDispensingBlockedForPayment();

        $this->createInvoiceForVisit($this->prescription->consultation->patientVisit, paid: false);
        $this->assertDispensingBlockedForPayment();
    }

    public function test_paid_invoice_must_match_the_prescriptions_patient_and_visit(): void
    {
        $visit = $this->prescription->consultation->patientVisit;
        $otherPatient = Patient::create([
            'patient_code' => 'PT-WRONG-INVOICE',
            'full_name' => 'Wrong Invoice Patient',
        ]);
        $this->createInvoiceForVisit($visit, patientId: $otherPatient->id, paid: true);
        $this->assertDispensingBlockedForPayment();

        Payment::query()->delete();
        Invoice::query()->delete();
        $otherVisit = PatientVisit::create([
            'visit_code' => 'VIS-WRONG-INVOICE',
            'patient_id' => $visit->patient_id,
            'doctor_profile_id' => $visit->doctor_profile_id,
            'visit_date' => now()->toDateString(),
            'queue_number' => 2,
            'status_option_id' => $visit->status_option_id,
            'checked_in_at' => now(),
        ]);
        $this->createInvoiceForVisit($otherVisit, paid: true);
        $this->assertDispensingBlockedForPayment();
    }

    public function test_pharmacist_can_review_unpaid_prescription_but_sees_payment_required_message(): void
    {
        $url = route('role.prescriptions.show', [
            'roleSlug' => $this->pharmacistSlug,
            'prescription' => $this->prescription->id,
        ]);

        $this->actingAs($this->pharmacist)
            ->get($url)
            ->assertOk()
            ->assertSeeText('Dispensing is locked until a paid cash invoice for this patient and visit is recorded.')
            ->assertDontSee('Dispense Prescription');
    }

    public function test_workflow_failure_returns_json_reason_for_json_requests(): void
    {
        $this->createInvoiceForVisit($this->prescription->consultation->patientVisit);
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
        $this->createInvoiceForVisit($this->prescription->consultation->patientVisit);
        $this->actingAs($this->pharmacist)
            ->post($this->storeUrl())
            ->assertRedirect()
            ->assertSessionHas('success');

        return Dispensing::query()->firstOrFail();
    }

    private function assertDispensingBlockedForPayment(): void
    {
        $stockBefore = (float) $this->batch->refresh()->quantity_remaining;
        $this->actingAs($this->pharmacist)
            ->post($this->storeUrl())
            ->assertRedirect()
            ->assertSessionHas('error', 'A paid cash invoice for this patient and visit is required before dispensing.');

        $this->assertSame(0, Dispensing::query()->count());
        $this->assertEquals($stockBefore, (float) $this->batch->refresh()->quantity_remaining);
    }

    private function createInvoiceForVisit(
        PatientVisit $visit,
        ?int $patientId = null,
        bool $paid = true,
    ): Invoice {
        $invoiceStatus = $this->billingStatus('invoice-status', $paid ? 'paid' : 'unpaid');
        $invoice = Invoice::query()->create([
            'invoice_code' => 'INV-'.str()->upper(str()->random(10)),
            'patient_id' => $patientId ?? $visit->patient_id,
            'patient_visit_id' => $visit->id,
            'invoice_date' => now(),
            'subtotal' => 100,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 100,
            'paid_amount' => $paid ? 100 : 0,
            'due_amount' => $paid ? 0 : 100,
            'status_option_id' => $invoiceStatus->id,
            'created_by' => $this->pharmacist->id,
        ]);

        if ($paid) {
            Payment::query()->create([
                'payment_code' => 'PAY-'.str()->upper(str()->random(10)),
                'invoice_id' => $invoice->id,
                'successful_invoice_id' => $invoice->id,
                'paid_at' => now(),
                'amount' => 100,
                'payment_method_option_id' => $this->billingStatus('payment-method', 'cash')->id,
                'received_by' => $this->pharmacist->id,
                'status_option_id' => $this->billingStatus('payment-status', 'paid')->id,
            ]);
        }

        return $invoice;
    }

    private function billingStatus(string $categoryKey, string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => $categoryKey],
            ['name' => ucfirst(str_replace('-', ' ', $categoryKey)), 'sort_order' => 10, 'is_active' => true],
        );

        return MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $category->id, 'key' => $key],
            ['value' => ucfirst($key), 'label' => ucfirst($key), 'sort_order' => 1, 'is_active' => true],
        );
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
