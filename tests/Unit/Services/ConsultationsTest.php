<?php

namespace Tests\Unit\Services;

use App\Contracts\ConsultationInterface;
use App\Contracts\DoctorProfileInterface;
use App\Models\Consultation;
use App\Services\Consultations;
use Mockery;
use Tests\TestCase;

class ConsultationsTest extends TestCase
{
    public function test_find_consultation_details_delegates_to_the_repository(): void
    {
        $consultation = new Consultation([
            'consultation_code' => 'CON-TEST',
        ]);

        $repository = Mockery::mock(ConsultationInterface::class);
        $repository->shouldReceive('findConsultationDetails')
            ->once()
            ->with(42)
            ->andReturn($consultation);

        $service = new Consultations(
            $repository,
            Mockery::mock(DoctorProfileInterface::class)
        );

        $this->assertSame($consultation, $service->findConsultationDetails(42));
    }

    public function test_find_consultation_details_returns_null_when_not_found(): void
    {
        $repository = Mockery::mock(ConsultationInterface::class);
        $repository->shouldReceive('findConsultationDetails')
            ->once()
            ->with(99)
            ->andReturnNull();

        $service = new Consultations(
            $repository,
            Mockery::mock(DoctorProfileInterface::class)
        );

        $this->assertNull($service->findConsultationDetails(99));
    }
}
