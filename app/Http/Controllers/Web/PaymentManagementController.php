<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentCreateRequest;
use App\Http\Requests\PaymentListRequest;
use App\Http\Requests\VerifyPaymentRequest;
use App\Models\Payment;
use App\Services\Payments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentManagementController extends Controller
{
    public function __construct(private Payments $payments)
    {
        parent::__construct($payments);
    }

    public function listing(PaymentListRequest $request): View
    {
        $this->authorize('viewAny', Payment::class);
        return view('payments.index', [
            'payments' => $this->payments->paginatedPayments($request->validated()),
            'filters' => $request->validated(),
        ]);
    }

    public function createPaymentPage(Request $request): View
    {
        $this->authorize('create', Payment::class);
        return view('payments.create', [
            'invoices' => $this->payments->payableInvoices(),
            'methods' => $this->payments->paymentMethods(),
            'selectedInvoiceId' => $request->integer('invoice_id'),
        ]);
    }

    public function recordPayment(PaymentCreateRequest $request): RedirectResponse
    {
        $this->authorize('create', Payment::class);
        $payment = $this->payments->createForInvoice(
            (int) $request->validated('invoice_id'),
            (int) $request->validated('payment_method_option_id'),
            (float) $request->validated('amount'),
            $request->validated('transaction_reference'),
            $request->validated('notes'),
            $request->user(),
        );
        return redirect()->route('role.payments.show', [
            'roleSlug' => $request->route('roleSlug'), 'payment' => $payment,
        ])->with('success', $payment->statusOption?->key === 'pending'
            ? 'Bank transfer submitted for verification.'
            : 'Payment confirmed successfully.');
    }

    public function showPayment(Request $request, string $roleSlug, Payment $payment): View
    {
        $this->authorize('view', $payment);
        $payment->load(['invoice.patient', 'invoice.statusOption', 'paymentMethodOption', 'statusOption', 'receiver', 'verifier']);
        return view('payments.show', compact('payment'));
    }

    public function verifyPayment(VerifyPaymentRequest $request, string $roleSlug, Payment $payment): RedirectResponse
    {
        $this->authorize('verify', $payment);
        $this->payments->verifyBankTransfer(
            (int) $payment->getKey(),
            $request->validated('decision'),
            $request->validated('verification_notes'),
            $request->user(),
        );
        return back()->with('success', $request->validated('decision') === 'approve'
            ? 'Bank transfer verified and invoice marked paid.'
            : 'Bank transfer declined; invoice is unpaid again.');
    }
}
