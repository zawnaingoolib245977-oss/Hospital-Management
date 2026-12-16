<?php

namespace App\Contracts;

use App\Models\Invoice;
use App\Models\PatientVisit;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface InvoiceInterface extends BaseInterface
{
    public function transaction(callable $callback): mixed;

    public function paginatedInvoices(array $filters = []): LengthAwarePaginator;

    public function billableVisits(array $filters = []): LengthAwarePaginator;

    public function lockCompletedVisit(int $visitId): ?PatientVisit;

    public function lockUnbilledConsultation(int $visitId): mixed;

    public function lockUnbilledDispensingItems(int $visitId): Collection;

    public function invoiceCodeExists(string $invoiceCode): bool;

    public function createWithItems(array $attributes, array $items): Invoice;

    public function findInvoiceDetails(int $invoiceId): ?Invoice;

    public function invoiceStatusOptions(): Collection;
}
