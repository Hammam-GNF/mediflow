<x-app-layout>

    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold tracking-tight text-slate-800">
                    Invoice Detail
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Review invoice information, billing items, and payment history.
                </p>
            </div>

            <a
                href="{{ route('admin.invoices.index') }}"
                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
            >
                Back to Invoices
            </a>
        </div>
    </x-slot>

    @php
        $isAdmin = auth()->user()->hasRole('admin');
        $isEditable = $isAdmin && $invoice->isEditable();
        $statusClasses = match ($invoice->status) {
            'paid' => 'bg-green-50 text-green-700 ring-green-600/20',
            'cancelled' => 'bg-red-50 text-red-700 ring-red-600/20',
            'unpaid' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            default => 'bg-slate-100 text-slate-700 ring-slate-500/20',
        };
    @endphp

    <div class="py-6">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Invoice Overview --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="flex flex-col gap-4 border-b border-slate-200 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Invoice Number
                        </p>

                        <h3 class="mt-1 text-xl font-bold tracking-tight text-slate-900">
                            {{ $invoice->invoice_number }}
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Issued {{ $invoice->invoice_date?->format('d M Y, H:i') ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <span class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset {{ $statusClasses }}">
                            {{ ucfirst($invoice->status) }}
                        </span>
                    </div>

                </div>

                <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:px-6">

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Patient Information
                        </p>

                        <p class="mt-2 text-base font-semibold text-slate-900">
                            {{ $invoice->registration->patient->name ?? '-' }}
                        </p>

                        <p class="mt-1 text-sm text-slate-500">
                            Registration:
                            {{ $invoice->registration->registration_number ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Medical Information
                        </p>

                        <p class="mt-2 text-base font-semibold text-slate-900">
                            {{ $invoice->registration->doctor->user->name ?? '-' }}
                        </p>

                        <p class="mt-1 text-sm text-slate-500">
                            Attending Doctor
                        </p>
                    </div>

                </div>

            </div>

            {{-- Invoice Items --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
                    <h3 class="text-base font-semibold text-slate-900">
                        Invoice Items
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Services and medications included in this invoice.
                    </p>
                </div>

                @if($isEditable)

                    <div class="border-b border-slate-200 bg-slate-50/70 p-5 sm:px-6">

                        <h4 class="mb-4 text-sm font-semibold text-slate-800">
                            Add Invoice Item
                        </h4>

                        <form
                            action="{{ route('admin.invoice-items.store', $invoice) }}"
                            method="POST"
                            x-data="{ submitting: false }"
                            x-on:submit="
                                if (submitting) {
                                    $event.preventDefault();
                                } else {
                                    submitting = true;
                                }
                            "
                        >
                            @csrf

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

                                <div class="sm:col-span-1">
                                    <label for="item_name" class="mb-1.5 block text-sm font-medium text-slate-700">
                                        Item Name
                                    </label>

                                    <input
                                        id="item_name"
                                        type="text"
                                        name="item_name"
                                        value="{{ old('item_name') }}"
                                        placeholder="Enter item name"
                                        maxlength="255"
                                        required
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                                    >

                                    @error('item_name')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="quantity" class="mb-1.5 block text-sm font-medium text-slate-700">
                                        Quantity
                                    </label>

                                    <input
                                        id="quantity"
                                        type="number"
                                        name="quantity"
                                        min="1"
                                        value="{{ old('quantity', 1) }}"
                                        required
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                                    >

                                    @error('quantity')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="unit_price" class="mb-1.5 block text-sm font-medium text-slate-700">
                                        Unit Price (Rp)
                                    </label>

                                    <input
                                        id="unit_price"
                                        type="number"
                                        name="unit_price"
                                        min="0"
                                        value="{{ old('unit_price') }}"
                                        placeholder="0"
                                        required
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                                    >

                                    @error('unit_price')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                            </div>

                            <div class="mt-4">
                                <button
                                    type="submit"
                                    x-bind:disabled="submitting"
                                    x-bind:aria-busy="submitting"
                                    class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                                    </svg>

                                    <span x-text="submitting ? 'Adding Item...' : 'Add Item'">
                                        Add Item
                                    </span>
                                </button>
                            </div>

                        </form>

                    </div>

                @endif

                <div class="overflow-x-auto">

                    <table class="w-full min-w-[600px] text-sm">

                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sm:px-6">
                                    Item
                                </th>

                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Quantity
                                </th>

                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Unit Price
                                </th>

                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Subtotal
                                </th>

                                @if($isEditable)
                                    <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">
                                        Action
                                    </th>
                                @endif
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            @forelse($invoice->items as $item)

                                <tr class="transition hover:bg-slate-50/70">

                                    <td class="px-5 py-4 font-medium text-slate-800 sm:px-6">
                                        {{ $item->item_name }}
                                    </td>

                                    <td class="px-4 py-4 text-right text-slate-600">
                                        {{ $item->quantity }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-4 text-right text-slate-600">
                                        Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-4 text-right font-semibold text-slate-800">
                                        Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                    </td>

                                    @if($isEditable)
                                        <td class="px-5 py-4 text-center">

                                            <button
                                                type="button"
                                                class="delete-invoice-item-btn inline-flex items-center rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-medium text-red-600 transition hover:bg-red-50"
                                                data-url="{{ route('admin.invoice-items.destroy', $item) }}"
                                            >
                                                Delete
                                            </button>

                                        </td>
                                    @endif

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="{{ $isEditable ? 5 : 4 }}" class="px-6 py-10 text-center">

                                        <div class="flex flex-col items-center">
                                            <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 011.414 0L19 7.414A2 2 0 0119 8.828V19a2 2 0 01-2 2z"/>
                                                </svg>
                                            </div>

                                            <p class="text-sm font-medium text-slate-700">
                                                No invoice items
                                            </p>

                                            <p class="mt-1 text-xs text-slate-500">
                                                There are currently no items in this invoice.
                                            </p>
                                        </div>

                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

            {{-- Invoice Summary --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-3">

                    <h3 class="text-base font-semibold text-slate-900">
                        Invoice Notes
                    </h3>

                    @if($invoice->notes)
                        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">
                            {{ $invoice->notes }}
                        </p>
                    @else
                        <p class="mt-3 text-sm text-slate-400">
                            No additional notes.
                        </p>
                    @endif

                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">

                    <h3 class="text-base font-semibold text-slate-900">
                        Invoice Summary
                    </h3>

                    <div class="mt-5 space-y-3 text-sm">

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

                    </div>

                    <div class="my-5 border-t border-slate-200"></div>

                    <div class="flex items-center justify-between gap-4">
                        <span class="text-sm font-semibold text-slate-700">
                            Total Amount
                        </span>

                        <span class="text-xl font-bold tracking-tight text-slate-900">
                            Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}
                        </span>
                    </div>

                    @if($isEditable)

                        <div class="mt-6 space-y-5 border-t border-slate-200 pt-5">

                            {{-- Discount Form --}}
                            <form
                                action="{{ route('admin.invoices.discount', $invoice) }}"
                                method="POST"
                                x-data="{ submitting: false }"
                                x-on:submit="
                                    if (submitting) {
                                        $event.preventDefault();
                                    } else {
                                        submitting = true;
                                    }
                                "
                            >
                                @csrf
                                @method('PATCH')

                                <label for="discount_amount" class="mb-1.5 block text-sm font-medium text-slate-700">
                                    Discount Amount (Rp)
                                </label>

                                <div class="flex flex-col gap-2 sm:flex-row">

                                    <input
                                        id="discount_amount"
                                        type="number"
                                        min="0"
                                        name="discount_amount"
                                        value="{{ old('discount_amount', $invoice->discount_amount) }}"
                                        required
                                        class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                                    >

                                    <button
                                        type="submit"
                                        x-bind:disabled="submitting"
                                        x-bind:aria-busy="submitting"
                                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-orange-200 bg-white px-4 py-2.5 text-sm font-medium text-orange-700 transition hover:bg-orange-50 disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                                        </svg>

                                        <span x-text="submitting ? 'Applying...' : 'Apply Discount'">
                                            Apply Discount
                                        </span>
                                    </button>

                                </div>

                                @error('discount_amount')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror

                            </form>

                            {{-- Tax Form --}}
                            <form
                                action="{{ route('admin.invoices.tax', $invoice) }}"
                                method="POST"
                                x-data="{ submitting: false }"
                                x-on:submit="
                                    if (submitting) {
                                        $event.preventDefault();
                                    } else {
                                        submitting = true;
                                    }
                                "
                            >
                                @csrf
                                @method('PATCH')

                                <label for="tax_amount" class="mb-1.5 block text-sm font-medium text-slate-700">
                                    Tax Amount (Rp)
                                </label>

                                <div class="flex flex-col gap-2 sm:flex-row">

                                    <input
                                        id="tax_amount"
                                        type="number"
                                        min="0"
                                        name="tax_amount"
                                        value="{{ old('tax_amount', $invoice->tax_amount) }}"
                                        required
                                        class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                                    >

                                    <button
                                        type="submit"
                                        x-bind:disabled="submitting"
                                        x-bind:aria-busy="submitting"
                                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-indigo-200 bg-white px-4 py-2.5 text-sm font-medium text-indigo-700 transition hover:bg-indigo-50 disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                                        </svg>

                                        <span x-text="submitting ? 'Applying...' : 'Apply Tax'">
                                            Apply Tax
                                        </span>
                                    </button>

                                </div>

                                @error('tax_amount')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror

                            </form>

                        </div>

                    @endif

                </div>

            </div>

            {{-- Payment History --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-200 px-5 py-5 sm:px-6">

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">

                        <div>
                            <h3 class="text-base font-semibold text-slate-900">
                                Payment History
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                Recorded payment attempts and transaction details.
                            </p>
                        </div>

                        <span class="text-xs font-medium text-slate-500">
                            {{ $invoice->payments->count() }} transaction(s)
                        </span>

                    </div>

                </div>

                <div class="space-y-4 p-5 sm:p-6">

                    @forelse($invoice->payments as $payment)

                        @php
                            $paymentStatusClasses = match (true) {
                                $payment->isRefunded() => 'bg-orange-50 text-orange-700 ring-orange-600/20',
                                $payment->status === 'paid' => 'bg-green-50 text-green-700 ring-green-600/20',
                                $payment->status === 'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                                $payment->status === 'failed' => 'bg-red-50 text-red-700 ring-red-600/20',
                                default => 'bg-slate-100 text-slate-700 ring-slate-500/20',
                            };
                        @endphp

                        <div class="rounded-xl border border-slate-200 p-4 sm:p-5">

                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">

                                <div>
                                    <p class="font-semibold text-slate-900">
                                        {{ $payment->payment_number }}
                                    </p>

                                    <p class="mt-1 text-xs text-slate-500">
                                        Created {{ $payment->created_at?->format('d M Y, H:i') ?? '-' }}
                                    </p>
                                </div>

                                <div class="flex flex-col items-start gap-2 sm:items-end">

                                    <span class="text-lg font-bold text-slate-900">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                    </span>

                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $paymentStatusClasses }}">
                                        {{ $payment->isRefunded() ? 'Refunded' : ucfirst($payment->status) }}
                                    </span>

                                </div>

                            </div>

                            <div class="mt-4 grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2 lg:grid-cols-3">

                                <div>
                                    <p class="text-xs text-slate-500">
                                        Payment Method
                                    </p>

                                    <p class="mt-1 text-sm font-medium text-slate-800">
                                        {{ strtoupper($payment->payment_method) }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-slate-500">
                                        Cashier
                                    </p>

                                    <p class="mt-1 text-sm font-medium text-slate-800">
                                        {{ $payment->cashier?->name ?? '-' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-slate-500">
                                        Cashier Shift
                                    </p>

                                    <p class="mt-1 text-sm font-medium text-slate-800">
                                        {{ $payment->cashierShift?->opened_at?->format('d M Y, H:i') ?? '-' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-slate-500">
                                        Paid At
                                    </p>

                                    <p class="mt-1 text-sm font-medium text-slate-800">
                                        {{ $payment->paid_at?->format('d M Y, H:i') ?? '-' }}
                                    </p>
                                </div>

                                @if($payment->payment_reference)
                                    <div>
                                        <p class="text-xs text-slate-500">
                                            Payment Reference
                                        </p>

                                        <p class="mt-1 break-all text-sm font-medium text-slate-800">
                                            {{ $payment->payment_reference }}
                                        </p>
                                    </div>
                                @endif

                                @if($payment->payment_proof)
                                    <div>
                                        <p class="text-xs text-slate-500">
                                            Payment Proof
                                        </p>

                                        <a
                                            href="{{ asset('storage/'.$payment->payment_proof) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="mt-1 inline-flex text-sm font-medium text-blue-600 hover:text-blue-700 hover:underline"
                                        >
                                            View Payment Proof
                                        </a>
                                    </div>
                                @endif

                            </div>

                            @if($payment->isRefunded())

                                <div class="mt-4 rounded-lg border border-orange-200 bg-orange-50 p-4">

                                    <h4 class="text-sm font-semibold text-orange-800">
                                        Refund Information
                                    </h4>

                                    <div class="mt-3 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">

                                        <div>
                                            <p class="text-xs text-orange-700">
                                                Refunded At
                                            </p>

                                            <p class="mt-1 font-medium text-orange-900">
                                                {{ $payment->refunded_at?->format('d M Y, H:i') ?? '-' }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-xs text-orange-700">
                                                Refunded By
                                            </p>

                                            <p class="mt-1 font-medium text-orange-900">
                                                {{ $payment->refunder?->name ?? '-' }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-xs text-orange-700">
                                                Refund Amount
                                            </p>

                                            <p class="mt-1 font-medium text-orange-900">
                                                Rp {{ number_format($payment->refunded_amount ?? $payment->amount, 0, ',', '.') }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-xs text-orange-700">
                                                Refund Reason
                                            </p>

                                            <p class="mt-1 font-medium text-orange-900">
                                                {{ $payment->refund_reason ?? '-' }}
                                            </p>
                                        </div>

                                    </div>

                                </div>

                            @endif

                            {{-- Payment Actions --}}
                            @if($payment->status === 'pending' && $isAdmin)

                                <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3">

                                    <p class="text-sm font-medium text-amber-800">
                                        Waiting for payment confirmation.
                                    </p>

                                    <p class="mt-1 text-xs text-amber-700">
                                        Review the payment details before approving or rejecting this transaction.
                                    </p>

                                </div>

                                <div class="mt-4 flex flex-wrap gap-2">

                                    <form
                                        action="{{ route('admin.payments.approve', $payment) }}"
                                        method="POST"
                                        x-data="{ submitting: false }"
                                        x-on:submit="
                                            if (submitting) {
                                                $event.preventDefault();
                                            } else {
                                                submitting = true;
                                            }
                                        "
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            x-bind:disabled="submitting"
                                            x-bind:aria-busy="submitting"
                                            class="inline-flex items-center gap-2 rounded-lg border border-green-200 bg-white px-4 py-2 text-sm font-medium text-green-700 transition hover:bg-green-50 disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                                            </svg>

                                            <span x-text="submitting ? 'Approving...' : 'Approve Payment'">
                                                Approve Payment
                                            </span>
                                        </button>

                                    </form>

                                    <form
                                        action="{{ route('admin.payments.reject', $payment) }}"
                                        method="POST"
                                        x-data="{ submitting: false }"
                                        x-on:submit="
                                            if (submitting) {
                                                $event.preventDefault();
                                            } else {
                                                submitting = true;
                                            }
                                        "
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            x-bind:disabled="submitting"
                                            x-bind:aria-busy="submitting"
                                            class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-medium text-red-700 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                                            </svg>

                                            <span x-text="submitting ? 'Rejecting...' : 'Reject Payment'">
                                                Reject Payment
                                            </span>
                                        </button>

                                    </form>

                                </div>

                            @elseif($payment->status === 'paid')

                                <div class="mt-4 rounded-lg border border-green-200 bg-green-50 p-3">

                                    <p class="text-sm font-medium text-green-800">
                                        Payment completed.
                                    </p>

                                </div>

                                @if($isAdmin)
                                    <button
                                        type="button"
                                        class="refund-payment-btn mt-3 inline-flex items-center rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-medium text-red-700 transition hover:bg-red-50"
                                        data-url="{{ route('admin.payments.refund', $payment) }}"
                                    >
                                        Refund Payment
                                    </button>
                                @endif

                            @elseif($payment->isRefunded())

                                <div class="mt-4 rounded-lg border border-orange-200 bg-orange-50 p-3">
                                    <p class="text-sm font-medium text-orange-800">
                                        This payment has been refunded.
                                    </p>
                                </div>

                            @elseif($payment->status === 'failed')

                                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3">
                                    <p class="text-sm font-medium text-red-800">
                                        Payment was rejected.
                                    </p>
                                </div>

                            @endif

                            @if($payment->status === 'paid' || $payment->isRefunded())

                                <div class="mt-4 border-t border-slate-100 pt-4">

                                    <a
                                        href="{{ route('admin.receipts.show', $payment) }}"
                                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                                    >
                                        View Receipt
                                    </a>

                                </div>

                            @endif

                        </div>

                    @empty

                        <div class="py-8 text-center">

                            <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 8c-2.21 0-4 1.12-4 2.5S9.79 13 12 13s4 1.12 4 2.5S14.21 18 12 18m0-10V6m0 2c1.2 0 2.26.34 3 1"/>
                                </svg>
                            </div>

                            <p class="text-sm font-medium text-slate-700">
                                No payment history
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                No payment attempts have been recorded for this invoice.
                            </p>

                        </div>

                    @endforelse

                </div>

                @if($invoice->isPayable())

                    <div class="border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-6">

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                            <div>
                                <p class="text-sm font-semibold text-slate-800">
                                    Ready to process payment?
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    Continue to the payment form for this invoice.
                                </p>
                            </div>

                            <a
                                href="{{ route('admin.payments.create', $invoice) }}"
                                class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700"
                            >
                                Pay Invoice
                            </a>

                        </div>

                    </div>

                @endif

            </div>

            <div class="flex justify-start pb-4">

                <a
                    href="{{ route('admin.invoices.index') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                    Back to Invoice List
                </a>

            </div>

        </div>
    </div>

    <x-confirm-modal
        name="confirm-delete-invoice-item"
        title="Delete Invoice Item"
        message="Are you sure you want to delete this invoice item?"
        method="DELETE"
        submit-text="Delete"
    />

    <x-confirm-modal
        name="confirm-refund-payment"
        title="Refund Payment"
        message="Are you sure you want to refund this payment?"
        method="PATCH"
        submit-text="Refund"
    />

    @push('scripts')

        <script>
            document.addEventListener('click', function (event) {

                const deleteButton = event.target.closest('.delete-invoice-item-btn');

                if (deleteButton) {
                    document
                        .getElementById('confirm-delete-invoice-item-form')
                        .setAttribute('action', deleteButton.dataset.url);

                    window.dispatchEvent(new CustomEvent('open-modal', {
                        detail: 'confirm-delete-invoice-item'
                    }));
                }

                const refundButton = event.target.closest('.refund-payment-btn');

                if (refundButton) {
                    document
                        .getElementById('confirm-refund-payment-form')
                        .setAttribute('action', refundButton.dataset.url);

                    window.dispatchEvent(new CustomEvent('open-modal', {
                        detail: 'confirm-refund-payment'
                    }));
                }

            });
        </script>

    @endpush

</x-app-layout>
