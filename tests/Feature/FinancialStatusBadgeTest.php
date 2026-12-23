<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class FinancialStatusBadgeTest extends TestCase
{
    public function test_paid_and_unpaid_invoice_statuses_use_semantic_badge_colors(): void
    {
        $this->assertBadge('invoice', 'paid', 'Paid', 'border-emerald-200 bg-emerald-50 text-emerald-800');
        $this->assertBadge('invoice', 'unpaid', 'Unpaid', 'border-amber-200 bg-amber-50 text-amber-800');
        $this->assertBadge('invoice', 'pending_verification', 'Legacy record', 'border-slate-200 bg-slate-100 text-slate-700', 'Pending Verification');
        $this->assertBadge('invoice', 'partial', 'Legacy record', 'border-slate-200 bg-slate-100 text-slate-700', 'Partial');
    }

    public function test_payment_badges_present_paid_pending_failed_and_unpaid_as_active_statuses(): void
    {
        $this->assertBadge('payment', 'paid', 'Paid', 'border-emerald-200 bg-emerald-50 text-emerald-800');
        $this->assertBadge('payment', 'unpaid', 'Unpaid', 'border-amber-200 bg-amber-50 text-amber-800');
        $this->assertBadge('payment', 'pending', 'Pending', 'border-amber-200 bg-amber-50 text-amber-800');
        $this->assertBadge('payment', 'failed', 'Failed', 'border-red-200 bg-red-50 text-red-800');
        $this->assertBadge('payment', 'processing', 'Legacy record', 'border-slate-200 bg-slate-100 text-slate-700', 'Processing');
    }

    private function assertBadge(string $type, string $statusKey, string $expectedLabel, string $expectedClasses, ?string $storedLabel = null): void
    {
        $label = $storedLabel ?? $expectedLabel;
        $html = Blade::render('<x-financial-status-badge type="'.$type.'" status-key="'.$statusKey.'" label="'.$label.'" />');

        $this->assertStringContainsString($expectedClasses, $html);
        $this->assertStringContainsString($expectedLabel, strip_tags($html));
    }
}
