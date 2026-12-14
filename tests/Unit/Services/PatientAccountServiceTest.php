<?php

namespace Tests\Unit\Services;

use App\Contracts\PatientAccountInterface;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use App\Services\Appointment\PatientAccountResolution;
use App\Services\Appointment\PatientAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PatientAccountServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_account_is_rejected_before_patient_lookup(): void
    {
        $user = User::factory()->make(['is_active' => false]);

        $repository = Mockery::mock(PatientAccountInterface::class);
        $repository->shouldNotReceive('countByUserId');

        $resolution = (new PatientAccountService($repository))->resolveForBooking($user);

        $this->assertFalse($resolution->resolved);
        $this->assertSame(PatientAccountResolution::INACTIVE_ACCOUNT, $resolution->reasonCode);
        $this->assertNull($resolution->patient);
    }

    public function test_user_without_the_patient_role_is_rejected(): void
    {
        $role = Role::create(['name' => 'Doctor', 'guard_name' => 'web']);
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        $repository = Mockery::mock(PatientAccountInterface::class);
        $repository->shouldNotReceive('countByUserId');

        $resolution = (new PatientAccountService($repository))->resolveForBooking($user);

        $this->assertFalse($resolution->resolved);
        $this->assertSame(PatientAccountResolution::MISSING_PATIENT_ROLE, $resolution->reasonCode);
    }

    public function test_user_without_a_linked_patient_record_is_rejected(): void
    {
        $user = $this->makePatientUser();

        $repository = Mockery::mock(PatientAccountInterface::class);
        $repository->shouldReceive('countByUserId')->once()->with($user->id)->andReturn(0);

        $resolution = (new PatientAccountService($repository))->resolveForBooking($user);

        $this->assertFalse($resolution->resolved);
        $this->assertSame(PatientAccountResolution::NO_LINKED_PATIENT, $resolution->reasonCode);
    }

    public function test_exactly_one_linked_patient_record_is_resolved(): void
    {
        $user = $this->makePatientUser();
        $patient = new Patient([
            'patient_code' => 'PT-RESOLVED',
            'full_name' => 'Resolved Patient',
        ]);

        $repository = Mockery::mock(PatientAccountInterface::class);
        $repository->shouldReceive('countByUserId')->once()->with($user->id)->andReturn(1);
        $repository->shouldReceive('findByUserId')->once()->with($user->id)->andReturn($patient);

        $resolution = (new PatientAccountService($repository))->resolveForBooking($user);

        $this->assertTrue($resolution->resolved);
        $this->assertSame(PatientAccountResolution::RESOLVED, $resolution->reasonCode);
        $this->assertSame($patient, $resolution->patient);
    }

    public function test_multiple_linked_patient_records_are_rejected(): void
    {
        $user = $this->makePatientUser();

        $repository = Mockery::mock(PatientAccountInterface::class);
        $repository->shouldReceive('countByUserId')->once()->with($user->id)->andReturn(2);
        $repository->shouldNotReceive('findByUserId');

        $resolution = (new PatientAccountService($repository))->resolveForBooking($user);

        $this->assertFalse($resolution->resolved);
        $this->assertSame(PatientAccountResolution::MULTIPLE_LINKED_PATIENTS, $resolution->reasonCode);
        $this->assertNull($resolution->patient);
    }

    private function makePatientUser(): User
    {
        $role = Role::create(['name' => 'Patient', 'guard_name' => 'web']);
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        return $user;
    }
}
