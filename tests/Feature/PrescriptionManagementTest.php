<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\InAppAlert;
use App\Services\PrescriptionStatusResolver;
use App\Services\VisitStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PrescriptionManagementTest extends TestCase
{
    use RefreshDatabase;

    private const ROLE_SLUG = 'prescription-doctor';

    private const VISIT_DATE = '2026-12-14';

    private User $doctorUser;

    private DoctorProfile $doctor;

    private User $otherDoctorUser;

    private DoctorProfile $otherDoctor;

    private Patient $patient;

    /** @var array<string, MasterDataItem> */
    private array $visitStatuses = [];

    private MasterDataItem $pendingPrescriptionStatus;

    private Medicine $activeMedicine;

    private Medicine $secondActiveMedicine;

    private Medicine $inactiveMedicine;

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
            $this->visitStatuses[$key] = MasterDataItem::create([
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

        foreach (['pending', 'dispensed', 'cancelled'] as $index => $key) {
            $item = MasterDataItem::create([
                'master_data_category_id' => $prescriptionCategory->id,
                'key' => $key,
                'value' => ucfirst($key),
                'label' => ucfirst($key),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);

            if ($key === PrescriptionStatusResolver::PENDING_KEY) {
                $this->pendingPrescriptionStatus = $item;
            }
        }

        $department = Department::create([
            'department_code' => 'DEP-PRESCRIPTION-FEATURE',
            'name' => 'Prescription Feature Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $this->doctorUser = User::factory()->create();
        $this->doctor = $this->makeDoctor(
            $this->doctorUser,
            $department,
            $activeStatus,
            'EMP-PRESCRIPTION-FEATURE-1',
        );

        $this->otherDoctorUser = User::factory()->create();
        $this->otherDoctor = $this->makeDoctor(
            $this->otherDoctorUser,
            $department,
            $activeStatus,
            'EMP-PRESCRIPTION-FEATURE-2',
        );

        $role = Role::firstOrCreate([
            'name' => 'Prescription Doctor',
            'guard_name' => 'web',
        ]);

        foreach (['prescriptions.view', 'prescriptions.create', 'prescriptions.update'] as $permissionName) {
            $role->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $this->doctorUser->assignRole($role);
        $this->otherDoctorUser->assignRole($role);

        $this->patient = Patient::create([
            'patient_code' => 'PT-PRESCRIPTION-FEATURE',
            'full_name' => 'Prescription Feature Patient',
        ]);

        $this->activeMedicine = Medicine::create([
            'medicine_code' => 'MED-PRESCRIPTION-FEATURE-1',
            'medicine_name' => 'Paracetamol',
            'strength' => '500mg',
            'dosage_form' => 'Tablet',
            'unit_of_measure' => 'tablet',
            'reorder_level' => 0,
            'is_active' => true,
        ]);

        $this->secondActiveMedicine = Medicine::create([
            'medicine_code' => 'MED-PRESCRIPTION-FEATURE-2',
            'medicine_name' => 'Amoxicillin',
            'strength' => '250mg',
            'dosage_form' => 'Capsule',
            'unit_of_measure' => 'capsule',
            'reorder_level' => 0,
            'is_active' => true,
        ]);

        $this->inactiveMedicine = Medicine::create([
            'medicine_code' => 'MED-PRESCRIPTION-FEATURE-INACTIVE',
            'medicine_name' => 'Inactive Medicine',
            'unit_of_measure' => 'tablet',
            'reorder_level' => 0,
            'is_active' => false,
        ]);
    }

    public function test_doctor_can_open_create_page_submit_prescription_and_view_it(): void
    {
        $consultation = $this->makeConsultation(
            $this->doctor,
            VisitStatusResolver::COMPLETED_KEY
        );

        $this->actingAs($this->doctorUser)
            ->get(route('role.prescriptions.create', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]))
            ->assertOk()
            ->assertSee('Create Prescription')
            ->assertSee('Prescription Feature Patient')
            ->assertSee('Paracetamol')
            ->assertDontSee('Inactive Medicine');

        $this->actingAs($this->doctorUser)
            ->post(route('role.prescriptions.store', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]), [
                'notes' => 'Finish the full course.',
                'items' => [
                    [
                        'medicine_id' => $this->activeMedicine->id,
                        'dosage' => '1 tablet',
                        'frequency' => 'Twice daily',
                        'duration_days' => 5,
                        'quantity' => 10,
                        'instructions' => 'After meals',
                    ],
                    [
                        'medicine_id' => $this->secondActiveMedicine->id,
                        'dosage' => '1 capsule',
                        'frequency' => 'Three times daily',
                        'duration_days' => 7,
                        'quantity' => 21,
                        'instructions' => 'With water',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $prescription = Prescription::query()->firstOrFail();

        $this->assertSame($consultation->id, (int) $prescription->consultation_id);
        $this->assertSame($this->doctor->id, (int) $prescription->doctor_profile_id);
        $this->assertSame(
            $this->pendingPrescriptionStatus->id,
            (int) $prescription->status_option_id
        );
        $this->assertSame($this->doctorUser->id, (int) $prescription->created_by);
        $this->assertDatabaseCount('prescription_items', 2);

        $this->actingAs($this->doctorUser)
            ->get(route('role.prescriptions.show', [
                'roleSlug' => self::ROLE_SLUG,
                'prescription' => $prescription->id,
            ]))
            ->assertOk()
            ->assertSee($prescription->prescription_code)
            ->assertSee('Prescription Feature Patient')
            ->assertSee('Paracetamol')
            ->assertSee('Amoxicillin')
            ->assertSee('1 tablet')
            ->assertSee('Pending')
            ->assertSee('Finish the full course.');

        $this->actingAs($this->doctorUser)
            ->get(route('role.prescriptions.index', ['roleSlug' => self::ROLE_SLUG]))
            ->assertOk()
            ->assertSee($prescription->prescription_code)
            ->assertSee('Prescription Feature Patient');
    }

    public function test_normal_prescription_quantity_rules_follow_medicine_unit(): void
    {
        $consultation = $this->makeConsultation($this->doctor, VisitStatusResolver::COMPLETED_KEY);
        $url = route('role.prescriptions.store', ['roleSlug' => self::ROLE_SLUG, 'consultation' => $consultation->id]);
        $item = ['dosage' => '1', 'frequency' => 'Daily', 'duration_days' => 1];

        $this->actingAs($this->doctorUser)->post($url, ['items' => [$item + ['medicine_id' => $this->activeMedicine->id, 'quantity' => '1.5']]])
            ->assertSessionHasErrors('items.0.quantity');

        $this->activeMedicine->update(['unit_of_measure' => ' ML ']);
        $this->actingAs($this->doctorUser)->post($url, ['items' => [$item + ['medicine_id' => $this->activeMedicine->id, 'quantity' => '1.250']]])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('prescription_items', ['medicine_id' => $this->activeMedicine->id, 'quantity' => '1.250']);

        $unknown = Medicine::create(['medicine_code' => 'MED-UNKNOWN-UNIT', 'medicine_name' => 'Unknown Unit', 'unit_of_measure' => 'vial', 'reorder_level' => 0, 'is_active' => true]);
        $secondConsultation = $this->makeConsultation($this->doctor, VisitStatusResolver::COMPLETED_KEY);
        $this->actingAs($this->doctorUser)->post(route('role.prescriptions.store', ['roleSlug' => self::ROLE_SLUG, 'consultation' => $secondConsultation->id]), ['items' => [$item + ['medicine_id' => $unknown->id, 'quantity' => '0.375']]])
            ->assertSessionHas('success');
    }

    public function test_doctor_prescription_notifies_only_active_pharmacists_with_view_access(): void
    {
        $pharmacistRole = Role::firstOrCreate(['name' => 'Pharmacist', 'guard_name' => 'web']);
        $viewPermission = Permission::firstOrCreate(['name' => 'prescriptions.view', 'guard_name' => 'web']);
        $pharmacistRole->givePermissionTo($viewPermission);
        $eligible = User::factory()->create(['is_active' => true]);
        $eligible->assignRole($pharmacistRole);
        $inactive = User::factory()->create(['is_active' => false]);
        $inactive->assignRole($pharmacistRole);
        $noViewRole = Role::firstOrCreate(['name' => 'Pharmacist No Prescription View', 'guard_name' => 'web']);
        $noView = User::factory()->create(['is_active' => true]);
        $noView->assignRole($noViewRole);
        $unrelated = User::factory()->create(['is_active' => true]);
        $unrelated->assignRole(Role::firstOrCreate(['name' => 'Nurse', 'guard_name' => 'web']));

        $consultation = $this->makeConsultation($this->doctor, VisitStatusResolver::COMPLETED_KEY);
        $this->actingAs($this->doctorUser)->post(route('role.prescriptions.store', [
            'roleSlug' => self::ROLE_SLUG,
            'consultation' => $consultation->id,
        ]), ['notes' => 'Take after meals.', 'items' => [$this->validItemPayload($this->activeMedicine)]])->assertRedirect();

        $prescription = Prescription::query()->with('items')->firstOrFail();
        $alert = $eligible->notifications()->where('type', InAppAlert::class)->firstOrFail();
        $this->assertSame('prescription:'.$prescription->id.':ready-for-dispensing', $alert->data['event_key']);
        $this->assertSame('Prescription ready for dispensing', $alert->data['title']);
        foreach ([$prescription->prescription_code, $this->patient->full_name, $this->doctorUser->name, 'Paracetamol', '1 tablet', '10'] as $detail) {
            $this->assertStringContainsString($detail, $alert->data['message']);
        }
        $this->assertSame('/pharmacist/prescriptions/'.$prescription->id, $alert->data['action_url']);
        $this->actingAs($eligible)->get($alert->data['action_url'])->assertOk();
        $this->assertSame(0, $inactive->notifications()->count());
        $this->assertSame(0, $noView->notifications()->count());
        $this->assertSame(0, $unrelated->notifications()->count());
        app(\App\Services\PharmacistNotifications::class)->prescriptionReady($prescription);
        $this->assertSame(1, $eligible->notifications()->count());
    }

    public function test_create_form_exposes_searchable_catalog_terms_and_multi_medicine_actions(): void
    {
        $this->activeMedicine->update([
            'generic_name' => 'Acetaminophen',
            'brand_name' => 'Panadol',
        ]);
        $consultation = $this->makeConsultation($this->doctor, VisitStatusResolver::COMPLETED_KEY);

        $this->actingAs($this->doctorUser)
            ->get(route('role.prescriptions.create', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]))
            ->assertOk()
            ->assertSee('Search by name, generic name, brand, or strength.')
            ->assertSee('Acetaminophen')
            ->assertSee('Panadol')
            ->assertSee('500mg')
            ->assertSee('Selected Medicines')
            ->assertSee('Add Another Medicine')
            ->assertSee('This medicine is already selected.')
            ->assertSee('editMedicine(index)')
            ->assertSee('removeItem(index)');
    }

    public function test_prescription_notification_is_not_persisted_when_creation_rolls_back(): void
    {
        $pharmacistRole = Role::firstOrCreate(['name' => 'Pharmacist', 'guard_name' => 'web']);
        $pharmacistRole->givePermissionTo(Permission::firstOrCreate(['name' => 'prescriptions.view', 'guard_name' => 'web']));
        $pharmacist = User::factory()->create(['is_active' => true]);
        $pharmacist->assignRole($pharmacistRole);
        $consultation = $this->makeConsultation($this->doctor, VisitStatusResolver::COMPLETED_KEY);

        DB::beginTransaction();
        try {
            $result = app(\App\Services\Prescription\PrescriptionWorkflowService::class)->create(
                $consultation,
                ['items' => [$this->validItemPayload($this->activeMedicine)]],
                $this->doctorUser,
            );
            $this->assertTrue($result->successful);
            $this->assertSame(0, $pharmacist->notifications()->count());
        } finally {
            DB::rollBack();
        }

        $this->assertSame(0, Prescription::query()->count());
        $this->assertSame(0, $pharmacist->notifications()->count());
    }

    public function test_failed_or_ineligible_prescription_creation_does_not_notify_pharmacists(): void
    {
        $pharmacistRole = Role::firstOrCreate(['name' => 'Pharmacist', 'guard_name' => 'web']);
        $pharmacistRole->givePermissionTo(Permission::firstOrCreate(['name' => 'prescriptions.view', 'guard_name' => 'web']));
        $pharmacist = User::factory()->create(['is_active' => true]);
        $pharmacist->assignRole($pharmacistRole);
        $consultation = $this->makeConsultation($this->doctor, VisitStatusResolver::COMPLETED_KEY);

        $result = app(\App\Services\Prescription\PrescriptionWorkflowService::class)->create(
            $consultation,
            ['items' => [$this->validItemPayload($this->inactiveMedicine)]],
            $this->doctorUser,
        );

        $this->assertFalse($result->successful);
        $this->assertSame(0, Prescription::query()->count());
        $this->assertSame(0, $pharmacist->notifications()->count());
    }

    public function test_doctor_cannot_prescribe_or_view_another_doctors_prescription(): void
    {
        $consultation = $this->makeConsultation(
            $this->doctor,
            VisitStatusResolver::COMPLETED_KEY
        );

        $this->actingAs($this->otherDoctorUser)
            ->get(route('role.prescriptions.create', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]))
            ->assertForbidden();

        $this->actingAs($this->otherDoctorUser)
            ->post(route('role.prescriptions.store', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]), [
                'items' => [$this->validItemPayload($this->activeMedicine)],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('prescriptions', 0);

        $this->actingAs($this->doctorUser)
            ->post(route('role.prescriptions.store', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]), [
                'items' => [$this->validItemPayload($this->activeMedicine)],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $prescription = Prescription::query()->firstOrFail();

        $this->actingAs($this->otherDoctorUser)
            ->get(route('role.prescriptions.show', [
                'roleSlug' => self::ROLE_SLUG,
                'prescription' => $prescription->id,
            ]))
            ->assertForbidden();
    }

    public function test_prescription_cannot_be_created_for_consultation_that_is_not_completed(): void
    {
        $consultation = $this->makeConsultation(
            $this->doctor,
            VisitStatusResolver::IN_CONSULTATION_KEY
        );

        $this->actingAs($this->doctorUser)
            ->get(route('role.prescriptions.create', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]))
            ->assertForbidden();

        $this->actingAs($this->doctorUser)
            ->post(route('role.prescriptions.store', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]), [
                'items' => [$this->validItemPayload($this->activeMedicine)],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('prescriptions', 0);
    }

    public function test_inactive_medicine_and_empty_items_are_rejected_by_validation(): void
    {
        $consultation = $this->makeConsultation(
            $this->doctor,
            VisitStatusResolver::COMPLETED_KEY
        );

        $storeUrl = route('role.prescriptions.store', [
            'roleSlug' => self::ROLE_SLUG,
            'consultation' => $consultation->id,
        ]);

        $this->actingAs($this->doctorUser)
            ->from(route('role.prescriptions.create', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]))
            ->post($storeUrl, [
                'items' => [$this->validItemPayload($this->inactiveMedicine)],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('items.0.medicine_id');

        $this->actingAs($this->doctorUser)
            ->from(route('role.prescriptions.create', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]))
            ->post($storeUrl, ['items' => []])
            ->assertRedirect()
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('prescriptions', 0);
    }

    public function test_duplicate_prescription_is_rejected_without_creating_a_second_record(): void
    {
        $consultation = $this->makeConsultation(
            $this->doctor,
            VisitStatusResolver::COMPLETED_KEY
        );

        $storeUrl = route('role.prescriptions.store', [
            'roleSlug' => self::ROLE_SLUG,
            'consultation' => $consultation->id,
        ]);

        $this->actingAs($this->doctorUser)
            ->post($storeUrl, ['items' => [$this->validItemPayload($this->activeMedicine)]])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($this->doctorUser)
            ->from(route('role.prescriptions.create', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]))
            ->post($storeUrl, ['items' => [$this->validItemPayload($this->secondActiveMedicine)]])
            ->assertRedirect()
            ->assertSessionHas('error', 'A prescription already exists for this consultation.');

        $this->assertDatabaseCount('prescriptions', 1);
        $this->assertDatabaseCount('prescription_items', 1);
    }

    public function test_create_page_redirects_to_existing_prescription_instead_of_showing_form(): void
    {
        $consultation = $this->makeConsultation(
            $this->doctor,
            VisitStatusResolver::COMPLETED_KEY
        );

        $this->actingAs($this->doctorUser)
            ->post(route('role.prescriptions.store', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]), [
                'items' => [$this->validItemPayload($this->activeMedicine)],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $prescription = Prescription::query()->firstOrFail();

        $this->actingAs($this->doctorUser)
            ->get(route('role.prescriptions.create', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]))
            ->assertRedirect(route('role.prescriptions.show', [
                'roleSlug' => self::ROLE_SLUG,
                'prescription' => $prescription->id,
            ]))
            ->assertSessionHas('error', 'A prescription already exists for this consultation.');

        $this->assertDatabaseCount('prescriptions', 1);
    }

    /**
     * @return array<string, mixed>
     */
    private function validItemPayload(Medicine $medicine): array
    {
        return [
            'medicine_id' => $medicine->id,
            'dosage' => '1 tablet',
            'frequency' => 'Twice daily',
            'duration_days' => 5,
            'quantity' => 10,
            'instructions' => 'After meals',
        ];
    }

    private function makeDoctor(
        User $user,
        Department $department,
        MasterDataItem $activeStatus,
        string $employeeCode,
    ): DoctorProfile {
        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'employee_code' => $employeeCode,
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        return DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-'.$employeeCode,
            'consultation_fee' => 100,
        ]);
    }

    private function makeConsultation(
        DoctorProfile $doctor,
        string $visitStatusKey,
    ): Consultation {
        $visit = PatientVisit::create([
            'visit_code' => 'VIS-PRESCRIPTION-FEATURE-'.strtoupper(str()->random(8)),
            'patient_id' => $this->patient->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => self::VISIT_DATE,
            'queue_number' => random_int(1, 100000),
            'status_option_id' => $this->visitStatuses[$visitStatusKey]->id,
        ]);

        return Consultation::create([
            'consultation_code' => 'CON-PRESCRIPTION-FEATURE-'.strtoupper(str()->random(8)),
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $doctor->id,
            'consulted_at' => now(),
        ]);
    }
}
