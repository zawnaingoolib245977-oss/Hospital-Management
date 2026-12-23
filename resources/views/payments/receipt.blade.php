<!DOCTYPE html>
@php
    $receiptBranding = $payment->receipt_branding_snapshot ?? [
        'website_name' => 'ZENVORA', 'tagline' => 'Intelligent Healthcare. Better Tomorrow.',
        'logo_path' => null, 'receipt_footer_text' => 'Thank you for choosing ZENVORA. We appreciate your trust in our care.',
    ];
    $receiptImagePath = $receiptBranding['logo_path'] ?? $receiptBranding['favicon_path'] ?? null;
    $receiptLogo = $receiptImagePath ? \Illuminate\Support\Facades\Storage::disk('public')->url($receiptImagePath) : asset('favicon.svg');
@endphp
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $payment->payment_code }} | {{ $receiptBranding['website_name'] }}</title>
    <style>
        :root { color-scheme: light; font-family: Arial, Helvetica, sans-serif; color: #17212b; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f7; padding: 32px 16px; }
        .receipt { width: min(100%, 760px); min-height: 880px; margin: 0 auto; padding: 54px 60px; background: #fff; border: 1px solid #dce5e8; box-shadow: 0 18px 55px #12304412; }
        .brand { display: flex; align-items: center; gap: 16px; padding-bottom: 28px; border-bottom: 2px solid #117d73; }
        .brand img { width: 56px; height: 56px; }
        .brand-name { margin: 0; color: #0e625d; font-size: 25px; letter-spacing: .12em; }
        .tagline { margin: 5px 0 0; color: #64747c; font-size: 13px; }
        .heading { display: flex; justify-content: space-between; gap: 20px; align-items: end; margin: 38px 0 28px; }
        h2 { margin: 0; font-size: 24px; }
        .receipt-number { color: #64747c; font-size: 13px; text-align: right; }
        .receipt-number strong { display: block; margin-top: 5px; color: #17212b; font-size: 15px; }
        .section { margin-top: 26px; }
        .section-title { margin: 0 0 14px; color: #117d73; font-size: 11px; letter-spacing: .12em; text-transform: uppercase; }
        .details { display: grid; grid-template-columns: 1fr 1fr; border-top: 1px solid #e4eaed; }
        .detail { padding: 14px 12px 14px 0; border-bottom: 1px solid #e4eaed; }
        .label { display: block; margin-bottom: 5px; color: #718087; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; }
        .value { font-size: 14px; font-weight: 600; overflow-wrap: anywhere; }
        .charges-wrap { overflow-x: auto; border: 1px solid #e1e8eb; border-radius: 7px; }
        .charges { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .charges th { padding: 11px 10px; color: #52636b; background: #f4f8f9; font-size: 10px; letter-spacing: .06em; text-align: left; text-transform: uppercase; }
        .charges td { padding: 12px 10px; border-top: 1px solid #e7edef; color: #26343b; font-size: 12px; vertical-align: top; overflow-wrap: anywhere; }
        .charges .description { width: 48%; }
        .charges .quantity { width: 14%; text-align: right; white-space: nowrap; }
        .charges .unit-price, .charges .line-total { width: 19%; text-align: right; white-space: nowrap; }
        .charges .empty { padding: 20px 12px; color: #718087; text-align: center; }
        .summary { width: min(100%, 360px); margin: 16px 0 0 auto; }
        .summary-row { display: flex; justify-content: space-between; gap: 16px; padding: 8px 0; color: #52636b; font-size: 13px; }
        .summary-row strong { color: #17212b; font-weight: 600; text-align: right; white-space: nowrap; }
        .summary-row.total { margin-top: 4px; padding-top: 12px; border-top: 1px solid #dfe7ea; color: #17212b; font-size: 14px; font-weight: 700; }
        .amount { display: flex; justify-content: space-between; align-items: center; margin-top: 34px; padding: 22px 24px; color: #fff; background: #117d73; border-radius: 8px; }
        .amount span { font-size: 13px; }
        .amount strong { font-size: 25px; }
        .thanks { margin: 38px 0 0; text-align: center; color: #64747c; font-size: 14px; }
        .actions { width: min(100%, 760px); margin: 18px auto 0; display: flex; gap: 10px; }
        .actions a, .actions button { display: inline-block; padding: 11px 16px; border: 1px solid #117d73; border-radius: 6px; color: #117d73; background: #fff; text-decoration: none; font-size: 14px; cursor: pointer; }
        .actions button { color: #fff; background: #117d73; }
        @page { size: A4; margin: 14mm; }
        @media print {
            body { padding: 0; background: #fff; }
            .receipt { width: 100%; min-height: 0; padding: 4mm 2mm; border: 0; box-shadow: none; }
            .actions { display: none !important; }
            .amount { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .charges-wrap { overflow: visible; }
            .charges { table-layout: fixed; }
            .charges thead { display: table-header-group; }
            .charges tr { break-inside: avoid; page-break-inside: avoid; }
            .section-title { break-after: avoid-page; page-break-after: avoid; }
            .summary, .amount { break-inside: avoid; page-break-inside: avoid; }
        }
        @media (max-width: 560px) {
            .receipt { min-height: 0; padding: 30px 24px; }
            .details { grid-template-columns: 1fr; }
            .heading { align-items: start; flex-direction: column; }
            .receipt-number { text-align: left; }
            .charges th, .charges td { padding: 9px 6px; font-size: 10px; }
            .charges .description { width: 42%; }
            .charges .quantity { width: 15%; }
            .charges .unit-price, .charges .line-total { width: 21.5%; }
            .summary { width: 100%; }
        }
    </style>
</head>
<body>
    <main class="receipt">
        <header class="brand">
            <img src="{{ $receiptLogo }}" alt="{{ $receiptBranding['website_name'] }} logo">
            <div><h1 class="brand-name">{{ $receiptBranding['website_name'] }}</h1><p class="tagline">{{ $receiptBranding['tagline'] }}</p></div>
        </header>

        <div class="heading">
            <h2>Payment Receipt</h2>
            <div class="receipt-number">Receipt Number<strong>{{ $payment->payment_code }}</strong></div>
        </div>

        <section class="section" aria-labelledby="patient-details">
            <h3 class="section-title" id="patient-details">Patient and invoice</h3>
            <div class="details">
                <div class="detail"><span class="label">Patient Name</span><span class="value">{{ $payment->invoice?->patient?->full_name ?? '—' }}</span></div>
                <div class="detail"><span class="label">Patient Code</span><span class="value">{{ $payment->invoice?->patient?->patient_code ?? '—' }}</span></div>
                <div class="detail"><span class="label">Invoice Number</span><span class="value">{{ $payment->invoice?->invoice_code ?? '—' }}</span></div>
                <div class="detail"><span class="label">Payment Date</span><span class="value">{{ $payment->paid_at?->format('F j, Y') ?? '—' }}</span></div>
                <div class="detail"><span class="label">Payment Method</span><span class="value">{{ $payment->paymentMethodOption?->label ?? '—' }}</span></div>
                @if($payment->transaction_reference)
                    <div class="detail"><span class="label">Transaction Reference</span><span class="value">{{ $payment->transaction_reference }}</span></div>
                @endif
                <div class="detail"><span class="label">Received By</span><span class="value">{{ $payment->receiver?->name ?? $payment->receiver?->email ?? '—' }}</span></div>
                @if($payment->verified_by)
                    <div class="detail"><span class="label">Verified By</span><span class="value">{{ $payment->verifier?->name ?? $payment->verifier?->email ?? '—' }}</span></div>
                    <div class="detail"><span class="label">Verified At</span><span class="value">{{ $payment->verified_at?->format('F j, Y, g:i A') ?? '—' }}</span></div>
                @endif
            </div>
        </section>

        @php
            $invoice = $payment->invoice;
            $formatQuantity = static fn ($quantity): string => rtrim(rtrim(number_format((float) $quantity, 3, '.', ''), '0'), '.');
        @endphp
        <section class="section" aria-labelledby="charges-fee-details">
            <h3 class="section-title" id="charges-fee-details">Charges / Fee Details</h3>
            <div class="charges-wrap">
                <table class="charges">
                    <thead>
                        <tr>
                            <th class="description">Description</th>
                            <th class="quantity">Quantity</th>
                            <th class="unit-price">Unit Price</th>
                            <th class="line-total">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoice?->items ?? [] as $item)
                            <tr>
                                <td class="description">{{ $item->item_description }}</td>
                                <td class="quantity">{{ $formatQuantity($item->quantity) }}</td>
                                <td class="unit-price"><x-currency-amount :amount="$item->unit_price" /></td>
                                <td class="line-total"><x-currency-amount :amount="$item->subtotal" /></td>
                            </tr>
                        @empty
                            <tr><td class="empty" colspan="4">No itemized charges are recorded for this invoice.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="summary" aria-label="Invoice financial summary">
                <div class="summary-row"><span>Subtotal</span><strong><x-currency-amount :amount="$invoice?->subtotal ?? 0" /></strong></div>
                @if ((float) ($invoice?->discount_amount ?? 0) !== 0.0)
                    <div class="summary-row"><span>Discount</span><strong>−<x-currency-amount :amount="$invoice->discount_amount" /></strong></div>
                @endif
                @if ((float) ($invoice?->tax_amount ?? 0) !== 0.0)
                    <div class="summary-row"><span>Tax</span><strong><x-currency-amount :amount="$invoice->tax_amount" /></strong></div>
                @endif
                <div class="summary-row total"><span>Invoice Total</span><strong><x-currency-amount :amount="$invoice?->total_amount ?? 0" /></strong></div>
                <div class="summary-row"><span>Amount Paid</span><strong><x-currency-amount :amount="$payment->amount" /></strong></div>
            </div>
        </section>

        <div class="amount"><span>Amount Paid</span><strong><x-currency-amount :amount="$payment->amount" /></strong></div>
        <p class="thanks">{{ $receiptBranding['receipt_footer_text'] }}</p>
    </main>
    <nav class="actions" aria-label="Receipt actions">
        <button type="button" onclick="window.print()">Print Receipt</button>
        <a href="{{ route('role.payments.show', ['roleSlug' => request()->route('roleSlug'), 'payment' => $payment]) }}">Back to Payment</a>
    </nav>
</body>
</html>
