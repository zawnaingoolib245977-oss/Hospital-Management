<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentCreateRequest;
use App\Http\Requests\PaymentListRequest;
use App\Http\Requests\PaymentRejectRequest;
use App\Http\Requests\PaymentVerifyRequest;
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
        $canSubmitKPay = $request->user()?->can('submitKPay', Payment::class) === true;
        $methods = $this->payments->paymentMethods();
        if (! $canSubmitKPay) {
            $methods = $methods->where('key', 'cash')->values();
        }
        return view('payments.create', [
            'invoices' => $this->payments->payableInvoices(),
            'methods' => $methods,
            'selectedInvoiceId' => (int) $request->old('invoice_id', $request->integer('invoice_id')),
            'canSubmitKPay' => $canSubmitKPay,
        ]);
    }

    public function recordPayment(PaymentCreateRequest $request): RedirectResponse
    {
        $this->authorize('create', Payment::class);
        $method = $this->payments->paymentMethods()->firstWhere('id', (int) $request->validated('payment_method_option_id'));

        if ($method?->key === 'kpay') {
            $this->authorize('submitKPay', Payment::class);
            $payment = $this->payments->submitKPayForInvoice(
                (int) $request->validated('invoice_id'),
                (int) $method->getKey(),
                (float) $request->validated('amount'),
                (string) $request->validated('transaction_reference'),
                $request->validated('notes'),
                $request->user(),
            );

            return redirect()->route('role.payments.show', [
                'roleSlug' => $request->route('roleSlug'), 'payment' => $payment,
            ])->with('success', 'KPay payment submitted for verification.');
        }

        $payment = $this->payments->createForInvoice(
            (int) $request->validated('invoice_id'),
            (int) $request->validated('payment_method_option_id'),
            (float) $request->validated('amount'),
            $request->validated('notes'),
            $request->user(),
        );
        return redirect()->route('role.payments.show', [
            'roleSlug' => $request->route('roleSlug'), 'payment' => $payment,
        ])->with('success', 'Cash payment recorded successfully.');
    }

    public function verifyPayment(PaymentVerifyRequest $request, string $roleSlug, Payment $payment): RedirectResponse
    {
        $this->authorize('verifyPayment', $payment);
        $this->payments->verifyPayment(
            $payment,
            $request->user(),
            $request->validated('verification_notes'),
        );

        return redirect()->route('role.payments.show', [
            'roleSlug' => $roleSlug, 'payment' => $payment,
        ])->with('success', 'KPay payment verified successfully.');
    }

    public function rejectPayment(PaymentRejectRequest $request, string $roleSlug, Payment $payment): RedirectResponse
    {
        $this->authorize('verifyPayment', $payment);
        $this->payments->rejectPendingPayment(
            $payment,
            $request->user(),
            (string) $request->validated('rejection_reason'),
        );

        return redirect()->route('role.payments.show', [
            'roleSlug' => $roleSlug, 'payment' => $payment,
        ])->with('success', 'KPay payment rejected.');
    }

    public function showPayment(Request $request, string $roleSlug, Payment $payment): View
    {
        $this->authorize('view', $payment);
        $payment->load(['invoice.patient', 'invoice.statusOption', 'paymentMethodOption', 'statusOption', 'receiver', 'verifier']);
        return view('payments.show', compact('payment'));
    }

    public function showReceipt(string $roleSlug, Payment $payment): View
    {
        $this->authorize('view', $payment);
        $payment->load(['invoice.patient', 'invoice.items', 'paymentMethodOption', 'statusOption', 'receiver', 'verifier']);

        abort_unless(
            $payment->statusOption?->key === 'paid'
                && $payment->successful_invoice_id !== null
                && (int) $payment->successful_invoice_id === (int) $payment->invoice_id,
            404,
        );

        return view('payments.receipt', compact('payment'));
    }

}
