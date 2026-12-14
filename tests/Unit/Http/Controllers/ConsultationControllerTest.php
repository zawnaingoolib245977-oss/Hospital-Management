<?php

namespace Tests\Unit\Http\Controllers;

use App\Http\Controllers\Web\ConsultationController;
use App\Models\PatientVisit;
use App\Models\User;
use App\Services\Consultation\ConsultationResult;
use App\Services\Consultation\ConsultationWorkflowService;
use App\Services\Consultations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Mockery;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class ConsultationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_handles_workflow_failure(): void
    {
        $workflow = Mockery::mock(ConsultationWorkflowService::class);
        $consultations = Mockery::mock(Consultations::class);

        $user = User::factory()->make(['id' => 10]);
        $visit = new PatientVisit;
        $visit->setAttribute('id', 25);

        $this->actingAs($user);
        Gate::shouldReceive('authorize')->once()->andReturnTrue();

        $workflow->shouldReceive('start')
            ->once()
            ->with(25, Mockery::any())
            ->andReturn(ConsultationResult::failed('invalid_visit_status', 'Only waiting visits can start a consultation.'));

        $response = (new ConsultationController($workflow, $consultations))
            ->start('doctor', $visit);

        $this->assertTrue($response->getSession()->has('error'));
    }

    public function test_show_returns_404_when_consultation_is_not_found(): void
    {
        $workflow = Mockery::mock(ConsultationWorkflowService::class);
        $consultations = Mockery::mock(Consultations::class);

        $consultations->shouldReceive('findConsultationDetails')
            ->once()
            ->with(99)
            ->andReturnNull();

        $this->expectException(NotFoundHttpException::class);

        (new ConsultationController($workflow, $consultations))->show('doctor', 99);
    }
}
