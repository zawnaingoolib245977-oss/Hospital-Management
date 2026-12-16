<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_full_payment_confirms_invoice_and_prevents_a_second_successful_payment(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['payments.view', 'payments.create']);
        $invoice = $this->invoice(250);

        $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), [
            'invoice_id' => $invoice->id,
            'amount' => '250.00',
            'payment_method_option_id' => $this->option('payment-method', 'cash')->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('paid', $payment->statusOption->key);
        $this->assertSame($invoice->id, $payment->successful_invoice_id);
        $this->assertEquals(250, (float) $invoice->fresh()->paid_amount);
        $this->assertEquals(0, (float) $invoice->fresh()->due_amount);
        $this->assertSame('paid', $invoice->fresh()->statusOption->key);
        $this->actingAs($accountant)
            ->get($this->roleRoute('role.payments.show', 'accountant', ['payment' => $payment->id]))
            ->assertOk()->assertSee('Verification audit');

        $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), [
            'invoice_id' => $invoice->id,
            'amount' => '250.00',
            'payment_method_option_id' => $this->option('payment-method', 'card')->id,
        ])->assertSessionHasErrors('invoice_id');
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_partial_and_overpayment_are_rejected(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['payments.create']);
        $invoice = $this->invoice(100);
        foreach (['40.00', '120.00'] as $amount) {
            $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), [
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'payment_method_option_id' => $this->option('payment-method', 'card')->id,
            ])->assertSessionHasErrors('amount');
        }
        $this->assertSame(0, Payment::query()->count());
        $this->assertEquals(100, (float) $invoice->fresh()->due_amount);
    }

    public function test_bank_transfer_stays_pending_until_authorized_verification(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['payments.view', 'payments.create']);
        $verifier = $this->userWithPermissions('Hospital Admin', ['payments.view', 'payments.verify']);
        $invoice = $this->invoice(85.75);

        $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), [
            'invoice_id' => $invoice->id,
            'amount' => '85.75',
            'payment_method_option_id' => $this->option('payment-method', 'bank-transfer')->id,
            'transaction_reference' => 'BANK-UNIQUE-1',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('pending', $payment->statusOption->key);
        $this->assertNull($payment->successful_invoice_id);
        $this->assertEquals(0, (float) $invoice->fresh()->paid_amount);
        $this->assertEquals(85.75, (float) $invoice->fresh()->due_amount);
        $this->assertSame('pending_verification', $invoice->fresh()->statusOption->key);

        $this->actingAs($accountant)->patch($this->roleRoute('role.payments.verify', 'accountant', ['payment' => $payment->id]), [
            'decision' => 'approve',
        ])->assertForbidden();

        $this->actingAs($verifier)->patch($this->roleRoute('role.payments.verify', 'hospital-admin', ['payment' => $payment->id]), [
            'decision' => 'approve', 'verification_notes' => 'Transfer received and matched.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $payment->refresh();
        $this->assertSame('paid', $payment->statusOption->key);
        $this->assertSame($invoice->id, $payment->successful_invoice_id);
        $this->assertSame($verifier->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        $this->assertSame('Transfer received and matched.', $payment->verification_notes);
        $this->assertEquals(85.75, (float) $invoice->fresh()->paid_amount);
        $this->assertEquals(0, (float) $invoice->fresh()->due_amount);
        $this->assertSame('paid', $invoice->fresh()->statusOption->key);
    }

    public function test_duplicate_transaction_references_are_rejected_and_failed_transfer_keeps_audit_history(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['payments.create']);
        $admin = $this->userWithPermissions('Hospital Admin', ['payments.verify']);
        $firstInvoice = $this->invoice(50);
        $secondInvoice = $this->invoice(60);
        $bankMethod = $this->option('payment-method', 'bank-transfer');

        foreach ([$firstInvoice, $secondInvoice] as $invoice) {
            $response = $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), [
                'invoice_id' => $invoice->id, 'amount' => $invoice->total_amount,
                'payment_method_option_id' => $bankMethod->id, 'transaction_reference' => 'BANK-DUPLICATE',
            ]);
            if ($invoice->id === $firstInvoice->id) {
                $response->assertSessionHasNoErrors();
            } else {
                $response->assertSessionHasErrors('transaction_reference');
            }
        }
        $pending = Payment::query()->firstOrFail();
        $this->actingAs($admin)->patch($this->roleRoute('role.payments.verify', 'hospital-admin', ['payment' => $pending->id]), [
            'decision' => 'reject', 'verification_notes' => 'Bank could not match the transfer.',
        ])->assertSessionHasNoErrors();

        $pending->refresh();
        $this->assertSame('failed', $pending->statusOption->key);
        $this->assertSame($admin->id, $pending->verified_by);
        $this->assertSame('Bank could not match the transfer.', $pending->verification_notes);
        $this->assertEquals(0, (float) $firstInvoice->fresh()->paid_amount);
        $this->assertEquals(50, (float) $firstInvoice->fresh()->due_amount);
        $this->assertSame('unpaid', $firstInvoice->fresh()->statusOption->key);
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
