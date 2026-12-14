<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\CompleteConsultationRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CompleteConsultationRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorization_requires_consultations_update_permission(): void
    {
        $permission = Permission::create([
            'name' => 'consultations.update',
            'guard_name' => 'web',
        ]);

        $role = Role::create([
            'name' => 'Consultation Doctor',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $authorized = User::factory()->create();
        $authorized->assignRole($role);

        $unauthorized = User::factory()->create();

        $authorizedRequest = CompleteConsultationRequest::create('/consultations/1/complete', 'PATCH');
        $authorizedRequest->setContainer($this->app);
        $authorizedRequest->setUserResolver(fn (): User => $authorized);

        $unauthorizedRequest = CompleteConsultationRequest::create('/consultations/1/complete', 'PATCH');
        $unauthorizedRequest->setContainer($this->app);
        $unauthorizedRequest->setUserResolver(fn (): User => $unauthorized);

        $this->assertTrue($authorizedRequest->authorize());
        $this->assertFalse($unauthorizedRequest->authorize());
    }

    public function test_valid_clinical_data_passes_validation(): void
    {
        $request = CompleteConsultationRequest::create('/consultations/1/complete', 'PATCH');

        $data = [
            'chief_complaint' => 'Chest discomfort',
            'symptoms' => 'Cough and fatigue',
            'medical_history' => 'No chronic conditions',
            'physical_examination' => 'Patient appears stable',
            'temperature' => 37.5,
            'pulse_rate' => 72,
            'respiratory_rate' => 18,
            'systolic_bp' => 120,
            'diastolic_bp' => 80,
            'weight' => 65.25,
            'height' => 170.5,
            'oxygen_saturation' => 98.25,
            'assessment' => 'Respiratory infection',
            'treatment_plan' => 'Rest and medication',
            'doctor_notes' => 'Review in one week',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->fails(), $validator->errors()->toJson());
        $this->assertSame($data, $validator->validate());
    }

    public function test_invalid_clinical_values_are_rejected(): void
    {
        $request = CompleteConsultationRequest::create('/consultations/1/complete', 'PATCH');

        $validator = Validator::make([
            'temperature' => 37.55,
            'pulse_rate' => 72.5,
            'respiratory_rate' => -1,
            'systolic_bp' => 70000,
            'diastolic_bp' => 'low',
            'weight' => -1,
            'height' => 100000,
            'oxygen_saturation' => 101,
            'assessment' => str_repeat('a', 10001),
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('temperature', $validator->errors()->toArray());
        $this->assertArrayHasKey('pulse_rate', $validator->errors()->toArray());
        $this->assertArrayHasKey('respiratory_rate', $validator->errors()->toArray());
        $this->assertArrayHasKey('systolic_bp', $validator->errors()->toArray());
        $this->assertArrayHasKey('diastolic_bp', $validator->errors()->toArray());
        $this->assertArrayHasKey('weight', $validator->errors()->toArray());
        $this->assertArrayHasKey('height', $validator->errors()->toArray());
        $this->assertArrayHasKey('oxygen_saturation', $validator->errors()->toArray());
        $this->assertArrayHasKey('assessment', $validator->errors()->toArray());
    }

    public function test_protected_fields_are_not_validated_or_returned(): void
    {
        $request = CompleteConsultationRequest::create('/consultations/1/complete', 'PATCH');

        $data = [
            'chief_complaint' => 'Allowed',
            'consultation_code' => 'CON-TAMPERED',
            'doctor_profile_id' => 999,
            'patient_visit_id' => 999,
            'created_by' => 999,
            'updated_by' => 999,
            'consulted_at' => '2026-12-11 12:00:00',
        ];

        $validated = Validator::make($data, $request->rules())->validate();

        $this->assertSame(['chief_complaint' => 'Allowed'], $validated);
        $this->assertArrayNotHasKey('consultation_code', $validated);
        $this->assertArrayNotHasKey('doctor_profile_id', $validated);
        $this->assertArrayNotHasKey('patient_visit_id', $validated);
        $this->assertArrayNotHasKey('created_by', $validated);
        $this->assertArrayNotHasKey('updated_by', $validated);
        $this->assertArrayNotHasKey('consulted_at', $validated);
    }
}
