@extends('layouts.app')
@section('title', 'Record Payment')
@section('description', 'Record one full invoice payment.')
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5"><h2 class="text-lg font-bold text-slate-900">Record Full Payment</h2><p class="mt-1 text-sm text-slate-600">Partial payments are not accepted. Bank transfers stay pending until verified.</p></div>
    <form method="POST" action="{{ route('role.payments.store', ['roleSlug' => request()->route('roleSlug')]) }}" class="surface-card space-y-5 p-6">@csrf
        <div><label class="mb-1 block text-sm font-semibold" for="invoice_id">Invoice</label><select id="invoice_id" name="invoice_id" class="input-control" required><option value="">Choose unpaid invoice</option>@foreach($invoices as $invoice)<option value="{{ $invoice->id }}" data-due="{{ number_format((float)$invoice->due_amount, 2, '.', '') }}" @selected((string)$selectedInvoiceId === (string)$invoice->id)>{{ $invoice->invoice_code }} · {{ $invoice->patient?->full_name }} · Due {{ number_format((float)$invoice->due_amount, 2) }}</option>@endforeach</select>@error('invoice_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="mb-1 block text-sm font-semibold" for="amount">Full amount</label><input id="amount" name="amount" class="input-control" type="number" min="0.01" step="0.01" required value="{{ old('amount') }}"><p class="mt-1 text-xs text-slate-500">Enter the complete outstanding balance shown for the invoice.</p>@error('amount')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="mb-1 block text-sm font-semibold" for="payment_method_option_id">Payment method</label><select id="payment_method_option_id" name="payment_method_option_id" class="input-control" required><option value="">Choose method</option>@foreach($methods as $method)<option value="{{ $method->id }}" data-key="{{ $method->key }}" @selected(old('payment_method_option_id') == $method->id)>{{ $method->label }}</option>@endforeach</select>@error('payment_method_option_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="mb-1 block text-sm font-semibold" for="transaction_reference">Transaction reference <span id="reference-required" class="text-slate-500">(optional)</span></label><input id="transaction_reference" name="transaction_reference" class="input-control" maxlength="150" value="{{ old('transaction_reference') }}"><p class="mt-1 text-xs text-slate-500">Required for bank transfers and must be unique.</p>@error('transaction_reference')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="mb-1 block text-sm font-semibold" for="notes">Notes</label><textarea id="notes" name="notes" class="input-control" rows="3">{{ old('notes') }}</textarea></div>
        <div class="flex gap-3"><button class="btn-primary">Record Payment</button><a class="btn-secondary" href="{{ route('role.payments.index', ['roleSlug' => request()->route('roleSlug')]) }}">Cancel</a></div>
    </form>
</div>
<script>
    const invoiceSelect = document.getElementById('invoice_id');
    const amountInput = document.getElementById('amount');
    const methodSelect = document.getElementById('payment_method_option_id');
    const referenceInput = document.getElementById('transaction_reference');
    const referenceLabel = document.getElementById('reference-required');
    invoiceSelect.addEventListener('change', () => { amountInput.value = invoiceSelect.selectedOptions[0]?.dataset.due || ''; });
    methodSelect.addEventListener('change', () => {
        const required = methodSelect.selectedOptions[0]?.dataset.key === 'bank-transfer';
        referenceInput.required = required;
        referenceLabel.textContent = required ? '(required)' : '(optional)';
    });
    methodSelect.dispatchEvent(new Event('change'));
    if (invoiceSelect.value && !amountInput.value) invoiceSelect.dispatchEvent(new Event('change'));
</script>
@endsection
