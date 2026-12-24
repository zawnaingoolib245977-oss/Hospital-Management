<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\DoctorProfile;
use App\Models\Invoice;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Payment;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Dispensing;
use App\Models\DispensingItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\InAppAlert;
use App\Services\Invoices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvoiceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_completed_consultation_is_invoiced_with_fee_snapshot_and_correct_balances(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['invoices.view', 'invoices.create']);
        $this->statusOption('invoice-status', 'unpaid');
        [$patient, $doctor, $visit, $consultation] = $this->completedConsultation(125.50);

        $this->actingAs($accountant)->post($this->roleRoute('role.invoices.store', 'accountant'), [
            'patient_visit_id' => $visit->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $invoice = Invoice::query()->with('items')->firstOrFail();
        $invoiceAlert = $accountant->notifications()->where('type', InAppAlert::class)->firstOrFail();
        $this->assertSame('invoice:'.$invoice->id.':created', $invoiceAlert->data['event_key']);
        $this->assertSame('Invoice created', $invoiceAlert->data['title']);
        $this->assertStringContainsString($invoice->invoice_code, $invoiceAlert->data['message']);
        $this->assertStringContainsString($patient->full_name, $invoiceAlert->data['message']);
        $this->assertStringContainsString('125.50', $invoiceAlert->data['message']);
        $this->assertSame('/accountant/invoices/'.$invoice->id, $invoiceAlert->data['action_url']);
        $this->assertEquals(125.50, (float) $invoice->subtotal);
        $this->assertEquals(125.50, (float) $invoice->total_amount);
        $this->assertEquals(0, (float) $invoice->paid_amount);
        $this->assertEquals(125.50, (float) $invoice->due_amount);
        $this->assertSame('unpaid', $invoice->statusOption->key);
        $this->assertEquals(125.50, (float) $invoice->items->first()->unit_price);
        $this->actingAs($accountant)
            ->get($this->roleRoute('role.invoices.show', 'accountant', ['invoice' => $invoice->id]))
            ->assertOk()
            ->assertSee('125.50 MMK')
            ->assertSee('Total Amount')
            ->assertSee('Paid Amount')
            ->assertDontSee('Due');

        $doctor->update(['consultation_fee' => 300]);
        $this->assertEquals(125.50, (float) $invoice->fresh()->items->first()->unit_price);

        $this->actingAs($accountant)->post($this->roleRoute('role.invoices.store', 'accountant'), [
            'patient_visit_id' => $visit->id,
        ])->assertSessionHasErrors('patient_visit_id');
        $this->assertSame(1, Invoice::query()->count());
        $this->assertSame(1, $accountant->notifications()->where('data->event_key', 'invoice:'.$invoice->id.':created')->count());
    }

    public function test_only_users_with_invoice_permissions_can_access_billing_pages(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['invoices.view']);
        $this->actingAs($accountant)->get($this->roleRoute('role.invoices.index', 'accountant'))->assertOk();
        $this->actingAs($accountant)->get($this->roleRoute('role.invoices.create', 'accountant'))->assertForbidden();

        $patient = $this->patient();
        $invoice = Invoice::query()->create([
            'invoice_code' => 'INV-TEST-001', 'patient_id' => $patient->id,
            'invoice_date' => now(), 'subtotal' => 0, 'discount_amount' => 0,
            'tax_amount' => 0, 'total_amount' => 0, 'paid_amount' => 0, 'due_amount' => 0,
            'status_option_id' => $this->statusOption('invoice-status', 'unpaid')->id,
        ]);
        $user = User::factory()->create();
        $this->actingAs($user)->get($this->roleRoute('role.invoices.show', 'accountant', ['invoice' => $invoice->id]))->assertForbidden();
    }

    public function test_invoice_list_shows_paid_and_unpaid_invoices_and_inline_billable_visit_details(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['invoices.view', 'invoices.create']);
        $paidStatus = $this->statusOption('invoice-status', 'paid');
        $unpaidStatus = $this->statusOption('invoice-status', 'unpaid');

        foreach ([[$paidStatus, 'INV-PAID-LIST'], [$unpaidStatus, 'INV-UNPAID-LIST']] as [$status, $code]) {
            Invoice::query()->create([
                'invoice_code' => $code,
                'patient_id' => $this->patient()->id,
                'invoice_date' => now(),
                'subtotal' => 10,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => 10,
                'paid_amount' => $status->key === 'paid' ? 10 : 0,
                'due_amount' => $status->key === 'paid' ? 0 : 10,
                'status_option_id' => $status->id,
            ]);
        }

        [$patient, $doctor, $visit, $consultation] = $this->completedConsultation(125.50);
        $patient->update(['full_name' => 'Inline Billing Patient']);
        $visit->update(['visit_code' => 'VIS-INLINE-BILLING']);
        $doctor->staff->update(['full_name' => 'Dr Inline Billing']);

        $medicine = Medicine::query()->create([
            'medicine_code' => 'MED-'.str()->upper(str()->random(8)),
            'medicine_name' => 'Inline Dispensed Medicine',
            'unit_of_measure' => 'tablet',
        ]);
        $batch = MedicineBatch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'BATCH-'.str()->upper(str()->random(6)),
            'expiry_date' => now()->addYear()->toDateString(),
            'selling_price' => 7.25,
            'quantity_received' => 100,
            'quantity_remaining' => 100,
        ]);
        $prescription = Prescription::query()->create([
            'prescription_code' => 'RX-'.str()->upper(str()->random(8)),
            'consultation_id' => $consultation->id,
            'doctor_profile_id' => $doctor->id,
            'prescribed_at' => now(),
            'status_option_id' => $this->statusOption('prescription-status', 'issued')->id,
        ]);
        $prescriptionItem = PrescriptionItem::query()->create([
            'prescription_id' => $prescription->id,
            'medicine_id' => $medicine->id,
            'dosage' => '1',
            'frequency' => 'daily',
            'quantity' => 4,
        ]);
        Dispensing::query()->create([
            'dispensing_code' => 'DSP-'.str()->upper(str()->random(8)),
            'prescription_id' => $prescription->id,
            'dispensed_at' => now(),
            'status_option_id' => $this->statusOption('dispensing-status', 'completed')->id,
            'dispensed_by' => $accountant->id,
        ])->items()->create([
            'prescription_item_id' => $prescriptionItem->id,
            'medicine_id' => $medicine->id,
            'medicine_batch_id' => $batch->id,
            'quantity_dispensed' => 4,
            'unit_price' => 7.25,
            'subtotal' => 29,
        ]);

        $this->actingAs($accountant)
            ->get($this->roleRoute('role.invoices.index', 'accountant'))
            ->assertOk()
            ->assertSeeText('INV-PAID-LIST')
            ->assertSeeText('INV-UNPAID-LIST')
            ->assertSeeText('Inline Billing Patient')
            ->assertSeeText('VIS-INLINE-BILLING')
            ->assertSeeText('Dr Inline Billing')
            ->assertSeeText('Inline Dispensed Medicine')
            ->assertSeeText('4')
            ->assertSee('name="patient_visit_id" value="'.$visit->id.'"', false)
            ->assertDontSee(route('role.invoices.create', ['roleSlug' => 'accountant']));
    }

    public function test_incomplete_consultations_cannot_be_invoiced(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['invoices.create']);
        [, , $visit] = $this->completedConsultation(90);
        $visit->update(['status_option_id' => $this->statusOption('visit-status', 'waiting')->id]);

        $this->actingAs($accountant)->post($this->roleRoute('role.invoices.store', 'accountant'), [
            'patient_visit_id' => $visit->id,
        ])->assertSessionHasErrors('patient_visit_id');
        $this->assertSame(0, Invoice::query()->count());
    }

    public function test_invoice_notification_is_not_persisted_when_outer_transaction_rolls_back(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['invoices.view', 'invoices.create']);
        $this->statusOption('invoice-status', 'unpaid');
        [$patient, , $visit] = $this->completedConsultation(80);
        DB::beginTransaction();
        try {
            app(Invoices::class)->createForVisit((int) $visit->id, $accountant);
            $this->assertSame(0, $accountant->notifications()->where('type', InAppAlert::class)->count());
        } finally {
            DB::rollBack();
        }
        $this->assertSame(0, Invoice::query()->count());
        $this->assertSame(0, $accountant->notifications()->where('type', InAppAlert::class)->count());
    }

    public function test_invoice_uses_completed_dispensing_values_and_ignores_undispensed_prescriptions(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['invoices.create']);
        $this->statusOption('invoice-status', 'unpaid');
        [$patient, $doctor, $visit, $consultation] = $this->completedConsultation(75);
        $medicine = Medicine::query()->create([
            'medicine_code' => 'MED-'.str()->upper(str()->random(8)),
            'medicine_name' => 'Dispensed Medicine', 'unit_of_measure' => 'tablet',
        ]);
        $batch = MedicineBatch::query()->create([
            'medicine_id' => $medicine->id, 'batch_number' => 'BATCH-'.str()->upper(str()->random(6)),
            'expiry_date' => now()->addYear()->toDateString(), 'selling_price' => 7.25,
            'quantity_received' => 100, 'quantity_remaining' => 100,
        ]);
        $prescription = Prescription::query()->create([
            'prescription_code' => 'RX-'.str()->upper(str()->random(8)), 'consultation_id' => $consultation->id,
            'doctor_profile_id' => $doctor->id, 'prescribed_at' => now(),
            'status_option_id' => $this->statusOption('prescription-status', 'issued')->id,
        ]);
        $prescriptionItem = PrescriptionItem::query()->create([
            'prescription_id' => $prescription->id, 'medicine_id' => $medicine->id,
            'dosage' => '1', 'frequency' => 'twice daily', 'quantity' => 5,
        ]);
        $dispensing = Dispensing::query()->create([
            'dispensing_code' => 'DSP-'.str()->upper(str()->random(8)), 'prescription_id' => $prescription->id,
            'dispensed_at' => now(), 'status_option_id' => $this->statusOption('dispensing-status', 'completed')->id,
            'dispensed_by' => $accountant->id,
        ]);
        $dispensed = DispensingItem::query()->create([
            'dispensing_id' => $dispensing->id, 'prescription_item_id' => $prescriptionItem->id,
            'medicine_id' => $medicine->id, 'medicine_batch_id' => $batch->id,
            'quantity_dispensed' => 3, 'unit_price' => 8.50, 'subtotal' => 25.50,
        ]);

        $this->actingAs($accountant)->post($this->roleRoute('role.invoices.store', 'accountant'), [
            'patient_visit_id' => $visit->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $invoice = Invoice::query()->with('items')->firstOrFail();
        $medicineLine = $invoice->items->firstWhere('dispensing_item_id', $dispensed->id);
        $this->assertNotNull($medicineLine);
        $this->assertEquals(3, (float) $medicineLine->quantity);
        $this->assertEquals(8.50, (float) $medicineLine->unit_price);
        $this->assertEquals(25.50, (float) $medicineLine->subtotal);
        $this->assertEquals(100.50, (float) $invoice->total_amount);

        $issuedOnly = $this->completedConsultation(40);
        $issuedRx = Prescription::query()->create([
            'prescription_code' => 'RX-'.str()->upper(str()->random(8)), 'consultation_id' => $issuedOnly[3]->id,
            'doctor_profile_id' => $issuedOnly[1]->id, 'prescribed_at' => now(),
            'status_option_id' => $this->statusOption('prescription-status', 'issued')->id,
        ]);
        PrescriptionItem::query()->create([
            'prescription_id' => $issuedRx->id, 'medicine_id' => $medicine->id,
            'dosage' => '1', 'frequency' => 'daily', 'quantity' => 99,
        ]);
        $this->actingAs($accountant)->post($this->roleRoute('role.invoices.store', 'accountant'), [
            'patient_visit_id' => $issuedOnly[2]->id,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $secondInvoice = Invoice::query()->where('patient_visit_id', $issuedOnly[2]->id)->with('items')->firstOrFail();
        $this->assertCount(1, $secondInvoice->items);
        $this->assertNull($secondInvoice->items->first()->dispensing_item_id);
        $this->assertEquals(40, (float) $secondInvoice->total_amount);
    }

    public function test_invoice_listing_shows_record_payment_only_for_eligible_unpaid_invoices_and_keeps_view_for_all(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['invoices.view', 'payments.create']);
        $unpaid = $this->invoiceWithStatus('unpaid', 40, 'INV-LIST-UNPAID');
        $paid = $this->invoiceWithStatus('paid', 50, 'INV-LIST-PAID');
        $pendingVerification = $this->invoiceWithStatus('unpaid', 60, 'INV-LIST-PENDING');
        $pendingPayment = Payment::query()->create([
            'payment_code' => 'PAY-LIST-PENDING',
            'invoice_id' => $pendingVerification->id,
            'pending_invoice_id' => $pendingVerification->id,
            'paid_at' => now(),
            'amount' => 60,
            'payment_method_option_id' => $this->statusOption('payment-method', 'kpay')->id,
            'received_by' => $accountant->id,
            'status_option_id' => $this->statusOption('payment-status', 'pending')->id,
        ]);
        $this->assertNotNull($pendingPayment->id);

        $paymentCreateUrl = $this->roleRoute('role.payments.create', 'accountant');
        $this->actingAs($accountant)
            ->get($this->roleRoute('role.invoices.index', 'accountant'))
            ->assertOk()
            ->assertSee('Record Payment')
            ->assertSee($paymentCreateUrl.'?invoice_id='.$unpaid->id, false)
            ->assertSee($this->roleRoute('role.invoices.show', 'accountant', ['invoice' => $unpaid->id]))
            ->assertSee($this->roleRoute('role.invoices.show', 'accountant', ['invoice' => $paid->id]))
            ->assertSee($this->roleRoute('role.invoices.show', 'accountant', ['invoice' => $pendingVerification->id]))
            ->assertDontSee($paymentCreateUrl.'?invoice_id='.$paid->id, false)
            ->assertDontSee($paymentCreateUrl.'?invoice_id='.$pendingVerification->id, false);

        $this->actingAs($accountant)
            ->get($this->roleRoute('role.invoices.show', 'accountant', ['invoice' => $unpaid->id]))
            ->assertOk()
            ->assertDontSee($paymentCreateUrl, false);
    }

    public function test_invoice_listing_hides_record_payment_without_payments_create_permission(): void
    {
        $viewer = $this->userWithPermissions('Accountant', ['invoices.view']);
        $unpaid = $this->invoiceWithStatus('unpaid', 20, 'INV-VIEW-ONLY');

        $this->actingAs($viewer)
            ->get($this->roleRoute('role.invoices.index', 'accountant'))
            ->assertOk()
            ->assertDontSee('Record Payment')
            ->assertDontSee($this->roleRoute('role.payments.create', 'accountant'), false)
            ->assertSee($this->roleRoute('role.invoices.show', 'accountant', ['invoice' => $unpaid->id]));
    }

    public function test_record_payment_from_invoice_listing_reaches_payment_workflow_and_marks_invoice_paid(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['invoices.view', 'payments.create']);
        $unpaid = $this->invoiceWithStatus('unpaid', 75, 'INV-LIST-PAY');
        $this->statusOption('invoice-status', 'paid');
        $cash = $this->statusOption('payment-method', 'cash');
        $this->statusOption('payment-status', 'paid');
        $paymentCreateUrl = $this->roleRoute('role.payments.create', 'accountant', ['invoice_id' => $unpaid->id]);

        $this->actingAs($accountant)
            ->get($this->roleRoute('role.invoices.index', 'accountant'))
            ->assertOk()
            ->assertSee($paymentCreateUrl, false);

        $this->actingAs($accountant)
            ->get($paymentCreateUrl)
            ->assertOk()
            ->assertSee('data-full-amount="75.00"', false);

        $this->actingAs($accountant)->post($this->roleRoute('role.payments.store', 'accountant'), [
            'invoice_id' => $unpaid->id,
            'amount' => '75.00',
            'payment_method_option_id' => $cash->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('paid', $unpaid->fresh()->statusOption->key);
        $this->assertEquals(75, (float) $unpaid->fresh()->paid_amount);
        $this->assertSame(1, Payment::query()->where('invoice_id', $unpaid->id)->count());

        $this->actingAs($accountant)
            ->get($this->roleRoute('role.invoices.index', 'accountant'))
            ->assertOk()
            ->assertDontSee($paymentCreateUrl, false)
            ->assertSee($this->roleRoute('role.invoices.show', 'accountant', ['invoice' => $unpaid->id]));
    }

    public function test_completed_visits_ready_for_invoicing_section_is_rendered_above_invoice_listing(): void
    {
        $accountant = $this->userWithPermissions('Accountant', ['invoices.view', 'invoices.create']);
        $invoice = $this->invoiceWithStatus('unpaid', 40, 'INV-ORDER-TEST');
        [, , $visit] = $this->completedConsultation(90);
        $visit->update(['visit_code' => 'VIS-ORDER-TEST']);

        $response = $this->actingAs($accountant)
            ->get($this->roleRoute('role.invoices.index', 'accountant'))
            ->assertOk()
            ->assertSee('Completed Visits Ready for Invoicing')
            ->assertSee('VIS-ORDER-TEST')
            ->assertSee('INV-ORDER-TEST')
            ->assertSee('name="patient_visit_id" value="'.$visit->id.'"', false)
            ->assertSee('name="date_from"', false)
            ->assertSee($this->roleRoute('role.invoices.show', 'accountant', ['invoice' => $invoice->id]));

        $html = $response->getContent();
        $completedVisitsHeading = strpos($html, 'id="billable-visits-heading"');
        $billableVisitRow = strpos($html, 'VIS-ORDER-TEST');
        $invoiceListingHeader = strpos($html, '<th class="px-5 py-4">Invoice</th>');
        $invoiceRow = strpos($html, 'INV-ORDER-TEST');

        $this->assertNotFalse($completedVisitsHeading);
        $this->assertNotFalse($billableVisitRow);
        $this->assertNotFalse($invoiceListingHeader);
        $this->assertNotFalse($invoiceRow);
        $this->assertLessThan($invoiceListingHeader, $completedVisitsHeading);
        $this->assertLessThan($invoiceRow, $billableVisitRow);
    }

    public function test_completed_visits_section_remains_hidden_without_invoices_create_permission(): void
    {
        $viewer = $this->userWithPermissions('Accountant', ['invoices.view']);
        $invoice = $this->invoiceWithStatus('unpaid', 15, 'INV-VIEWER-ORDER');
        [, , $visit] = $this->completedConsultation(90);
        $visit->update(['visit_code' => 'VIS-VIEWER-ORDER']);

        $this->actingAs($viewer)
            ->get($this->roleRoute('role.invoices.index', 'accountant'))
            ->assertOk()
            ->assertSee('INV-VIEWER-ORDER')
            ->assertSee('name="date_from"', false)
            ->assertDontSee('Completed Visits Ready for Invoicing')
            ->assertDontSee('Create Invoice')
            ->assertDontSee('VIS-VIEWER-ORDER');
    }

    private function invoiceWithStatus(string $statusKey, float $amount, string $code): Invoice
    {
        return Invoice::query()->create([
            'invoice_code' => $code,
            'patient_id' => $this->patient()->id,
            'invoice_date' => now(),
            'subtotal' => $amount,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => $amount,
            'paid_amount' => $statusKey === 'paid' ? $amount : 0,
            'due_amount' => $statusKey === 'paid' ? 0 : $amount,
            'status_option_id' => $this->statusOption('invoice-status', $statusKey)->id,
        ]);
    }

    private function completedConsultation(float $fee): array
    {
        $patient = $this->patient();
        $doctorUser = User::factory()->create();
        $staff = Staff::create(['user_id' => $doctorUser->id, 'employee_code' => 'EMP-'.str()->upper(str()->random(8)), 'full_name' => 'Dr Billing']);
        $doctor = DoctorProfile::create(['staff_id' => $staff->id, 'license_number' => 'LIC-'.str()->upper(str()->random(8)), 'consultation_fee' => $fee]);
        $visit = PatientVisit::create([
            'visit_code' => 'VIS-'.str()->upper(str()->random(8)), 'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id, 'visit_date' => now()->toDateString(), 'queue_number' => 1,
            'status_option_id' => $this->statusOption('visit-status', 'completed')->id,
        ]);
        $consultation = Consultation::create([
            'consultation_code' => 'CON-'.str()->upper(str()->random(8)), 'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $doctor->id, 'consulted_at' => now(),
        ]);

        return [$patient, $doctor, $visit, $consultation];
    }

    private function patient(): Patient
    {
        return Patient::create(['patient_code' => 'PT-'.str()->upper(str()->random(8)), 'full_name' => 'Invoice Test Patient']);
    }

    private function statusOption(string $categoryKey, string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()->firstOrCreate(['key' => $categoryKey], ['name' => $categoryKey, 'sort_order' => 1, 'is_active' => true]);
        return MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $category->id, 'key' => $key],
            ['value' => ucfirst($key), 'label' => ucfirst(str_replace('_', ' ', $key)), 'is_active' => true]
        );
    }

    private function userWithPermissions(string $roleName, array $permissions): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        foreach ($permissions as $permissionName) {
            $permission = Permission::query()->firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            $role->givePermissionTo($permission);
        }
        $user = User::factory()->create();
        $user->assignRole($role);
        return $user;
    }

    protected function roleRoute(string $name, string $slug, array $parameters = []): string
    {
        return route($name, array_merge(['roleSlug' => $slug], $parameters));
    }
}
