<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\Department;
use App\Models\Dispensing;
use App\Models\DoctorProfile;
use App\Models\Invoice;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\InAppAlert;
use App\Services\Dispensing\DispensingWorkflowService;
use App\Services\DispensingStatusResolver;
use App\Services\FinancialReports;
use App\Services\PrescriptionStatusResolver;
use App\Services\VisitStatusResolver;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KPayPaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $accountant;

    private User $secondAccountant;

    private User $hospitalAdmin;

    private User $pharmacist;

    private string $accountantSlug;

    private string $hospitalAdminSlug;

    private string $pharmacistSlug;

    private Invoice $invoice;

    private Prescription $prescription;

    private MedicineBatch $batch;

    private MasterDataItem $kpayMethod;

    private MasterDataItem $cashMethod;

    protected function setUp(): void
    {
        parent::setUp();

        $statusCategory = $this->category('status');
        $activeStatus = $this->item($statusCategory, 'active');
        $invoiceStatusCategory = $this->category('invoice-status', ['unpaid', 'paid']);
        $this->category('payment-status', ['pending', 'paid', 'failed']);
        $methodCategory = $this->category('payment-method');
        $this->cashMethod = $this->item($methodCategory, 'cash', 'Cash');
        $this->kpayMethod = $this->item($methodCategory, 'kpay', 'KBZPay (KPay)');

        $visitCategory = $this->category(VisitStatusResolver::CATEGORY_KEY, VisitStatusResolver::REQUIRED_KEYS);
        $prescriptionCategory = $this->category(PrescriptionStatusResolver::CATEGORY_KEY, [
            PrescriptionStatusResolver::PENDING_KEY,
            PrescriptionStatusResolver::DISPENSED_KEY,
        ]);
        $dispensingCategory = $this->category(DispensingStatusResolver::CATEGORY_KEY, [
            DispensingStatusResolver::COMPLETED_KEY,
            DispensingStatusResolver::CANCELLED_KEY,
        ]);

        $accountantRole = $this->makeRole('Accountant', ['payments.view', 'payments.create', 'payments.verify', 'reports.view']);
        $adminRole = $this->makeRole('Hospital Admin', ['payments.view', 'payments.create', 'reports.view']);
        $pharmacistRole = $this->makeRole('Pharmacist', [
            'dashboard.view',
            'dispensings.view',
            'prescriptions.view',
            'prescriptions.create',
            'prescriptions.dispense',
            'medicines.view',
            'medicines.manage',
            'medicines.expiry.view',
        ]);

        $this->accountant = User::factory()->create(['email_verified_at' => now()]);
        $this->accountant->assignRole($accountantRole);
        $this->secondAccountant = User::factory()->create(['email_verified_at' => now()]);
        $this->secondAccountant->assignRole($accountantRole);
        $this->hospitalAdmin = User::factory()->create(['email_verified_at' => now()]);
        $this->hospitalAdmin->assignRole($adminRole);
        $this->pharmacist = User::factory()->create(['email_verified_at' => now()]);
        $this->pharmacist->assignRole($pharmacistRole);

        $this->accountantSlug = AdminDashboardAccess::slugFor($accountantRole);
        $this->hospitalAdminSlug = AdminDashboardAccess::slugFor($adminRole);
        $this->pharmacistSlug = AdminDashboardAccess::slugFor($pharmacistRole);

        $department = Department::create([
            'department_code' => 'DEP-KPAY-TEST',
            'name' => 'KPay Test Department',
            'status_option_id' => $activeStatus->id,
        ]);
        $doctorUser = User::factory()->create();
        $staff = Staff::create([
            'user_id' => $doctorUser->id,
            'full_name' => $doctorUser->name,
            'employee_code' => 'EMP-KPAY-TEST',
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);
        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-KPAY-TEST',
            'consultation_fee' => 100,
        ]);
        $patient = Patient::create([
            'patient_code' => 'PT-KPAY-TEST',
            'full_name' => 'KPay Test Patient',
        ]);
        $visit = PatientVisit::create([
            'visit_code' => 'VIS-KPAY-TEST',
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'queue_number' => 1,
            'status_option_id' => $this->item($visitCategory, VisitStatusResolver::COMPLETED_KEY)->id,
            'checked_in_at' => now(),
        ]);
        $consultation = Consultation::create([
            'consultation_code' => 'CON-KPAY-TEST',
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $doctor->id,
            'consulted_at' => now(),
            'created_by' => $doctorUser->id,
        ]);
        $this->invoice = Invoice::create([
            'invoice_code' => 'INV-KPAY-TEST',
            'patient_id' => $patient->id,
            'patient_visit_id' => $visit->id,
            'invoice_date' => now(),
            'subtotal' => 100,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 100,
            'paid_amount' => 0,
            'due_amount' => 100,
            'status_option_id' => $this->item($invoiceStatusCategory, 'unpaid')->id,
        ]);

        $medicine = Medicine::create([
            'medicine_code' => 'MED-KPAY-TEST',
            'medicine_name' => 'Paracetamol',
            'unit_of_measure' => 'tablet',
            'reorder_level' => 0,
            'is_active' => true,
        ]);
        $this->batch = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'BATCH-KPAY-TEST',
            'expiry_date' => now()->addDays(10)->toDateString(),
            'purchase_price' => 3,
            'selling_price' => 5,
            'quantity_received' => 20,
            'quantity_remaining' => 20,
        ]);
        $this->prescription = Prescription::create([
            'prescription_code' => 'RX-KPAY-TEST',
            'consultation_id' => $consultation->id,
            'doctor_profile_id' => $doctor->id,
            'prescribed_at' => now(),
            'status_option_id' => $this->item($prescriptionCategory, PrescriptionStatusResolver::PENDING_KEY)->id,
            'created_by' => $doctorUser->id,
        ]);
        $this->prescription->items()->create([
            'medicine_id' => $medicine->id,
            'dosage' => '1 tablet',
            'frequency' => 'Twice daily',
            'duration_days' => 5,
            'quantity' => 10,
            'instructions' => 'After meals',
        ]);
    }

    public function test_accountant_submits_pending_kpay_payment_and_dispensing_stays_blocked(): void
    {
        $this->actingAs($this->accountant)
            ->get($this->roleRoute('role.payments.create', $this->accountantSlug))
            ->assertOk()
            ->assertSee('KBZPay (KPay)')
            ->assertSee('Complete KBZPay Transaction ID')
            ->assertDontSee('Payment Screenshot');

        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), $this->kpayPayload('KPAY-REF-001'))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('pending', $payment->statusOption->key);
        $this->assertSame('kpay', $payment->paymentMethodOption->key);
        $this->assertSame($this->invoice->id, $payment->pending_invoice_id);
        $this->assertNull($payment->successful_invoice_id);
        $this->assertSame('KPAY-REF-001', $payment->transaction_reference);
        $this->assertNull($payment->verified_at);
        $this->assertNull($payment->receipt_branding_snapshot);

        $this->assertSame('unpaid', $this->invoice->fresh()->statusOption->key);
        $this->assertEquals(0, (float) $this->invoice->fresh()->paid_amount);
        $this->assertEquals(100, (float) $this->invoice->fresh()->due_amount);

        $this->assertSame(1, $this->secondAccountant->notifications()->where('type', InAppAlert::class)
            ->where('data->event_key', 'payment:'.$payment->id.':pending_verification')->count());

        $this->actingAs($this->accountant)
            ->get($this->roleRoute('role.payments.receipt', $this->accountantSlug, ['payment' => $payment->id]))
            ->assertNotFound();
        $this->actingAs($this->accountant)
            ->get($this->roleRoute('role.payments.show', $this->accountantSlug, ['payment' => $payment->id]))
            ->assertOk()
            ->assertSee('Approve Payment')
            ->assertSee('Reject Payment');

        $this->assertFalse(app(DispensingWorkflowService::class)->hasPaidInvoice($this->prescription));
        $this->actingAs($this->pharmacist)
            ->post($this->roleRoute('role.dispensings.store', $this->pharmacistSlug, ['prescription' => $this->prescription->id]))
            ->assertSessionHas('error', 'A paid invoice for this patient and visit is required before dispensing.');
        $this->assertSame(0, Dispensing::query()->count());
        $this->assertEquals(20, (float) $this->batch->refresh()->quantity_remaining);
    }

    public function test_only_accountants_can_submit_kpay_while_hospital_admin_cash_payment_is_unchanged(): void
    {
        $this->actingAs($this->hospitalAdmin)
            ->get($this->roleRoute('role.payments.create', $this->hospitalAdminSlug))
            ->assertOk()
            ->assertDontSee('KBZPay (KPay)');

        $this->actingAs($this->hospitalAdmin)
            ->post($this->roleRoute('role.payments.store', $this->hospitalAdminSlug), $this->kpayPayload('KPAY-REF-ADMIN'))
            ->assertForbidden();
        $this->assertSame(0, Payment::query()->count());

        $this->actingAs($this->hospitalAdmin)
            ->post($this->roleRoute('role.payments.store', $this->hospitalAdminSlug), [
                'invoice_id' => $this->invoice->id,
                'amount' => '100.00',
                'payment_method_option_id' => $this->cashMethod->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('paid', $payment->statusOption->key);
        $this->assertSame('cash', $payment->paymentMethodOption->key);
        $this->assertSame('paid', $this->invoice->fresh()->statusOption->key);
    }

    public function test_kpay_submission_preserves_full_transaction_id_and_prevents_duplicates(): void
    {
        $fullTransactionId = '0000123456789012345678901234567890';
        $withoutReference = $this->kpayPayload('');
        unset($withoutReference['transaction_reference']);
        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), $withoutReference)
            ->assertSessionHasErrors('transaction_reference');

        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), array_merge($this->kpayPayload('KPAY-REF-PARTIAL'), [
                'amount' => '40.00',
            ]))
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, Payment::query()->count());
        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), $this->kpayPayload($fullTransactionId))
            ->assertSessionHasNoErrors();
        $this->assertSame($fullTransactionId, Payment::query()->firstOrFail()->transaction_reference);

        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), $this->kpayPayload('KPAY-REF-SECOND'))
            ->assertSessionHasErrors('invoice_id');

        $secondInvoice = $this->invoice->replicate(['invoice_code', 'patient_visit_id']);
        $secondInvoice->invoice_code = 'INV-KPAY-SECOND';
        $secondInvoice->save();

        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), array_merge($this->kpayPayload($fullTransactionId), [
                'invoice_id' => $secondInvoice->id,
            ]))
            ->assertSessionHasErrors('transaction_reference');

        $this->assertSame(1, Payment::query()->count());
        $this->assertSame('unpaid', $secondInvoice->fresh()->statusOption->key);
    }

    public function test_kpay_submission_rejects_stale_amount_and_uses_current_invoice_balance(): void
    {
        $this->invoice->update(['total_amount' => 76.50, 'due_amount' => 76.50]);
        $payload = $this->kpayPayload('0000001234567890');

        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), $payload)
            ->assertSessionHasErrors('amount');
        $this->assertSame(0, Payment::query()->count());

        $payload['amount'] = '76.50';
        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), $payload)
            ->assertSessionHasNoErrors();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('76.50', $payment->amount);
        $this->assertSame('pending', $payment->statusOption->key);
        $this->assertSame('0000001234567890', $payment->transaction_reference);
    }

    public function test_any_accountant_can_approve_pending_kpay_payment_enabling_receipt_and_dispensing(): void
    {
        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), $this->kpayPayload('KPAY-REF-APPROVE'))
            ->assertSessionHasNoErrors();
        $payment = Payment::query()->firstOrFail();

        $this->actingAs($this->secondAccountant)
            ->patch($this->roleRoute('role.payments.verify', $this->accountantSlug, ['payment' => $payment->id]), [
                'verification_notes' => 'Matched transaction history.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $payment->refresh();
        $this->assertSame('paid', $payment->statusOption->key);
        $this->assertSame($this->invoice->id, $payment->successful_invoice_id);
        $this->assertNull($payment->pending_invoice_id);
        $this->assertSame($this->secondAccountant->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        $this->assertSame('Matched transaction history.', $payment->verification_notes);
        $this->assertNotNull($payment->receipt_branding_snapshot);
        $this->assertSame('paid', $this->invoice->fresh()->statusOption->key);
        $this->assertEquals(100, (float) $this->invoice->fresh()->paid_amount);
        $this->assertEquals(0, (float) $this->invoice->fresh()->due_amount);
        $this->assertSame(1, $this->accountant->notifications()->where('data->event_key', 'payment:'.$payment->id.':verified')->count());

        $this->actingAs($this->accountant)
            ->get($this->roleRoute('role.payments.receipt', $this->accountantSlug, ['payment' => $payment->id]))
            ->assertOk()
            ->assertSee('KBZPay (KPay)')
            ->assertSee('KPAY-REF-APPROVE')
            ->assertSee('Transaction Reference')
            ->assertSee('100.00 MMK')
            ->assertSee('Print Receipt');

        $this->assertTrue(app(DispensingWorkflowService::class)->hasPaidInvoice($this->prescription));
        $this->actingAs($this->pharmacist)
            ->post($this->roleRoute('role.dispensings.store', $this->pharmacistSlug, ['prescription' => $this->prescription->id]))
            ->assertSessionHas('success');
        $this->assertSame(1, Dispensing::query()->count());
        $this->assertEquals(10, (float) $this->batch->refresh()->quantity_remaining);

        $this->actingAs($this->secondAccountant)
            ->patch($this->roleRoute('role.payments.verify', $this->accountantSlug, ['payment' => $payment->id]), [])
            ->assertSessionHasErrors('payment');
    }

    public function test_submitter_can_approve_own_pending_payment(): void
    {
        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), $this->kpayPayload('KPAY-REF-SELF'))
            ->assertSessionHasNoErrors();
        $payment = Payment::query()->firstOrFail();

        $this->actingAs($this->accountant)
            ->patch($this->roleRoute('role.payments.verify', $this->accountantSlug, ['payment' => $payment->id]), [])
            ->assertSessionHasNoErrors();

        $this->assertSame('paid', $payment->fresh()->statusOption->key);
        $this->assertSame($this->accountant->id, $payment->fresh()->verified_by);
    }

    public function test_rejection_records_reason_clears_pending_invoice_link_and_allows_resubmission(): void
    {
        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), $this->kpayPayload('KPAY-REF-REJECT'))
            ->assertSessionHasNoErrors();
        $payment = Payment::query()->firstOrFail();

        $this->actingAs($this->secondAccountant)
            ->patch($this->roleRoute('role.payments.reject', $this->accountantSlug, ['payment' => $payment->id]), [])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($this->secondAccountant)
            ->patch($this->roleRoute('role.payments.reject', $this->accountantSlug, ['payment' => $payment->id]), [
                'rejection_reason' => 'Transaction ID not found in KPay history.',
            ])
            ->assertSessionHasNoErrors();

        $payment->refresh();
        $this->assertSame('failed', $payment->statusOption->key);
        $this->assertNull($payment->pending_invoice_id);
        $this->assertNull($payment->successful_invoice_id);
        $this->assertSame('Transaction ID not found in KPay history.', $payment->verification_notes);
        $this->assertSame($this->secondAccountant->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        $this->assertSame('unpaid', $this->invoice->fresh()->statusOption->key);
        $this->assertEquals(100, (float) $this->invoice->fresh()->due_amount);

        $this->actingAs($this->accountant)
            ->get($this->roleRoute('role.payments.receipt', $this->accountantSlug, ['payment' => $payment->id]))
            ->assertNotFound();
        $this->actingAs($this->accountant)
            ->get($this->roleRoute('role.payments.show', $this->accountantSlug, ['payment' => $payment->id]))
            ->assertOk()
            ->assertSee('Rejection reason: Transaction ID not found in KPay history.');

        $this->assertFalse(app(DispensingWorkflowService::class)->hasPaidInvoice($this->prescription));

        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), $this->kpayPayload('KPAY-REF-RESUBMIT'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Payment::query()->count());
        $resubmission = Payment::query()->latest('id')->firstOrFail();
        $this->assertSame('pending', $resubmission->statusOption->key);
        $this->assertSame($this->invoice->id, $resubmission->pending_invoice_id);
    }

    public function test_pending_kpay_review_controls_remain_accountant_only(): void
    {
        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), $this->kpayPayload('KPAY-REF-PRIVATE'))
            ->assertSessionHasNoErrors();
        $payment = Payment::query()->firstOrFail();

        $this->actingAs($this->hospitalAdmin)
            ->get($this->roleRoute('role.payments.show', $this->hospitalAdminSlug, ['payment' => $payment->id]))
            ->assertOk()
            ->assertDontSee('Approve Payment')
            ->assertDontSee('Reject Payment');
        $this->actingAs($this->pharmacist)
            ->get($this->roleRoute('role.payments.show', $this->pharmacistSlug, ['payment' => $payment->id]))
            ->assertForbidden();
    }

    public function test_verified_kpay_is_included_in_general_revenue_report_but_not_cash_collection(): void
    {
        $this->actingAs($this->accountant)
            ->post($this->roleRoute('role.payments.store', $this->accountantSlug), $this->kpayPayload('KPAY-REF-REPORT'))
            ->assertSessionHasNoErrors();
        $payment = Payment::query()->firstOrFail();

        $this->assertSame(0.0, app(FinancialReports::class)->verifiedRevenueBetween(null, null, 'kpay'));
        $this->actingAs($this->accountant)
            ->patch($this->roleRoute('role.payments.verify', $this->accountantSlug, ['payment' => $payment->id]), [])
            ->assertSessionHasNoErrors();

        $this->assertEquals(100, app(FinancialReports::class)->verifiedRevenueBetween(null, null, 'kpay'));
        $this->assertEquals(0, app(FinancialReports::class)->verifiedRevenueBetween(null, null, 'cash'));

        $this->actingAs($this->accountant)
            ->get($this->roleRoute('role.reports.index', $this->accountantSlug, [
                'report' => 'revenue',
                'payment_method' => 'kpay',
            ]))
            ->assertOk()
            ->assertSee('KBZPay (KPay)')
            ->assertSee('100.00');

        $this->actingAs($this->accountant)
            ->get($this->roleRoute('role.reports.index', $this->accountantSlug, [
                'report' => 'cash-collection',
            ]))
            ->assertOk()
            ->assertSee('Daily Cash Collection Report')
            ->assertSee('0.00');
    }

    private function kpayPayload(string $transactionReference): array
    {
        return [
            'invoice_id' => $this->invoice->id,
            'amount' => '100.00',
            'payment_method_option_id' => $this->kpayMethod->id,
            'transaction_reference' => $transactionReference,
        ];
    }

    private function category(string $key, ?array $itemKeys = null): MasterDataCategory
    {
        $category = MasterDataCategory::create([
            'key' => $key,
            'name' => ucfirst(str_replace('-', ' ', $key)),
            'sort_order' => 1,
            'is_active' => true,
        ]);

        if ($itemKeys !== null) {
            foreach ($itemKeys as $index => $itemKey) {
                $this->item($category, $itemKey, ucfirst(str_replace('_', ' ', $itemKey)), $index + 1);
            }
        }

        return $category;
    }

    private function item(MasterDataCategory $category, string $key, ?string $label = null, int $sortOrder = 1): MasterDataItem
    {
        $label ??= ucfirst(str_replace('_', ' ', $key));

        return MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $category->id, 'key' => $key],
            [
                'value' => $label,
                'label' => $label,
                'sort_order' => $sortOrder,
                'is_active' => true,
            ],
        );
    }

    private function makeRole(string $name, array $permissions): Role
    {
        $role = Role::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        foreach ($permissions as $permissionName) {
            $permission = Permission::query()->firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            $role->givePermissionTo($permission);
        }

        return $role;
    }
}
