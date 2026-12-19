<?php

namespace App\Repositories;

use App\Contracts\InvoiceInterface;
use App\Models\Consultation;
use App\Models\Invoice;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\PatientVisit;
use App\Models\DispensingItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InvoiceRepository extends BaseRepository implements InvoiceInterface
{
    private const DETAIL_RELATIONS = [
        'patient:id,patient_code,full_name',
        'patientVisit:id,visit_code,visit_date,doctor_profile_id',
        'patientVisit.doctorProfile.staff.user',
        'items.service',
        'items.consultation.doctorProfile.staff.user',
        'items.dispensingItem.medicine',
        'items.dispensingItem.medicineBatch',
        'statusOption',
        'creator',
    ];

    public function __construct()
    {
        parent::__construct('Invoice');
    }

    public function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }

    public function paginatedInvoices(array $filters = []): LengthAwarePaginator
    {
        $query = Invoice::query()->with([
            'patient:id,patient_code,full_name',
            'patientVisit:id,visit_code,visit_date',
            'statusOption',
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(fn ($invoices) => $invoices
                ->where('invoice_code', 'like', '%'.$search.'%')
                ->orWhereHas('patient', fn ($patient) => $patient
                    ->where('full_name', 'like', '%'.$search.'%')
                    ->orWhere('patient_code', 'like', '%'.$search.'%'))
                ->orWhereHas('patientVisit', fn ($visit) => $visit
                    ->where('visit_code', 'like', '%'.$search.'%')));
        }

        if (! empty($filters['status'])) {
            $query->whereHas('statusOption', fn ($status) => $status->where('key', $filters['status']));
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('invoice_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('invoice_date', '<=', $filters['date_to']);
        }

        return $query->orderByDesc('invoice_date')->orderByDesc('id')->paginate(15)->withQueryString();
    }

    public function billableVisits(array $filters = []): LengthAwarePaginator
    {
        $query = PatientVisit::query()
            ->with([
                'patient:id,patient_code,full_name',
                'statusOption',
                'consultation:id,consultation_code,patient_visit_id,doctor_profile_id,consulted_at',
                'consultation.invoiceItem:id,consultation_id,invoice_id',
                'consultation.doctorProfile:id,staff_id,consultation_fee',
                'consultation.doctorProfile.staff:id,user_id,full_name,department_id',
                'consultation.doctorProfile.staff.user:id,first_name,middle_name,last_name',
                'consultation.prescription:id,consultation_id',
                'consultation.prescription.dispensing:id,prescription_id,status_option_id',
                'consultation.prescription.dispensing.statusOption',
                'consultation.prescription.dispensing.items:id,dispensing_id,medicine_id,medicine_batch_id,quantity_dispensed,unit_price,subtotal',
                'consultation.prescription.dispensing.items.invoiceItem:id,dispensing_item_id,invoice_id',
                'consultation.prescription.dispensing.items.medicine:id,medicine_name',
            ])
            ->whereHas('statusOption', fn ($status) => $status->where('key', 'completed'))
            ->whereHas('consultation', fn ($consultation) => $consultation
                ->whereNotNull('consulted_at')
                ->where(function ($sources): void {
                    $sources->whereDoesntHave('invoiceItem')
                        ->orWhereHas('prescription.dispensing', fn ($dispensing) => $dispensing
                            ->whereHas('statusOption', fn ($status) => $status->where('key', 'completed'))
                            ->whereHas('items', fn ($items) => $items->whereDoesntHave('invoiceItem')));
                }));

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(fn ($visits) => $visits
                ->where('visit_code', 'like', '%'.$search.'%')
                ->orWhereHas('patient', fn ($patient) => $patient
                    ->where('full_name', 'like', '%'.$search.'%')
                    ->orWhere('patient_code', 'like', '%'.$search.'%')));
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('visit_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('visit_date', '<=', $filters['date_to']);
        }

        return $query->orderByDesc('visit_date')->orderByDesc('id')->paginate(15)->withQueryString();
    }

    public function lockCompletedVisit(int $visitId): ?PatientVisit
    {
        return PatientVisit::query()
            ->whereKey($visitId)
            ->whereHas('statusOption', fn ($status) => $status->where('key', 'completed'))
            ->lockForUpdate()
            ->first();
    }

    public function lockUnbilledConsultation(int $visitId): ?Consultation
    {
        return Consultation::query()
            ->with(['doctorProfile.staff.user'])
            ->where('patient_visit_id', $visitId)
            ->whereNotNull('consulted_at')
            ->whereDoesntHave('invoiceItem')
            ->lockForUpdate()
            ->first();
    }

    public function lockUnbilledDispensingItems(int $visitId): Collection
    {
        return DispensingItem::query()
            ->with(['medicine', 'medicineBatch'])
            ->whereDoesntHave('invoiceItem')
            ->whereHas('dispensing', fn ($dispensing) => $dispensing
                ->whereHas('statusOption', fn ($status) => $status->where('key', 'completed'))
                ->whereHas('prescription.consultation', fn ($consultation) => $consultation
                    ->where('patient_visit_id', $visitId)))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function invoiceCodeExists(string $invoiceCode): bool
    {
        return Invoice::query()->where('invoice_code', $invoiceCode)->exists();
    }

    public function createWithItems(array $attributes, array $items): Invoice
    {
        $invoice = Invoice::query()->create($attributes);
        $invoice->items()->createMany($items);

        return $invoice->refresh()->load(self::DETAIL_RELATIONS);
    }

    public function findInvoiceDetails(int $invoiceId): ?Invoice
    {
        return Invoice::query()->with(self::DETAIL_RELATIONS)->find($invoiceId);
    }

    public function invoiceStatusOptions(): Collection
    {
        return MasterDataItem::query()
            ->whereHas('category', fn ($category) => $category->where('key', 'invoice-status'))
            ->whereIn('key', ['paid', 'unpaid'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }
}
