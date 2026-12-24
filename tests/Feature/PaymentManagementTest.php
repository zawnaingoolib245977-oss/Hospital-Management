<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Notifications\InAppAlert;
use App\Services\AccountantNotifications;
use App\Services\Payments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_uses_immutable_issue_time_branding_and_legacy_receipts_keep_original_fallback(): void
    {
        $actor = $this->userWithPermissions('Accountant', ['payments.view', 'payments.create']);
        $setting = WebsiteSetting::query()->create([
            'website_name' => 'Original Hospital',
            'tagline' => 'Original tagline',
            'receipt_footer_text' => 'Original receipt footer',
        ]);
        $invoice = $this->invoice(19);
        $payment = app(Payments::class)->createForInvoice(
            (int) $invoice->id,
            (int) $this->option('payment-method', 'cash')->id,
            19,
            null,
            $actor,
        );

        $this->assertSame('Original Hospital', $payment->receipt_branding_snapshot['website_name']);
        $setting->update([
            'website_name' => 'Updated Hospital',
            'tagline' => 'Updated tagline',
            'receipt_footer_text' => 'Updated footer',
        ]);

        $this->actingAs($actor)
            ->get($this->roleRoute('role.payments.receipt', 'accountant', ['payment' => $payment->id]))
            ->assertOk()
            ->assertSeeText('Original Hospital')
            ->assertSeeText('Original tagline')
            ->assertSeeText('Original receipt footer')
            ->assertDontSeeText('Updated Hospital');

        $payment->forceFill(['receipt_branding_snapshot' => null])->save();
        $this->actingAs($actor)
            ->get($this->roleRoute('role.payments.receipt', 'accountant', ['payment' => $payment->id]))
            ->assertOk()
            ->assertSeeText('ZENVORA')
            ->assertSeeText('Intelligent Healthcare. Better Tomorrow.')
            ->assertSeeText('Thank you for choosing ZENVORA. We appreciate your trust in our care.');
    }

    public function test_cash_full_payment_confirms_invoice_and_prevents_a_second_successful_payment(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['payments.view', 'payments.create']);
        $secondAccountant = $this->userWithPermissions('Accountant', ['payments.view']);
        $inactiveAccountant = $this->userWithPermissions('Accountant', ['payments.view']);
        $inactiveAccountant->update(['is_active' => false]);
        $unrelatedUser = $this->userWithPermissions('Hospital Admin', ['payments.view']);
        $invoice = $this->invoice(250);

        $this->actingAs($accountant)
            ->get($this->roleRoute('role.payments.create', 'accountant'))
            ->assertOk()
            ->assertDontSee('Due')
            ->assertSee('Full Payment Amount');

        $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), [
            'invoice_id' => $invoice->id,
            'amount' => '250.00',
            'payment_method_option_id' => $this->option('payment-method', 'cash')->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $alert = $accountant->notifications()->where('type', InAppAlert::class)->where('data->event_key', 'payment:'.$payment->id.':received')->firstOrFail();
        $this->assertSame(1, $secondAccountant->notifications()->where('data->event_key', 'payment:'.$payment->id.':received')->count());
        $this->assertSame(0, $inactiveAccountant->notifications()->count());
        $this->assertSame(0, $unrelatedUser->notifications()->count());
        $this->assertSame('Payment received', $alert->data['title']);
        $this->assertStringContainsString($invoice->invoice_code, $alert->data['message']);
        $this->assertStringContainsString($invoice->patient->full_name, $alert->data['message']);
        $this->assertStringContainsString('250.00', $alert->data['message']);
        $this->assertSame('/accountant/payments/'.$payment->id, $alert->data['action_url']);
        app(AccountantNotifications::class)->paymentReceived($payment);
        $this->assertSame(1, $accountant->notifications()->where('data->event_key', 'payment:'.$payment->id.':received')->count());
        $this->assertSame('paid', $payment->statusOption->key);
        $this->assertSame($invoice->id, $payment->successful_invoice_id);
        $this->assertEquals(250, (float) $invoice->fresh()->paid_amount);
        $this->assertEquals(0, (float) $invoice->fresh()->due_amount);
        $this->assertSame('paid', $invoice->fresh()->statusOption->key);
        $this->actingAs($accountant)
            ->get($this->roleRoute('role.payments.show', 'accountant', ['payment' => $payment->id]))
            ->assertOk()->assertSee('Verification audit');
        $this->actingAs($accountant)
            ->get($this->roleRoute('role.payments.receipt', 'accountant', ['payment' => $payment->id]))
            ->assertOk()
            ->assertSee($payment->payment_code)
            ->assertSee($invoice->invoice_code)
            ->assertSee($invoice->patient->patient_code)
            ->assertSee($invoice->patient->full_name)
            ->assertSee('Cash')
            ->assertSee($accountant->name)
            ->assertSee('250.00 MMK')
            ->assertSee('Print Receipt');

        $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), [
            'invoice_id' => $invoice->id,
            'amount' => '250.00',
            'payment_method_option_id' => $this->option('payment-method', 'cash')->id,
        ])->assertSessionHasErrors('invoice_id');
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_cash_amount_is_readonly_and_server_rejects_tampered_or_stale_balance(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['payments.view', 'payments.create']);
        $invoice = $this->invoice(100);
        $createUrl = $this->roleRoute('role.payments.create', 'accountant').'?invoice_id='.$invoice->id;

        $this->actingAs($accountant)->get($createUrl)
            ->assertOk()
            ->assertSee('readonly', false)
            ->assertSee('value="100.00" readonly', false)
            ->assertSee('data-full-amount="100.00"', false);

        $payload = [
            'invoice_id' => $invoice->id,
            'payment_method_option_id' => $this->option('payment-method', 'cash')->id,
        ];
        $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), $payload + ['amount' => '99.00'])
            ->assertSessionHasErrors('amount');
        $this->assertSame(0, Payment::query()->count());

        $invoice->update(['total_amount' => 87.25, 'due_amount' => 87.25]);
        $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), $payload + ['amount' => '100.00'])
            ->assertSessionHasErrors('amount');
        $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), $payload + ['amount' => '87.25'])
            ->assertSessionHasNoErrors();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('87.25', $payment->amount);
        $this->assertEquals(87.25, (float) $invoice->fresh()->paid_amount);
    }

    public function test_receipt_itemizes_all_invoice_charges_and_shows_reconciled_totals(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['payments.view', 'payments.create']);
        $invoice = $this->invoice(120);
        foreach ([
            ['Consultation fee — Dr. Receipt Test', 1, 80, 80],
            ['Laboratory service — Complete blood count', 2, 10, 20],
            ['Dispensed medicine — Paracetamol 500mg', 4, 5, 20],
        ] as [$description, $quantity, $unitPrice, $subtotal]) {
            InvoiceItem::query()->create([
                'invoice_id' => $invoice->id,
                'item_description' => $description,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ]);
        }

        $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), [
            'invoice_id' => $invoice->id,
            'amount' => '120.00',
            'payment_method_option_id' => $this->option('payment-method', 'cash')->id,
        ])->assertSessionHasNoErrors();

        $payment = Payment::query()->where('invoice_id', $invoice->id)->firstOrFail();
        $this->actingAs($accountant)
            ->get($this->roleRoute('role.payments.receipt', 'accountant', ['payment' => $payment->id]))
            ->assertOk()
            ->assertSee('Charges / Fee Details')
            ->assertSee('Description')
            ->assertSee('Quantity')
            ->assertSee('Unit Price')
            ->assertSee('Line Total')
            ->assertSee('Consultation fee — Dr. Receipt Test')
            ->assertSee('Laboratory service — Complete blood count')
            ->assertSee('Dispensed medicine — Paracetamol 500mg')
            ->assertSee('2')
            ->assertSee('4')
            ->assertSee('Invoice Total')
            ->assertSee('Amount Paid')
            ->assertDontSee('Outstanding Balance')
            ->assertDontSee('Due Amount')
            ->assertSee('120.00 MMK')
            ->assertSee('size: A4')
            ->assertSee('table-header-group')
            ->assertSee('break-inside: avoid');

        $invoice->refresh();
        $this->assertEquals(120, (float) $invoice->total_amount);
        $this->assertEquals(120, (float) $invoice->paid_amount);
        $this->assertEquals(0, (float) $invoice->due_amount);
        $this->assertEquals(120, (float) $payment->amount);
    }

    public function test_partial_and_overpayment_are_rejected(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['payments.create']);
        $invoice = $this->invoice(100);
        foreach (['40.00', '120.00'] as $amount) {
            $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), [
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'payment_method_option_id' => $this->option('payment-method', 'cash')->id,
            ])->assertSessionHasErrors('amount');
        }
        $this->assertSame(0, Payment::query()->count());
        $this->assertEquals(100, (float) $invoice->fresh()->due_amount);
    }

    public function test_unsupported_payment_methods_are_rejected_without_creating_a_payment(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['payments.create']);
        $invoice = $this->invoice(85.75);

        foreach (['bank-transfer', 'card', 'mobile-wallet'] as $method) {
            $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), [
                'invoice_id' => $invoice->id,
                'amount' => '85.75',
                'payment_method_option_id' => $this->option('payment-method', $method)->id,
            ])->assertSessionHasErrors('payment_method_option_id');
        }

        $this->assertSame(0, Payment::query()->count());
        $this->assertEquals(0, (float) $invoice->fresh()->paid_amount);
        $this->assertEquals(85.75, (float) $invoice->fresh()->due_amount);
        $this->assertSame('unpaid', $invoice->fresh()->statusOption->key);

        $this->actingAs($accountant)->patch('/accountant/payments/1/verify')->assertNotFound();
    }
    public function test_payment_pages_and_creation_require_permissions(): void
    {
        $this->userWithPermissions('Accountant', []);
        $user = User::factory()->create();
        $this->actingAs($user)->get($this->roleRoute('role.payments.index', 'accountant'))->assertForbidden();
        $invoice = $this->invoice(20);
        $this->actingAs($user)->post($this->roleRoute('role.payments.store', 'accountant'), [
            'invoice_id' => $invoice->id, 'amount' => 20,
            'payment_method_option_id' => $this->option('payment-method', 'cash')->id,
        ])->assertForbidden();

        $cashUser = $this->userWithPermissions('Accountant', ['payments.create']);
        $successfulInvoice = $this->invoice(35);
        $this->actingAs($cashUser)->post($this->roleRoute('role.payments.store', 'accountant'), [
            'invoice_id' => $successfulInvoice->id, 'amount' => 35,
            'payment_method_option_id' => $this->option('payment-method', 'cash')->id,
        ])->assertSessionHasNoErrors();
        $successfulPayment = Payment::query()->where('invoice_id', $successfulInvoice->id)->firstOrFail();
        $this->actingAs($user)
            ->get($this->roleRoute('role.payments.receipt', 'accountant', ['payment' => $successfulPayment->id]))
            ->assertForbidden();
    }

    public function test_payment_notification_is_not_persisted_when_outer_transaction_rolls_back(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['payments.view', 'payments.create']);
        $invoice = $this->invoice(42);
        DB::beginTransaction();
        try {
            app(Payments::class)->createForInvoice(
                (int) $invoice->id,
                (int) $this->option('payment-method', 'cash')->id,
                42,
                null,
                $accountant,
            );
            $this->assertSame(0, $accountant->notifications()->where('type', InAppAlert::class)->count());
        } finally {
            DB::rollBack();
        }
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(0, $accountant->notifications()->where('type', InAppAlert::class)->count());
    }

    public function test_payment_listing_shows_printer_receipt_link_only_for_successful_payments(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['payments.view', 'payments.create']);
        $payments = app(Payments::class);

        $paidInvoice = $this->invoice(30);
        $paidPayment = $payments->createForInvoice((int) $paidInvoice->id, (int) $this->option('payment-method', 'cash')->id, 30, null, $accountant);

        $pendingInvoice = $this->invoice(40);
        $pendingPayment = $payments->submitKPayForInvoice((int) $pendingInvoice->id, (int) $this->option('payment-method', 'kpay')->id, 40, 'TXN-PRINTER-PENDING', null, $accountant);
        $payments->rejectPendingPayment($pendingPayment, $accountant, 'Invalid transaction');

        $legacyInvoice = $this->invoice(50);
        $legacyPayment = Payment::query()->create([
            'payment_code' => 'PAY-PRINTER-LEGACY',
            'invoice_id' => $legacyInvoice->id,
            'paid_at' => now(),
            'amount' => 50,
            'payment_method_option_id' => $this->option('payment-method', 'cash')->id,
            'received_by' => $accountant->id,
            'status_option_id' => $this->option('payment-status', 'paid')->id,
        ]);

        $receiptUrl = $this->roleRoute('role.payments.receipt', 'accountant', ['payment' => $paidPayment->id]);
        $this->actingAs($accountant)
            ->get($this->roleRoute('role.payments.index', 'accountant'))
            ->assertOk()
            ->assertSee('href="'.$receiptUrl.'" target="_blank" rel="noopener"', false)
            ->assertSee('aria-label="View / Print receipt '.$paidPayment->payment_code.'"', false)
            ->assertSee($this->roleRoute('role.payments.show', 'accountant', ['payment' => $paidPayment->id]))
            ->assertSee($this->roleRoute('role.payments.show', 'accountant', ['payment' => $pendingPayment->id]))
            ->assertSee($this->roleRoute('role.payments.show', 'accountant', ['payment' => $legacyPayment->id]))
            ->assertDontSee($this->roleRoute('role.payments.receipt', 'accountant', ['payment' => $pendingPayment->id]), false)
            ->assertDontSee($this->roleRoute('role.payments.receipt', 'accountant', ['payment' => $legacyPayment->id]), false);

        $this->actingAs($accountant)
            ->get($this->roleRoute('role.payments.show', 'accountant', ['payment' => $paidPayment->id]))
            ->assertOk()
            ->assertDontSee('View / Print Receipt')
            ->assertDontSee($receiptUrl, false);
    }

    public function test_payment_listing_receipt_link_is_available_to_viewers_with_payments_view_permission(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['payments.view', 'payments.create']);
        $viewer = $this->userWithPermissions('Accountant', ['payments.view']);
        $invoice = $this->invoice(25);
        $payment = app(Payments::class)->createForInvoice(
            (int) $invoice->id,
            (int) $this->option('payment-method', 'cash')->id,
            25,
            null,
            $accountant,
        );
        $receiptUrl = $this->roleRoute('role.payments.receipt', 'accountant', ['payment' => $payment->id]);

        $this->actingAs($viewer)
            ->get($this->roleRoute('role.payments.index', 'accountant'))
            ->assertOk()
            ->assertSee('href="'.$receiptUrl.'" target="_blank" rel="noopener"', false);

        $this->actingAs($viewer)
            ->get($receiptUrl)
            ->assertOk()
            ->assertSee($payment->payment_code)
            ->assertSee('Print Receipt');

        $noAccess = User::factory()->create();
        $this->actingAs($noAccess)
            ->get($this->roleRoute('role.payments.index', 'accountant'))
            ->assertForbidden();
        $this->actingAs($noAccess)->get($receiptUrl)->assertForbidden();
    }

    private function invoice(float $amount): Invoice
    {
        foreach (['unpaid', 'pending_verification', 'paid', 'cancelled'] as $invoiceStatus) {
            $this->option('invoice-status', $invoiceStatus);
        }
        foreach (['pending', 'paid', 'failed'] as $paymentStatus) {
            $this->option('payment-status', $paymentStatus);
        }
        $patient = Patient::query()->create([
            'patient_code' => 'PT-'.str()->upper(str()->random(8)), 'full_name' => 'Payment Test Patient',
        ]);
        return Invoice::query()->create([
            'invoice_code' => 'INV-'.str()->upper(str()->random(8)),
            'patient_id' => $patient->id, 'invoice_date' => now(),
            'subtotal' => $amount, 'discount_amount' => 0, 'tax_amount' => 0,
            'total_amount' => $amount, 'paid_amount' => 0, 'due_amount' => $amount,
            'status_option_id' => $this->option('invoice-status', 'unpaid')->id,
        ]);
    }

    private function option(string $categoryKey, string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => $categoryKey], ['name' => $categoryKey, 'sort_order' => 1, 'is_active' => true]
        );
        return MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $category->id, 'key' => $key],
            ['value' => ucfirst($key), 'label' => ucfirst(str_replace('-', ' ', $key)), 'is_active' => true]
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
