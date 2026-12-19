<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class LoadingButtonComponentTest extends TestCase
{
    public function test_loading_state_has_indicator_text_disabled_binding_and_accessible_announcement(): void
    {
        $html = Blade::render('<x-loading-button loading="Submitting request">Save</x-loading-button>');

        $this->assertStringContainsString('x-bind:disabled="isSubmitting"', $html);
        $this->assertStringContainsString('x-bind:aria-busy="isSubmitting"', $html);
        $this->assertStringContainsString('x-show="!isSubmitting"', $html);
        $this->assertStringContainsString('animate-spin', $html);
        $this->assertStringContainsString('Submitting request', $html);
        $this->assertStringContainsString('role="status" aria-live="polite"', $html);
        $this->assertStringContainsString('x-init=', $html);
    }

    public function test_normal_state_keeps_submit_type_default_style_and_slot_content(): void
    {
        $html = Blade::render('<x-loading-button>Save record</x-loading-button>');

        $this->assertStringContainsString('type="submit"', $html);
        $this->assertStringContainsString('btn-primary', $html);
        $this->assertStringContainsString('x-show="!isSubmitting"', $html);
        $this->assertStringContainsString('Save record', $html);
        $this->assertStringContainsString('Saving...', $html);
    }
}
