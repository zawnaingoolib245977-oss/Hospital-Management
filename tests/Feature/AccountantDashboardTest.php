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
use Tests\TestCase;

class AccountantDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_accountant_dashboard_shows_cash_revenue_and_hides_transfer_review_workflow(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['dashboard.view', 'invoices.view', 'payments.view']);
        $cashInvoice = $this->invoice(0, 'paid');
        $bankInvoice = $this->invoice(0, 'paid');
        $pendingInvoice = $this->invoice(80, 'pending_verification');
        $failedInvoice = $this->invoice(0, 'unpaid');

        $this->payment($cashInvoice, 'cash', 'paid', 25, now()->startOfMonth()->addDay(), now());
        $this->payment($bankInvoice, 'bank-transfer', 'paid', 50, now()->subMonth(), now()->startOfMonth()->addDays(2));
        $this->payment($pendingInvoice, 'bank-transfer', 'pending', 80, now(), null);
        $this->payment($failedInvoice, 'bank-transfer', 'failed', 15, now(), now());

        $this->actingAs($accountant)
            ->get(route('role.dashboard', ['roleSlug' => 'accountant']))
            ->assertOk()
            ->assertViewIs('dashboard.accountant')
            ->assertSee('Cash Collected This Month')
            ->assertSee('25.00 MMK')
            ->assertDontSee('Pending Bank Transfers')
            ->assertDontSee('Outstanding Balance')
            ->assertSee('Recent Payments')
            ->assertDontSee('Pending Bank Transfer Verification')
            ->assertSee('Recent Invoices')
            ->assertSee($pendingInvoice->invoice_code);
    }

    public function test_accountant_dashboard_hides_balance_amounts_but_keeps_invoice_count(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['dashboard.view', 'invoices.view']);
        $this->invoice(45, 'unpaid');
        $this->invoice(900, 'cancelled');

        $response = $this->actingAs($accountant)
            ->get(route('role.dashboard', ['roleSlug' => 'accountant']))
            ->assertOk()
            ->assertDontSee('Outstanding Balance');

        $response->assertViewMissing('outstandingBalance');
        $this->assertSame(2, $response->viewData('totalInvoices'));
        $this->assertNull($response->viewData('revenueThisMonth'));
    }

    public function test_accountant_dashboard_links_to_the_existing_doctor_fee_report(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['dashboard.view', 'invoices.view', 'reports.view']);
        $reportUrl = route('role.reports.index', ['roleSlug' => 'accountant', 'report' => 'doctor-fees']);

        $this->actingAs($accountant)
            ->get(route('role.dashboard', ['roleSlug' => 'accountant']))
            ->assertOk()
            ->assertSee('Financial Reports')
            ->assertSeeInOrder(['Daily Cash Collection', 'Doctor Fee Report'])
            ->assertSee(route('role.reports.index', ['roleSlug' => 'accountant', 'report' => 'cash-collection']), false)
            ->assertSee('Doctor Fee Report')
            ->assertSee($reportUrl, false);

        $this->get($reportUrl)->assertOk()->assertSee('Doctor Fee Report');
    }

    public function test_accountant_dashboard_requires_financial_permissions_and_hides_unauthorized_sections(): void
    {
        $unprivileged = $this->userWithPermissions('Accountant', ['dashboard.view']);
        $this->actingAs($unprivileged)
            ->get(route('role.dashboard', ['roleSlug' => 'accountant']))
            ->assertForbidden();

        $invoiceViewer = $this->userWithPermissions('Accountant', ['dashboard.view', 'invoices.view']);
        $this->actingAs($invoiceViewer)
            ->get(route('role.dashboard', ['roleSlug' => 'accountant']))
            ->assertOk()
            ->assertSee('Total Invoices')
            ->assertDontSee('Cash Collected This Month')
            ->assertDontSee('Recent Payments')
            ->assertDontSee('Pending Bank Transfer Verification');
    }

    public function test_other_role_dashboard_keeps_the_shared_hospital_overview(): void
    {
        $hospitalAdmin = $this->userWithPermissions('Hospital Admin', ['dashboard.view', 'patients.view']);

        $this->actingAs($hospitalAdmin)
            ->get(route('role.dashboard', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('Hospital Overview')
            ->assertDontSee('Accountant Dashboard');
    }

    private function invoice(float $dueAmount, string $status): Invoice
    {
        $patient = Patient::query()->create([
            'patient_code' => 'PT-'.str()->upper(str()->random(8)),
            'full_name' => 'Accountant Test Patient',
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
        $actor = User::factory()->create();
        $isPending = $status === 'pending';

        return Payment::query()->create([
            'payment_code' => 'PAY-'.str()->upper(str()->random(10)),
            'invoice_id' => $invoice->id,
            'successful_invoice_id' => $isPending ? null : ($status === 'paid' ? $invoice->id : null),
            'pending_invoice_id' => $isPending ? $invoice->id : null,
            'paid_at' => $paidAt,
            'amount' => $amount,
            'payment_method_option_id' => $this->option('payment-method', $method)->id,
            'received_by' => $actor->id,
            'status_option_id' => $this->option('payment-status', $status)->id,
            'verified_by' => $verifiedAt ? $actor->id : null,
            'verified_at' => $verifiedAt,
        ]);
    }

    private function option(string $categoryKey, string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => $categoryKey],
            ['name' => $categoryKey, 'sort_order' => 1, 'is_active' => true],
        );

        return MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $category->id, 'key' => $key],
            ['value' => ucfirst($key), 'label' => ucfirst(str_replace('-', ' ', $key)), 'is_active' => true],
        );
    }

    private function userWithPermissions(string $roleName, array $permissions): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        foreach ($permissions as $name) {
            $permission = Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            $role->givePermissionTo($permission);
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
