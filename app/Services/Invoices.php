<?php

namespace App\Services;

use App\Contracts\InvoiceInterface;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Invoices extends Common
{
    public function __construct(
        protected InvoiceInterface $invoices,
        protected InvoiceStatusResolver $statuses,
    ) {
        parent::__construct($invoices);
    }

    public function paginatedInvoices(array $filters = [])
    {
        return $this->invoices->paginatedInvoices($filters);
    }

    public function billableVisits(array $filters = [])
    {
        return $this->invoices->billableVisits($filters);
    }

    public function invoiceStatusOptions()
    {
        return $this->invoices->invoiceStatusOptions();
    }

    public function findInvoiceDetails(int $id): ?Invoice
    {
        return $this->invoices->findInvoiceDetails($id);
    }

    public function createForVisit(int $visitId, User $actor): Invoice
    {
        try {
            $invoice = $this->invoices->transaction(function () use ($visitId, $actor): Invoice {
                $visit = $this->invoices->lockCompletedVisit($visitId);
                if (! $visit) {
                    throw ValidationException::withMessages(['patient_visit_id' => 'Only completed visits can be invoiced.']);
                }

                $consultation = $this->invoices->lockUnbilledConsultation($visitId);
                $dispensingItems = $this->invoices->lockUnbilledDispensingItems($visitId);
                if (! $consultation && $dispensingItems->isEmpty()) {
                    throw ValidationException::withMessages(['patient_visit_id' => 'This visit has no unbilled consultation or completed dispensing items.']);
                }

                $items = [];
                if ($consultation) {
                    $fee = round((float) ($consultation->consultation_fee ?? $consultation->doctorProfile?->consultation_fee ?? 0), 2);
                    if ($consultation->consultation_fee === null) {
                        $consultation->forceFill(['consultation_fee' => $fee])->save();
                    }
                    $doctorName = $consultation->doctorProfile?->staff?->full_name ?? 'Attending doctor';
                    $items[] = [
                        'consultation_id' => $consultation->getKey(),
                        'item_description' => 'Consultation fee — '.$doctorName,
                        'quantity' => 1,
                        'unit_price' => $fee,
                        'subtotal' => $fee,
                    ];
                }
                foreach ($dispensingItems as $dispensingItem) {
                    $items[] = [
                        'dispensing_item_id' => $dispensingItem->getKey(),
                        'item_description' => $dispensingItem->medicine?->medicine_name ?? $dispensingItem->medicineBatch?->medicine?->medicine_name ?? 'Dispensed medicine',
                        'quantity' => $dispensingItem->quantity_dispensed,
                        'unit_price' => $dispensingItem->unit_price,
                        'subtotal' => $dispensingItem->subtotal,
                    ];
                }

                $subtotal = round(array_sum(array_map(fn (array $item) => (float) $item['subtotal'], $items)), 2);
                $code = $this->newInvoiceCode();

                return $this->invoices->createWithItems([
                    'invoice_code' => $code,
                    'patient_id' => $visit->patient_id,
                    'patient_visit_id' => $visit->getKey(),
                    'invoice_date' => now(),
                    'subtotal' => $subtotal,
                    'discount_amount' => 0,
                    'tax_amount' => 0,
                    'total_amount' => $subtotal,
                    'paid_amount' => 0,
                    'due_amount' => $subtotal,
                    'status_option_id' => $this->statuses->unpaid()->getKey(),
                    'created_by' => $actor->getKey(),
                ], $items);
            });

            try {
                app(AccountantNotifications::class)->invoiceCreated($invoice);
            } catch (\Throwable $exception) {
                report($exception);
            }

            return $invoice;
        } catch (QueryException $exception) {
            $message = strtolower($exception->getMessage());
            if (str_contains($message, 'invoice_items_consultation_id_unique')
                || str_contains($message, 'invoice_items_dispensing_item_id_unique')
                || str_contains($message, 'invoice_items.consultation_id')
                || str_contains($message, 'invoice_items.dispensing_item_id')) {
                throw ValidationException::withMessages(['patient_visit_id' => 'One or more charges for this visit have already been invoiced.']);
            }

            throw $exception;
        }
    }

    private function newInvoiceCode(): string
    {
        do {
            $code = 'INV-'.Str::upper(Str::random(10));
        } while ($this->invoices->invoiceCodeExists($code));

        return $code;
    }
}
