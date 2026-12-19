<?php

namespace Tests\Feature;

use App\Http\Controllers\Web\PrescriptionController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PrescriptionRoutesTest extends TestCase
{
    public function test_prescription_routes_are_registered_with_exact_uris_methods_middleware_and_actions(): void
    {
        $index = Route::getRoutes()->getByName('role.prescriptions.index');
        $create = Route::getRoutes()->getByName('role.prescriptions.create');
        $store = Route::getRoutes()->getByName('role.prescriptions.store');
        $show = Route::getRoutes()->getByName('role.prescriptions.show');
        $record = Route::getRoutes()->getByName('role.prescriptions.record');
        $recordStore = Route::getRoutes()->getByName('role.prescriptions.record.store');
        $originalImage = Route::getRoutes()->getByName('role.prescriptions.original-image');

        $this->assertNotNull($index);
        $this->assertNotNull($create);
        $this->assertNotNull($store);
        $this->assertNotNull($show);
        $this->assertNotNull($record);
        $this->assertNotNull($recordStore);
        $this->assertNotNull($originalImage);

        $this->assertSame('{roleSlug}/prescriptions', $index->uri());
        $this->assertSame(['GET', 'HEAD'], $index->methods());
        $this->assertContains('can:prescriptions.view', $index->gatherMiddleware());
        $this->assertSame(PrescriptionController::class.'@index', $index->getActionName());

        $this->assertSame(
            '{roleSlug}/consultations/{consultation}/prescriptions/create',
            $create->uri()
        );
        $this->assertSame(['GET', 'HEAD'], $create->methods());
        $this->assertContains('can:prescriptions.create', $create->gatherMiddleware());
        $this->assertSame(PrescriptionController::class.'@create', $create->getActionName());

        $this->assertSame(
            '{roleSlug}/consultations/{consultation}/prescriptions',
            $store->uri()
        );
        $this->assertSame(['POST'], $store->methods());
        $this->assertContains('can:prescriptions.create', $store->gatherMiddleware());
        $this->assertSame(PrescriptionController::class.'@store', $store->getActionName());

        $this->assertSame('{roleSlug}/prescriptions/{prescription}', $show->uri());
        $this->assertSame(['GET', 'HEAD'], $show->methods());
        $this->assertContains('can:prescriptions.view', $show->gatherMiddleware());
        $this->assertSame(PrescriptionController::class.'@show', $show->getActionName());

        $this->assertSame('{roleSlug}/prescriptions/record', $record->uri());
        $this->assertSame(['GET', 'HEAD'], $record->methods());
        $this->assertContains('can:prescriptions.create', $record->gatherMiddleware());
        $this->assertSame(PrescriptionController::class.'@recordPage', $record->getActionName());

        $this->assertSame('{roleSlug}/prescriptions/record', $recordStore->uri());
        $this->assertSame(['POST'], $recordStore->methods());
        $this->assertContains('can:prescriptions.create', $recordStore->gatherMiddleware());
        $this->assertSame(PrescriptionController::class.'@record', $recordStore->getActionName());

        $this->assertSame('{roleSlug}/prescriptions/{prescription}/original-image', $originalImage->uri());
        $this->assertContains('can:prescriptions.view', $originalImage->gatherMiddleware());
        $this->assertSame(PrescriptionController::class.'@originalImage', $originalImage->getActionName());
    }
}
