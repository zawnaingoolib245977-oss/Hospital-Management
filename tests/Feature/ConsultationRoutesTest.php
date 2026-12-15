<?php

namespace Tests\Feature;

use App\Http\Controllers\Web\ConsultationController;
use App\Http\Controllers\Web\VitalSignsController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ConsultationRoutesTest extends TestCase
{
    public function test_consultation_routes_are_registered_with_exact_uris_methods_middleware_and_actions(): void
    {
        $index = Route::getRoutes()->getByName('role.consultations.index');
        $start = Route::getRoutes()->getByName('role.consultations.start');
        $show = Route::getRoutes()->getByName('role.consultations.show');
        $complete = Route::getRoutes()->getByName('role.consultations.complete');
        $vitals = Route::getRoutes()->getByName('role.patient-visits.vitals.show');
        $saveVitals = Route::getRoutes()->getByName('role.patient-visits.vitals.update');

        $this->assertNotNull($index);
        $this->assertNotNull($start);
        $this->assertNotNull($show);
        $this->assertNotNull($complete);
        $this->assertNotNull($vitals);
        $this->assertNotNull($saveVitals);

        $this->assertSame('{roleSlug}/consultations', $index->uri());
        $this->assertSame(['GET', 'HEAD'], $index->methods());
        $this->assertContains('can:consultations.view', $index->gatherMiddleware());
        $this->assertSame(ConsultationController::class.'@index', $index->getActionName());

        $this->assertSame('{roleSlug}/patient-visits/{patientVisit}/consultation', $start->uri());
        $this->assertSame(['POST'], $start->methods());
        $this->assertContains('can:consultations.create', $start->gatherMiddleware());
        $this->assertSame(ConsultationController::class.'@start', $start->getActionName());

        $this->assertSame('{roleSlug}/consultations/{consultation}', $show->uri());
        $this->assertSame(['GET', 'HEAD'], $show->methods());
        $this->assertContains('can:consultations.view', $show->gatherMiddleware());
        $this->assertSame(ConsultationController::class.'@show', $show->getActionName());

        $this->assertSame('{roleSlug}/consultations/{consultation}/complete', $complete->uri());
        $this->assertSame(['PATCH'], $complete->methods());
        $this->assertContains('can:consultations.update', $complete->gatherMiddleware());
        $this->assertSame(ConsultationController::class.'@complete', $complete->getActionName());

        $this->assertSame('{roleSlug}/patient-visits/{patientVisit}/vitals', $vitals->uri());
        $this->assertSame(['GET', 'HEAD'], $vitals->methods());
        $this->assertContains('can:consultations.vitals.view', $vitals->gatherMiddleware());
        $this->assertSame(VitalSignsController::class.'@form', $vitals->getActionName());

        $this->assertSame('{roleSlug}/patient-visits/{patientVisit}/vitals', $saveVitals->uri());
        $this->assertSame(['PUT'], $saveVitals->methods());
        $this->assertSame(VitalSignsController::class.'@save', $saveVitals->getActionName());
    }
}
