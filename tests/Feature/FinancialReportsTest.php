<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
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
                ->assertOk()
                ->assertSee('Group by');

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

    public function test_unpaid_invoice_report_orders_latest_invoice_date_first(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $older = $this->invoice(60, 'unpaid');
        $older->update(['invoice_date' => Carbon::today()->subDays(10)]);
        $middle = $this->invoice(50, 'unpaid');
        $middle->update(['invoice_date' => Carbon::today()->subDays(5)]);
        $latest = $this->invoice(40, 'unpaid');
        $latest->update(['invoice_date' => Carbon::today()->subDay()]);

        $response = $this->actingAs($accountant)
            ->get($this->reportsUrl(['report' => 'outstanding']))
            ->assertOk();

        $report = $response->viewData('report');
        $this->assertSame(
            [$latest->invoice_code, $middle->invoice_code, $older->invoice_code],
            array_column($report['rows'], 'invoice_number')
        );
    }

    public function test_daily_revenue_report_orders_payment_dates_newest_first(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $today = Carbon::today();
        $dates = [$today->copy()->subDays(6), $today->copy()->subDays(2), $today->copy()];

        foreach ([15.0, 25.0, 40.0] as $index => $amount) {
            $invoice = $this->invoice(0, 'paid');
            $this->payment($invoice, 'cash', 'paid', $amount, $dates[$index]->copy()->setTime(9, 0), $dates[$index]->copy()->setTime(9, 0));
        }
        $extraInvoice = $this->invoice(0, 'paid');
        $this->payment($extraInvoice, 'cash', 'paid', 10.0, $today->copy()->setTime(15, 0), $today->copy()->setTime(15, 0));

        $response = $this->actingAs($accountant)
            ->get($this->reportsUrl([
                'report' => 'revenue',
                'grouping' => 'daily',
                'date_from' => $dates[0]->toDateString(),
                'date_to' => $today->toDateString(),
            ]))
            ->assertOk();

        $report = $response->viewData('report');
        $this->assertSame('Daily Revenue Report', $report['title']);
        $this->assertSame(
            [$today->toDateString(), $dates[1]->toDateString(), $dates[0]->toDateString()],
            array_column($report['rows'], 'period'),
        );
        $this->assertSame(2, $report['rows'][0]['payment_count']);
        $this->assertSame(50.0, $report['rows'][0]['revenue']);
        $this->assertSame(1, $report['rows'][2]['payment_count']);
        $this->assertSame(15.0, $report['rows'][2]['revenue']);
        $this->assertSame(4, $report['summary']['payment_count']);
        $this->assertSame(90.0, $report['summary']['revenue']);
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

    public function test_daily_cash_collection_report_orders_latest_date_first(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $dates = [
            Carbon::today()->subDays(6),
            Carbon::today()->subDays(3),
            Carbon::today()->subDays(1),
        ];
        $amounts = [25680.0, 25170.0, 26020.0];

        foreach ($dates as $index => $date) {
            $invoice = $this->invoice(0, 'paid');
            $this->payment($invoice, 'cash', 'paid', $amounts[$index], $date->copy()->setTime(10, 0), $date->copy()->setTime(10, 0));
        }
        $bankInvoice = $this->invoice(0, 'paid');
        $this->payment($bankInvoice, 'bank-transfer', 'paid', 999.0, Carbon::today()->setTime(10, 0), Carbon::today()->setTime(10, 0));

        $response = $this->actingAs($accountant)
            ->get($this->reportsUrl([
                'report' => 'cash-collection',
                'date_from' => $dates[0]->toDateString(),
                'date_to' => Carbon::today()->toDateString(),
            ]))
            ->assertOk();

        $report = $response->viewData('report');
        $this->assertSame(['Date', 'Cash Payments', 'Cash Collected'], $report['columns']);
        $this->assertSame(
            [$dates[2]->toDateString(), $dates[1]->toDateString(), $dates[0]->toDateString()],
            array_column($report['rows'], 'date'),
        );
        $this->assertSame([26020.0, 25170.0, 25680.0], array_column($report['rows'], 'cash_collected'));
        $this->assertSame(3, $report['summary']['payment_count']);
        $this->assertSame(76870.0, $report['summary']['cash_collected']);
    }

    public function test_doctor_fee_report_supports_daily_monthly_yearly_and_custom_ranges(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $doctor = $this->feeDoctor('Period Doctor');
        $today = Carbon::today('Asia/Yangon');
        $this->completedConsultation($doctor, $today->copy()->setTime(9, 0), 100);
        $this->completedConsultation($doctor, $today->copy()->subMonth()->setTime(9, 0), 200);
        $this->completedConsultation($doctor, $today->copy()->subYear()->subDay()->setTime(9, 0), 300);

        $daily = $this->actingAs($accountant)->get($this->reportsUrl([
            'report' => 'doctor-fees', 'grouping' => 'daily', 'period' => $today->toDateString(),
        ]))->assertOk()->viewData('report');
        $this->assertSame(1, $daily['summary']['consultation_count']);
        $this->assertSame(100.0, $daily['summary']['total_fees']);

        $switchedToReport = $this->actingAs($accountant)->get($this->reportsUrl([
            'report' => 'doctor-fees', 'date_from' => $today->toDateString(), 'date_to' => $today->toDateString(),
        ]))->assertOk()->viewData('report');
        $this->assertSame(1, $switchedToReport['summary']['consultation_count']);

        $monthly = $this->actingAs($accountant)->get($this->reportsUrl([
            'report' => 'doctor-fees', 'grouping' => 'monthly', 'period' => $today->format('Y-m'),
        ]))->assertOk()->viewData('report');
        $this->assertSame(1, $monthly['summary']['consultation_count']);

        $yearly = $this->actingAs($accountant)->get($this->reportsUrl([
            'report' => 'doctor-fees', 'grouping' => 'yearly', 'period' => $today->format('Y'),
        ]))->assertOk()->viewData('report');
        $this->assertSame(2, $yearly['summary']['consultation_count']);

        $custom = $this->actingAs($accountant)->get($this->reportsUrl([
            'report' => 'doctor-fees', 'grouping' => 'custom',
            'date_from' => $today->copy()->subDays(40)->toDateString(), 'date_to' => $today->toDateString(),
        ]))->assertOk()->viewData('report');
        $this->assertSame(2, $custom['summary']['consultation_count']);
        $this->assertSame(300.0, $custom['summary']['total_fees']);
    }

    public function test_doctor_fee_report_filters_doctor_and_department_and_uses_historical_fee(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $cardiology = Department::query()->create(['department_code' => 'DEP-FEE-CARD', 'name' => 'Cardiology']);
        $neurology = Department::query()->create(['department_code' => 'DEP-FEE-NEURO', 'name' => 'Neurology']);
        $doctor = $this->feeDoctor('Historical Fee Doctor', $cardiology, 450);
        $otherDoctor = $this->feeDoctor('Other Fee Doctor', $neurology, 700);
        $today = Carbon::today('Asia/Yangon')->setTime(10, 30);
        $consultation = $this->completedConsultation($doctor, $today, 325);
        $this->completedConsultation($otherDoctor, $today, 700);
        $doctor->update(['consultation_fee' => 999]);

        $response = $this->actingAs($accountant)->get($this->reportsUrl([
            'report' => 'doctor-fees', 'grouping' => 'daily', 'period' => $today->toDateString(),
            'doctor_id' => $doctor->id, 'department_id' => $cardiology->id,
        ]))->assertOk()->assertSee('Doctor-wise Summary')->assertSee('Individual Consultations')
            ->assertSee($consultation->patientVisit->patient->patient_code)
            ->assertSee($consultation->patientVisit->visit_code)
            ->assertSee('325.00');

        $report = $response->viewData('report');
        $this->assertSame(1, $report['summary']['consultation_count']);
        $this->assertSame(325.0, $report['summary']['total_fees']);
        $this->assertSame(0, $report['summary']['fee_unavailable_count']);
        $this->assertSame('Historical Fee Doctor', $report['doctor_rows'][0]['doctor_name']);
        $this->assertSame('Cardiology', $report['doctor_rows'][0]['department_name']);
        $this->assertSame(325.0, (float) $report['rows']->items()[0]->fee);
    }

    public function test_doctor_fee_report_excludes_incomplete_visits_cancelled_appointments_and_no_shows(): void
    {
        $accountant = $this->reportUser(['reports.view']);
        $doctor = $this->feeDoctor('Exclusion Doctor');
        $today = Carbon::today('Asia/Yangon')->setTime(11, 0);
        $this->completedConsultation($doctor, $today, 150);
        $this->completedConsultation($doctor, $today->copy()->addMinutes(1), 250, 'in_consultation');
        $this->completedConsultation($doctor, $today->copy()->addMinutes(2), 350, 'completed', 'cancelled');
        $this->completedConsultation($doctor, $today->copy()->addMinutes(3), 450, 'completed', 'no_show');

        $report = $this->actingAs($accountant)->get($this->reportsUrl([
            'report' => 'doctor-fees', 'grouping' => 'daily', 'period' => $today->toDateString(),
        ]))->assertOk()->viewData('report');

        $this->assertSame(1, $report['summary']['consultation_count']);
        $this->assertSame(150.0, $report['summary']['total_fees']);
        $this->assertCount(1, $report['doctor_rows']);
        $this->assertCount(1, $report['rows']->items());
    }

    public function test_report_view_requires_the_reports_view_permission(): void
    {
        $viewer = $this->reportUser(['reports.view'], 'Report Viewer');
        $this->actingAs($viewer)
            ->get($this->reportsUrl([], 'index', 'report-viewer'))
            ->assertOk()
            ->assertSee('aria-label="Financial report navigation"', false)
            ->assertDontSee('Hospital Revenue')
            ->assertSeeInOrder(['Daily Cash Collection', 'Doctor Fee Report', 'Unpaid Invoices'])
            ->assertSee('Doctor Fee Report')
            ->assertSee(route('role.reports.index', ['roleSlug' => 'report-viewer', 'report' => 'cash-collection']), false)
            ->assertSee(route('role.reports.index', ['roleSlug' => 'report-viewer', 'report' => 'doctor-fees']), false);

        $unprivileged = $this->reportUser([], 'No Report Access');
        $this->actingAs($unprivileged)
            ->get($this->reportsUrl([], 'index', 'no-report-access'))
            ->assertForbidden();
    }

    public function test_doctor_fee_daily_period_starts_blank_and_keeps_an_explicitly_selected_date(): void
    {
        $accountant = $this->reportUser(['reports.view']);

        $this->actingAs($accountant)
            ->get($this->reportsUrl(['report' => 'doctor-fees']))
            ->assertOk()
            ->assertSee('name="period" value=""', false);

        $selectedDate = '2026-12-21';
        $this->get($this->reportsUrl(['report' => 'doctor-fees', 'grouping' => 'daily', 'period' => $selectedDate]))
            ->assertOk()
            ->assertSee('name="period" value="'.$selectedDate.'"', false);
    }

    public function test_hospital_admin_and_accountant_have_dashboard_shortcuts_and_can_open_doctor_fee_report(): void
    {
        $admin = $this->reportUser(['reports.view'], 'Hospital Admin');
        $adminUrl = route('role.reports.index', ['roleSlug' => 'hospital-admin', 'report' => 'doctor-fees']);

        $this->actingAs($admin)
            ->get(route('role.dashboard', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSee('Financial Reports')
            ->assertSeeInOrder(['Daily Cash Collection', 'Doctor Fee Report'])
            ->assertSee(route('role.reports.index', ['roleSlug' => 'hospital-admin', 'report' => 'cash-collection']), false)
            ->assertSee('Doctor Fee Report')
            ->assertSee($adminUrl, false);
        $this->get($adminUrl)->assertOk()->assertSee('Doctor Fee Report');

        $accountant = $this->reportUser(['reports.view', 'invoices.view'], 'Accountant');
        $accountantUrl = route('role.reports.index', ['roleSlug' => 'accountant', 'report' => 'doctor-fees']);
        $this->actingAs($accountant)
            ->get($accountantUrl)
            ->assertOk()
            ->assertSee('Doctor Fee Report');
    }

    public function test_doctor_receptionist_pharmacist_and_patient_cannot_open_financial_reports_without_permission(): void
    {
        foreach (['Doctor', 'Receptionist', 'Pharmacist', 'Patient'] as $roleName) {
            $viewer = $this->reportUser([], $roleName);
            $slug = str($roleName)->slug()->toString();

            $response = $this->actingAs($viewer)
                ->get($this->reportsUrl(['report' => 'doctor-fees'], 'index', $slug));

            if ($roleName === 'Patient') {
                $response->assertNotFound();
            } else {
                $response->assertForbidden();
            }
        }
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

    private function feeDoctor(string $name, ?Department $department = null, float $fee = 0): DoctorProfile
    {
        $user = User::factory()->create();
        $staff = Staff::query()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-FEE-'.str()->upper(str()->random(8)),
            'department_id' => $department?->id,
            'full_name' => $name,
        ]);

        return DoctorProfile::query()->create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-FEE-'.str()->upper(str()->random(8)),
            'consultation_fee' => $fee,
        ]);
    }

    private function completedConsultation(
        DoctorProfile $doctor,
        Carbon $consultedAt,
        float $historicalFee,
        string $visitStatus = 'completed',
        ?string $appointmentStatus = null,
    ): Consultation {
        $patient = Patient::query()->create([
            'patient_code' => 'PT-FEE-'.str()->upper(str()->random(8)),
            'full_name' => 'Fee Report Patient',
        ]);
        $appointment = null;
        if ($appointmentStatus !== null) {
            $appointment = Appointment::query()->create([
                'appointment_code' => 'APT-FEE-'.str()->upper(str()->random(8)),
                'patient_id' => $patient->id,
                'doctor_profile_id' => $doctor->id,
                'appointment_date' => $consultedAt->toDateString(),
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
                'status_option_id' => $this->option('appointment-status', $appointmentStatus)->id,
            ]);
        }
        $visit = PatientVisit::query()->create([
            'visit_code' => 'VIS-FEE-'.str()->upper(str()->random(8)),
            'patient_id' => $patient->id,
            'appointment_id' => $appointment?->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => $consultedAt->toDateString(),
            'queue_number' => random_int(1, 1000000),
            'status_option_id' => $this->option('visit-status', $visitStatus)->id,
        ]);

        return Consultation::query()->create([
            'consultation_code' => 'CON-FEE-'.str()->upper(str()->random(8)),
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $doctor->id,
            'consulted_at' => $consultedAt,
            'consultation_fee' => $historicalFee,
        ]);
    }

    private function reportsUrl(array $query = [], string $action = 'index', string $roleSlug = 'accountant'): string
    {
        return route('role.reports.'.$action, ['roleSlug' => $roleSlug, ...$query]);
    }
}
