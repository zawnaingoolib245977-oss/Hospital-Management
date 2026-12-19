<?php

namespace Tests\Feature;

use App\Http\Controllers\Web\DispensingController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DispensingRoutesTest extends TestCase
{
    public function test_dispensing_routes_are_registered_with_exact_uris_methods_middleware_and_actions(): void
    {
        $index = Route::getRoutes()->getByName('role.dispensings.index');
        $store = Route::getRoutes()->getByName('role.dispensings.store');
        $show = Route::getRoutes()->getByName('role.dispensings.show');
        $history = Route::getRoutes()->getByName('role.dispensing-history.index');

        $this->assertNotNull($index);
        $this->assertNotNull($store);
        $this->assertNotNull($show);
        $this->assertNotNull($history);

        $this->assertSame('{roleSlug}/dispensings', $index->uri());
        $this->assertSame(['GET', 'HEAD'], $index->methods());
        $this->assertContains('can:dispensings.view', $index->gatherMiddleware());
        $this->assertSame(DispensingController::class.'@index', $index->getActionName());

        $this->assertSame(
            '{roleSlug}/prescriptions/{prescription}/dispensings',
            $store->uri()
        );
        $this->assertSame(['POST'], $store->methods());
        $this->assertContains('can:prescriptions.dispense', $store->gatherMiddleware());
        $this->assertSame(DispensingController::class.'@store', $store->getActionName());

        $this->assertSame('{roleSlug}/dispensings/{dispensing}', $show->uri());
        $this->assertSame(['GET', 'HEAD'], $show->methods());
        $this->assertContains('can:dispensings.view', $show->gatherMiddleware());
        $this->assertSame(DispensingController::class.'@show', $show->getActionName());

        $this->assertSame('{roleSlug}/dispensing-history', $history->uri());
        $this->assertSame(['GET', 'HEAD'], $history->methods());
        $this->assertContains('can:dispensings.view', $history->gatherMiddleware());
        $this->assertSame(DispensingController::class.'@history', $history->getActionName());
    }
}
