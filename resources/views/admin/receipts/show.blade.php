<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-xl font-semibold tracking-tight text-slate-800">
                Payment Receipt
            </h2>
            <p class="text-sm text-slate-500">
                Payment transaction receipt and details.
            </p>
        </div>
    </x-slot>

    <div class="min-h-screen bg-slate-50 py-6 sm:py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">

            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <a
                    href="{{ route('admin.invoices.show', $invoice) }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Back to Invoice
                </a>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('admin.receipts.pdf', $payment) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v12m0 0l-4-4m4 4l4-4M5 17v2a2 2 0 002 2h10a2 2 0 002-2v-2"/>
                        </svg>
                        Preview PDF
                    </a>

                    <a
                        href="{{ route('admin.receipts.pdf.download', $payment) }}"
                        class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-red-700"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        Download PDF
                    </a>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                {{-- Receipt Header --}}
                <div class="border-b border-slate-200 px-5 py-8 text-center sm:px-8">
                    <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                        <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>

                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                        MediFlow Clinic
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Official Payment Receipt
                    </p>

                    <div class="mt-5 flex justify-center">
                        @if($payment->isRefunded())
                            <span class="inline-flex items-center rounded-full bg-orange-100 px-4 py-1.5 text-sm font-semibold text-orange-700">
                                Refunded
                            </span>
                        @elseif($payment->status === 'paid')
                            <span class="inline-flex items-center rounded-full bg-green-100 px-4 py-1.5 text-sm font-semibold text-green-700">
                                Payment Successful
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-amber-100 px-4 py-1.5 text-sm font-semibold text-amber-700">
                                {{ ucfirst($payment->status) }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="space-y-8 p-5 sm:p-8">

                    {{-- Receipt Information --}}
                    <section>
                        <h3 class="mb-4 text-base font-semibold text-slate-800">
                            Receipt Information
                        </h3>

                        <div class="grid grid-cols-1 gap-5 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2 sm:p-5">
                            <div class="space-y-4">
                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                        Receipt Number
                                    </p>
                                    <p class="mt-1 break-all text-sm font-semibold text-slate-900">
                                        {{ $payment->payment_number }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                        Invoice Number
                                    </p>
                                    <p class="mt-1 text-sm font-medium text-slate-800">
                                        {{ $invoice->invoice_number }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                        Cashier
                                    </p>
                                    <p class="mt-1 text-sm font-medium text-slate-800">
                                        {{ $payment->cashier?->name ?? '-' }}
                                    </p>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                        Payment Date
                                    </p>
                                    <p class="mt-1 text-sm font-medium text-slate-800">
                                        {{ $payment->paid_at?->format('d M Y, H:i') ?? '-' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                        Cashier Shift
                                    </p>
                                    <p class="mt-1 text-sm font-medium text-slate-800">
                                        {{ $payment->cashierShift?->opened_at?->format('d M Y, H:i') ?? '-' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                        Payment Method
                                    </p>
                                    <p class="mt-1 text-sm font-semibold uppercase text-slate-800">
                                        {{ $payment->payment_method }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Patient Information --}}
                    <section>
                        <h3 class="mb-4 text-base font-semibold text-slate-800">
                            Patient Information
                        </h3>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div class="rounded-xl border border-slate-200 p-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Patient Name
                                </p>
                                <p class="mt-2 text-sm font-semibold text-slate-900">
                                    {{ $invoice->registration->patient->name }}
                                </p>
                            </div>

                            <div class="rounded-xl border border-slate-200 p-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Medical Record Number
                                </p>
                                <p class="mt-2 text-sm font-semibold text-slate-900">
                                    {{ $invoice->registration->patient->medical_record_number }}
                                </p>
                            </div>

                            <div class="rounded-xl border border-slate-200 p-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Registration Number
                                </p>
                                <p class="mt-2 break-all text-sm font-semibold text-slate-900">
                                    {{ $invoice->registration->registration_number }}
                                </p>
                            </div>
                        </div>
                    </section>

                    {{-- Invoice Items --}}
                    <section>
                        <div class="mb-4">
                            <h3 class="text-base font-semibold text-slate-800">
                                Invoice Details
                            </h3>
                            <p class="mt-1 text-sm text-slate-500">
                                Services and medications included in this invoice.
                            </p>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full min-w-[600px] divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left font-semibold text-slate-600">
                                            Item
                                        </th>
                                        <th class="px-4 py-3 text-center font-semibold text-slate-600">
                                            Qty
                                        </th>
                                        <th class="px-4 py-3 text-right font-semibold text-slate-600">
                                            Unit Price
                                        </th>
                                        <th class="px-4 py-3 text-right font-semibold text-slate-600">
                                            Subtotal
                                        </th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @forelse($invoice->items as $item)
                                        <tr>
                                            <td class="px-4 py-3 font-medium text-slate-800">
                                                {{ $item->item_name }}
                                            </td>
                                            <td class="px-4 py-3 text-center text-slate-600">
                                                {{ $item->quantity }}
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap text-slate-600">
                                                Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap font-medium text-slate-800">
                                                Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                                                No invoice items found.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    {{-- Invoice Summary --}}
                    <section class="flex justify-end">
                        <div class="w-full rounded-xl border border-slate-200 bg-slate-50 p-5 sm:max-w-md">
                            <h3 class="mb-4 text-base font-semibold text-slate-800">
                                Invoice Summary
                            </h3>

                            <div class="space-y-3 text-sm">
                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-slate-500">Subtotal</span>
                                    <span class="font-medium text-slate-800">
                                        Rp {{ number_format($invoice->subtotal_amount, 0, ',', '.') }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-slate-500">Discount</span>
                                    <span class="font-medium text-slate-800">
                                        Rp {{ number_format($invoice->discount_amount, 0, ',', '.') }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-slate-500">Tax</span>
                                    <span class="font-medium text-slate-800">
                                        Rp {{ number_format($invoice->tax_amount, 0, ',', '.') }}
                                    </span>
                                </div>

                                <div class="border-t border-slate-300 pt-3">
                                    <div class="flex items-center justify-between gap-4">
                                        <span class="font-semibold text-slate-700">
                                            Grand Total
                                        </span>
                                        <span class="text-xl font-bold text-slate-900">
                                            Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Payment Details --}}
                    <section>
                        <h3 class="mb-4 text-base font-semibold text-slate-800">
                            Payment Details
                        </h3>

                        <div class="rounded-xl border border-slate-200 p-5">
                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                        Payment Number
                                    </p>
                                    <p class="mt-1 break-all text-sm font-semibold text-slate-900">
                                        {{ $payment->payment_number }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                        Payment Amount
                                    </p>
                                    <p class="mt-1 text-lg font-bold text-slate-900">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                        Payment Method
                                    </p>
                                    <p class="mt-1 text-sm font-medium uppercase text-slate-800">
                                        {{ $payment->payment_method }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                        Payment Status
                                    </p>
                                    <p class="mt-1 text-sm font-semibold text-slate-800">
                                        {{ $payment->isRefunded() ? 'Refunded' : ucfirst($payment->status) }}
                                    </p>
                                </div>

                                @if($payment->payment_reference)
                                    <div class="sm:col-span-2">
                                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                            Payment Reference
                                        </p>
                                        <p class="mt-1 break-all text-sm font-medium text-slate-800">
                                            {{ $payment->payment_reference }}
                                        </p>
                                    </div>
                                @endif

                                @if($payment->confirmer)
                                    <div>
                                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                            Confirmed By
                                        </p>
                                        <p class="mt-1 text-sm font-medium text-slate-800">
                                            {{ $payment->confirmer->name }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                            Confirmed At
                                        </p>
                                        <p class="mt-1 text-sm font-medium text-slate-800">
                                            {{ $payment->confirmed_at?->format('d M Y, H:i') ?? '-' }}
                                        </p>
                                    </div>
                                @endif
                            </div>

                            @if($payment->notes)
                                <div class="mt-5 border-t border-slate-200 pt-4">
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                        Payment Notes
                                    </p>
                                    <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
                                        {{ $payment->notes }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    </section>

                    {{-- Refund Information --}}
                    @if($payment->isRefunded())
                        <section>
                            <div class="rounded-xl border border-orange-200 bg-orange-50 p-5">
                                <div class="flex items-center gap-2">
                                    <svg class="h-5 w-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <h3 class="font-semibold text-orange-800">
                                        Refund Information
                                    </h3>
                                </div>

                                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <p class="text-xs font-medium text-orange-700">
                                            Refunded At
                                        </p>
                                        <p class="mt-1 text-sm font-medium text-orange-900">
                                            {{ $payment->refunded_at?->format('d M Y, H:i') ?? '-' }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs font-medium text-orange-700">
                                            Refunded By
                                        </p>
                                        <p class="mt-1 text-sm font-medium text-orange-900">
                                            {{ $payment->refunder?->name ?? '-' }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs font-medium text-orange-700">
                                            Refund Amount
                                        </p>
                                        <p class="mt-1 text-sm font-semibold text-orange-900">
                                            Rp {{ number_format($payment->refunded_amount ?? $payment->amount, 0, ',', '.') }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs font-medium text-orange-700">
                                            Refund Reason
                                        </p>
                                        <p class="mt-1 text-sm font-medium text-orange-900">
                                            {{ $payment->refund_reason ?? '-' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </section>
                    @endif

                </div>

                {{-- Receipt Footer --}}
                <div class="border-t border-slate-200 bg-slate-50 px-5 py-5 text-center sm:px-8">
                    <p class="text-sm font-medium text-slate-700">
                        Thank you for choosing MediFlow Clinic.
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        This receipt is generated electronically by MediFlow.
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
