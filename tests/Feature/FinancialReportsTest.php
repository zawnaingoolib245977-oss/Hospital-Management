<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FinancialReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_monthly_and_yearly_revenue_excludes_unsuccessful_payments(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $cashInvoice = $this->invoice(0, 'paid');
        $bankInvoice = $this->invoice(0, 'paid');
        $pendingInvoice = $this->invoice(200, 'pending_verification');
        $failedInvoice = $this->invoice(0, 'unpaid');
        $cancelledInvoice = $this->invoice(0, 'unpaid');
        $day = now()->startOfMonth()->addDays(4);

        $this->payment($cashInvoice, 'cash', 'paid', 120, $day, $day);
        $this->payment($bankInvoice, 'bank-transfer', 'paid', 75, $day->copy()->subMonth(), $day);
        $this->payment($pendingInvoice, 'bank-transfer', 'pending', 200, $day, null);
        $this->payment($failedInvoice, 'bank-transfer', 'failed', 50, $day, $day);
        $this->payment($cancelledInvoice, 'bank-transfer', 'cancelled', 25, $day, $day);

        foreach (['daily', 'monthly', 'yearly'] as $grouping) {
            $response = $this->actingAs($accountant)
                ->get($this->reportsUrl([
                    'report' => 'revenue',
                    'grouping' => $grouping,
                    'date_from' => $day->toDateString(),
                    'date_to' => $day->toDateString(),
                ]))
                ->assertOk();

            $report = $response->viewData('report');
            $this->assertSame(1, $report['summary']['payment_count']);
            $this->assertSame(120.0, $report['summary']['revenue']);
            $this->assertCount(1, $report['rows']);
            $this->assertSame('120.00', number_format($report['rows'][0]['revenue'], 2));
        }
    }

    public function test_revenue_grouping_defaults_to_its_current_calendar_period(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $today = Carbon::today();
        $paymentDates = collect([
            $today->copy(),
            $today->copy()->startOfMonth(),
            $today->copy()->startOfYear()->subYear(),
        ]);
        foreach ($paymentDates as $index => $paymentDate) {
            $invoice = $this->invoice(0, 'paid');
            $this->payment($invoice, 'cash', 'paid', 10 * ($index + 1), $paymentDate, $paymentDate);
        }

        foreach ([
            'daily' => [$today->toDateString(), $today->toDateString()],
            'monthly' => [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()],
            'yearly' => [$today->copy()->startOfYear()->toDateString(), $today->copy()->endOfYear()->toDateString()],
        ] as $grouping => [$from, $to]) {
            $response = $this->actingAs($accountant)
                ->get($this->reportsUrl(['report' => 'revenue', 'grouping' => $grouping]))
                ->assertOk();

            $filters = $response->viewData('report')['filters'];
            $this->assertSame($from, $filters['date_from']);
            $this->assertSame($to, $filters['date_to']);

            $report = $response->viewData('report');
            $expectedCount = $paymentDates->filter(fn (Carbon $date) => $date->toDateString() >= $from && $date->toDateString() <= $to)->count();
            $this->assertSame($expectedCount, $report['summary']['payment_count']);
        }
    }

    public function test_custom_revenue_dates_are_preserved_in_report_results(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $invoice = $this->invoice(0, 'paid');
        $from = Carbon::today()->subDays(8)->toDateString();
        $to = Carbon::today()->subDays(3)->toDateString();
        $paymentDate = Carbon::parse($from)->addDays(2);
        $this->payment($invoice, 'cash', 'paid', 42, $paymentDate, $paymentDate);
        $outsideInvoice = $this->invoice(0, 'paid');
        $outsideDate = Carbon::parse($from)->subDay();
        $this->payment($outsideInvoice, 'cash', 'paid', 99, $outsideDate, $outsideDate);

        $this->actingAs($accountant)
            ->get($this->reportsUrl(['report' => 'revenue', 'grouping' => 'monthly', 'date_from' => $from, 'date_to' => $to]))
            ->assertOk()
            ->assertSee('Reporting period: '.$from.' to '.$to)
            ->assertSee('42.00 MMK');

        $this->actingAs($accountant)
            ->get($this->reportsUrl(['report' => 'revenue', 'grouping' => 'monthly', 'date_from' => $from, 'date_to' => $to]))
            ->assertOk()
            ->assertViewHas('report', fn (array $report) => $report['summary']['revenue'] === 42.0
                && $report['filters']['date_from'] === $from
                && $report['filters']['date_to'] === $to);
    }

    public function test_cash_filter_limits_successful_revenue_to_cash(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $cashInvoice = $this->invoice(0, 'paid');
        $cardInvoice = $this->invoice(0, 'paid');
        $today = now()->toDateString();

        $this->payment($cashInvoice, 'cash', 'paid', 45, now(), now());
        $this->payment($cardInvoice, 'card', 'paid', 70, now()->subDays(3), now()->subDays(3));

        $this->actingAs($accountant)
            ->get($this->reportsUrl([
                'report' => 'revenue', 'grouping' => 'daily', 'date_from' => $today, 'date_to' => $today,
                'payment_method' => 'cash',
            ]))
            ->assertOk()
            ->assertViewHas('report', fn (array $report) => $report['summary']['revenue'] === 45.0);

    }

    public function test_unpaid_invoice_report_hides_balance_amounts_and_excludes_non_unpaid_records(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $unpaid = $this->invoice(65, 'unpaid');
        $pending = $this->invoice(35, 'pending_verification');
        $this->invoice(900, 'cancelled');

        $response = $this->actingAs($accountant)
            ->get($this->reportsUrl([
                'report' => 'outstanding', 'date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertDontSee('Outstanding Balance')
            ->assertDontSee('Due Amount');

        $report = $response->viewData('report');
        $this->assertSame(1, $report['summary']['invoice_count']);
        $this->assertSame(100.0, $report['summary']['total_amount']);
        $this->assertSame(35.0, $report['summary']['paid_amount']);
        $this->assertSame([$unpaid->invoice_code], array_column($report['rows'], 'invoice_number'));
        $this->assertArrayNotHasKey('due_amount', $report['rows'][0]);
        $this->assertArrayNotHasKey('outstanding_balance', $report['summary']);
        $this->assertSame('Unpaid Invoice Report', $report['title']);
    }

    public function test_default_unpaid_report_includes_older_invoices_and_excludes_cancelled_invoices(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $olderInvoice = $this->invoice(125, 'unpaid');
        $olderInvoice->update(['invoice_date' => Carbon::today()->subYear()->subDay()]);
        $cancelledInvoice = $this->invoice(500, 'cancelled');
        $cancelledInvoice->update(['invoice_date' => Carbon::today()->subYear()->subDay()]);

        $response = $this->actingAs($accountant)
            ->get($this->reportsUrl(['report' => 'outstanding']))
            ->assertOk()
            ->assertSee('Invoice Date From')
            ->assertSee('Invoice date: Any date to Any date');

        $report = $response->viewData('report');
        $this->assertNull($report['filters']['date_from']);
        $this->assertNull($report['filters']['date_to']);
        $this->assertSame(1, $report['summary']['invoice_count']);
        $this->assertSame(125.0, $report['summary']['total_amount']);
        $this->assertArrayNotHasKey('outstanding_balance', $report['summary']);
        $this->assertSame($olderInvoice->invoice_code, $report['rows'][0]['invoice_number']);
        $this->assertNotSame($cancelledInvoice->invoice_code, $report['rows'][0]['invoice_number']);
    }

    public function test_outstanding_invoice_date_range_is_optional_and_applies_when_selected(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $older = $this->invoice(60, 'unpaid');
        $older->update(['invoice_date' => Carbon::today()->subMonths(2)]);
        $recent = $this->invoice(40, 'unpaid');
        $recent->update(['invoice_date' => Carbon::today()->subDays(2)]);

        $response = $this->actingAs($accountant)
            ->get($this->reportsUrl([
                'report' => 'outstanding',
                'date_from' => Carbon::today()->subWeek()->toDateString(),
                'date_to' => Carbon::today()->toDateString(),
            ]))
            ->assertOk();

        $report = $response->viewData('report');
        $this->assertSame(1, $report['summary']['invoice_count']);
        $this->assertSame($recent->invoice_code, $report['rows'][0]['invoice_number']);
        $this->assertNotSame($older->invoice_code, $report['rows'][0]['invoice_number']);
    }

    public function test_daily_cash_collection_report_includes_cash_only_and_rejects_legacy_transfer_report(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $cashInvoice = $this->invoice(0, 'paid');
        $legacyInvoice = $this->invoice(0, 'paid');
        $today = Carbon::today();
        $this->payment($cashInvoice, 'cash', 'paid', 90, $today, $today);
        $this->payment($legacyInvoice, 'bank-transfer', 'paid', 70, $today, $today);

        $this->actingAs($accountant)
            ->get($this->reportsUrl(['report' => 'cash-collection', 'date_from' => $today->toDateString(), 'date_to' => $today->toDateString()]))
            ->assertOk()
            ->assertViewHas('report', fn (array $report) => $report['title'] === 'Daily Cash Collection Report'
                && $report['summary']['payment_count'] === 1
                && $report['summary']['cash_collected'] === 90.0);

        $this->actingAs($accountant)
            ->get($this->reportsUrl(['report' => 'bank-transfers']))
            ->assertSessionHasErrors('report');
    }

    public function test_report_view_requires_the_reports_view_permission(): void
    {
        $viewer = $this->reportUser(['reports.view'], 'Report Viewer');
        $this->actingAs($viewer)
            ->get($this->reportsUrl([], 'index', 'report-viewer'))
            ->assertOk();

        $unprivileged = $this->reportUser([], 'No Report Access');
        $this->actingAs($unprivileged)
            ->get($this->reportsUrl([], 'index', 'no-report-access'))
            ->assertForbidden();
    }

    private function invoice(float $dueAmount, string $status): Invoice
    {
        $patient = Patient::query()->create([
            'patient_code' => 'PT-'.str()->upper(str()->random(8)),
            'full_name' => 'Financial Report Patient',
        ]);
        $total = max(100, $dueAmount);

        return Invoice::query()->create([
            'invoice_code' => 'INV-'.str()->upper(str()->random(8)),
            'patient_id' => $patient->id,
            'invoice_date' => now(),
            'subtotal' => $total,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => $total,
            'paid_amount' => $total - $dueAmount,
            'due_amount' => $dueAmount,
            'status_option_id' => $this->option('invoice-status', $status)->id,
        ]);
    }

    private function payment(Invoice $invoice, string $method, string $status, float $amount, $paidAt, $verifiedAt): Payment
    {
        $user = User::factory()->create();
        $pending = $status === 'pending';

        return Payment::query()->create([
            'payment_code' => 'PAY-'.str()->upper(str()->random(10)),
            'invoice_id' => $invoice->id,
            'successful_invoice_id' => $status === 'paid' ? $invoice->id : null,
            'pending_invoice_id' => $pending ? $invoice->id : null,
            'paid_at' => $paidAt,
            'amount' => $amount,
            'payment_method_option_id' => $this->option('payment-method', $method)->id,
            'received_by' => $user->id,
            'status_option_id' => $this->option('payment-status', $status)->id,
            'verified_by' => $verifiedAt ? $user->id : null,
            'verified_at' => $verifiedAt,
        ]);
    }

    private function option(string $categoryKey, string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => $categoryKey], ['name' => $categoryKey, 'sort_order' => 1, 'is_active' => true],
        );

        return MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $category->id, 'key' => $key],
            ['value' => ucfirst($key), 'label' => ucfirst(str_replace('-', ' ', $key)), 'is_active' => true],
        );
    }

    private function reportUser(array $permissions, string $roleName = 'Accountant'): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        foreach (array_unique([...$permissions, 'dashboard.view']) as $permissionName) {
            $permission = Permission::query()->firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            $role->givePermissionTo($permission);
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function reportsUrl(array $query = [], string $action = 'index', string $roleSlug = 'accountant'): string
    {
        return route('role.reports.'.$action, ['roleSlug' => $roleSlug, ...$query]);
    }
}
