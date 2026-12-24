<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\InvoiceCreateRequest;
use App\Http\Requests\InvoiceListRequest;
use App\Models\Invoice;
use App\Services\Invoices;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(private Invoices $invoices, private Payments $payments)
    {
        parent::__construct($invoices);
    }

    public function listing(InvoiceListRequest $request): View
    {
        $this->authorize('viewAny', Invoice::class);
        $filters = $request->validated();
        $canRecordPayment = $request->user()->can('payments.create');

        return view('invoices.index', [
            'invoices' => $this->invoices->paginatedInvoices($filters),
            'billableVisits' => $this->invoices->billableVisits($filters),
            'statuses' => $this->invoices->invoiceStatusOptions(),
            'filters' => $filters,
            'canRecordPayment' => $canRecordPayment,
            'payableInvoiceIds' => $canRecordPayment ? $this->payments->payableInvoices()->pluck('id')->all() : [],
        ]);
    }

    public function createInvoicePage(Request $request): View
    {
        $this->authorize('create', Invoice::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        return view('invoices.create', [
            'visits' => $this->invoices->billableVisits($filters),
            'filters' => $filters,
        ]);
    }

    public function storeInvoice(InvoiceCreateRequest $request): RedirectResponse
    {
        $this->authorize('create', Invoice::class);
        $invoice = $this->invoices->createForVisit((int) $request->validated('patient_visit_id'), $request->user());

        return redirect()->route('role.invoices.show', [
            'roleSlug' => $request->route('roleSlug'),
            'invoice' => $invoice,
        ])->with('success', 'Invoice created successfully.');
    }

    public function showInvoice(Request $request, string $roleSlug, Invoice $invoice): View
    {
        $this->authorize('view', $invoice);
        $invoice = $this->invoices->findInvoiceDetails((int) $invoice->getKey());
        abort_unless($invoice, 404);

        return view('invoices.show', compact('invoice'));
    }
}
