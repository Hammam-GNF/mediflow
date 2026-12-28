<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl">
            Invoice Detail
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white p-6 rounded shadow">

                <p>
                    Registration :
                    {{ $invoice->registration->registration_number }}
                </p>

                <p>
                    Invoice Date :
                    {{ $invoice->invoice_date?->format('d-m-Y H:i') }}
                </p>

                <p>
                    Invoice :
                    {{ $invoice->invoice_number }}
                </p>

                <p>
                    Patient :
                    {{ $invoice->registration->patient->name }}
                </p>

                <p>
                    Status :
                    {{ ucfirst($invoice->status) }}
                </p>

                <p>
                    Doctor :
                    {{ $invoice->registration->doctor->user->name }}
                </p>

                <hr class="my-4">

                <h3 class="font-bold mb-2">
                    Invoice Items
                </h3>

                @if(auth()->user()->hasRole('admin') && $invoice->isEditable())

                    <form
                        action="{{ route('admin.invoice-items.store', $invoice) }}"
                        method="POST"
                        class="mb-6"
                    >
                        @csrf

                        <div class="grid grid-cols-3 gap-4">
                            <input
                                type="text"
                                name="item_name"
                                placeholder="Item Name"
                                class="border rounded"
                                required
                            >

                            <input
                                type="number"
                                name="quantity"
                                min="1"
                                value="1"
                                class="border rounded"
                                required
                            >

                            <input
                                type="number"
                                name="unit_price"
                                min="0"
                                class="border rounded"
                                required
                            >
                        </div>

                        <button
                            type="submit"
                            class="mt-3 px-4 py-2 bg-blue-600 text-white rounded"
                        >
                            Add Item
                        </button>
                    </form>

                @endif

                <div class="border rounded-lg overflow-hidden">
                    <div class="bg-gray-50 px-4 py-3 font-semibold">
                        Invoice Items
                    </div>

                    <div class="divide-y">
                        @forelse($invoice->items as $item)

                            <div class="flex justify-between items-center p-4">
                                <div>
                                    <div class="font-medium">
                                        {{ $item->item_name }}
                                    </div>

                                    <div class="text-sm text-gray-500">
                                        Qty {{ $item->quantity }}
                                        ×
                                        Rp {{ number_format($item->unit_price) }}
                                    </div>
                                </div>

                                <div class="flex items-center gap-3">
                                    <div class="font-semibold">
                                        Rp {{ number_format($item->subtotal) }}
                                    </div>

                                    @if(auth()->user()->hasRole('admin') && $invoice->isEditable())

                                        <button
                                            type="button"
                                            class="delete-invoice-item-btn px-2 py-1 bg-red-600 text-white rounded"
                                            data-url="{{ route('admin.invoice-items.destroy', $item) }}"
                                        >
                                            Delete
                                        </button>

                                    @endif
                                </div>
                            </div>

                        @empty
                            <p class="p-4 text-gray-500">
                                No invoice items.
                            </p>
                        @endforelse
                    </div>
                </div>

                @if($invoice->notes)
                    <div class="mt-4">
                        <h3 class="font-bold">Notes</h3>
                        <p>{{ $invoice->notes }}</p>
                    </div>
                @endif

                @if(auth()->user()->hasRole('admin') && $invoice->isEditable())

                    <hr class="my-6">

                    <h3 class="font-bold mb-3">
                        Discount
                    </h3>

                    <form
                        action="{{ route('admin.invoices.discount', $invoice) }}"
                        method="POST"
                        class="flex items-end gap-3"
                    >
                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="block text-sm mb-1">
                                Discount Amount
                            </label>

                            <input
                                type="number"
                                min="0"
                                name="discount_amount"
                                value="{{ $invoice->discount_amount }}"
                                class="border rounded"
                            >
                        </div>

                        <button class="px-4 py-2 bg-orange-600 text-white rounded">
                            Apply Discount
                        </button>
                    </form>

                    <div class="mt-6">
                        <h3 class="font-bold mb-3">
                            Tax
                        </h3>

                        <form
                            action="{{ route('admin.invoices.tax', $invoice) }}"
                            method="POST"
                            class="flex items-end gap-3"
                        >
                            @csrf
                            @method('PATCH')

                            <div>
                                <label class="block text-sm mb-1">
                                    Tax Amount
                                </label>

                                <input
                                    type="number"
                                    min="0"
                                    name="tax_amount"
                                    value="{{ $invoice->tax_amount }}"
                                    class="border rounded"
                                >
                            </div>

                            <button class="px-4 py-2 bg-indigo-600 text-white rounded">
                                Apply Tax
                            </button>
                        </form>
                    </div>

                @endif

                <hr class="my-6">

                <div class="text-right">
                    <p>
                        Subtotal :
                        Rp {{ number_format($invoice->subtotal_amount) }}
                    </p>

                    <p>
                        Discount :
                        Rp {{ number_format($invoice->discount_amount) }}
                    </p>

                    <p>
                        Tax :
                        Rp {{ number_format($invoice->tax_amount) }}
                    </p>

                    <h3 class="mt-3 text-xl font-bold">
                        Total :
                        Rp {{ number_format($invoice->total_amount) }}
                    </h3>
                </div>

                <hr class="my-6">

                <h3 class="font-bold text-lg mb-4">
                    Payment History
                </h3>

                @forelse($invoice->payments as $payment)

                    <div class="border rounded-lg p-4 mb-4">

                        <div class="flex justify-between items-start gap-4">
                            <div>
                                <p class="font-semibold">
                                    {{ $payment->payment_number }}
                                </p>

                                <p class="text-sm text-gray-500">
                                    {{ $payment->created_at?->format('d-m-Y H:i') }}
                                </p>
                            </div>

                            <span class="font-semibold">
                                Rp {{ number_format($payment->amount) }}
                            </span>
                        </div>

                        <div class="mt-3 space-y-1 text-sm">
                            <p>
                                Method :
                                {{ strtoupper($payment->payment_method) }}
                            </p>

                            <p>
                                Status :

                                @if($payment->isRefunded())
                                    <span class="font-semibold text-orange-600">
                                        Refunded
                                    </span>
                                @else
                                    <span class="font-semibold">
                                        {{ ucfirst($payment->status) }}
                                    </span>
                                @endif
                            </p>

                            <p>
                                Cashier :
                                {{ $payment->cashier?->name ?? '-' }}
                            </p>

                            <p>
                                Shift :
                                {{ $payment->cashierShift?->opened_at?->format('d-m-Y H:i') ?? '-' }}
                            </p>

                            <p>
                                Paid At :
                                {{ $payment->paid_at?->format('d-m-Y H:i') ?? '-' }}
                            </p>

                            @if($payment->payment_reference)
                                <p>
                                    Reference :
                                    {{ $payment->payment_reference }}
                                </p>
                            @endif

                            @if($payment->payment_proof)
                                <p>
                                    <a
                                        href="{{ asset('storage/'.$payment->payment_proof) }}"
                                        target="_blank"
                                        class="text-blue-600 underline"
                                    >
                                        View Payment Proof
                                    </a>
                                </p>
                            @endif

                            @if($payment->isRefunded())
                                <div class="mt-3 bg-orange-50 border border-orange-200 rounded p-3">
                                    <p>
                                        Refunded At :
                                        {{ $payment->refunded_at?->format('d-m-Y H:i') }}
                                    </p>

                                    <p>
                                        Refunded By :
                                        {{ $payment->refunder?->name ?? '-' }}
                                    </p>

                                    <p>
                                        Refund Amount :
                                        Rp {{ number_format($payment->refunded_amount ?? $payment->amount) }}
                                    </p>

                                    <p>
                                        Refund Reason :
                                        {{ $payment->refund_reason ?? '-' }}
                                    </p>
                                </div>
                            @endif
                        </div>

                        @if($payment->status === 'pending' && auth()->user()->hasRole('admin'))

                            <div class="bg-yellow-50 border border-yellow-300 p-3 mt-4 rounded">
                                Waiting for payment confirmation.
                            </div>

                            <div class="mt-4 flex gap-2">
                                <form
                                    action="{{ route('admin.payments.approve', $payment) }}"
                                    method="POST"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <button
                                        type="submit"
                                        class="px-4 py-2 bg-green-600 text-white rounded"
                                    >
                                        Approve
                                    </button>
                                </form>

                                <form
                                    action="{{ route('admin.payments.reject', $payment) }}"
                                    method="POST"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <button
                                        type="submit"
                                        class="px-4 py-2 bg-red-600 text-white rounded"
                                    >
                                        Reject
                                    </button>
                                </form>
                            </div>

                        @elseif($payment->status === 'paid')

                            <div class="mt-4 bg-green-50 border border-green-300 p-3 rounded">
                                Payment completed.
                            </div>

                            @if(auth()->user()->hasRole('admin'))
                                <button
                                    type="button"
                                    class="mt-3 px-4 py-2 bg-red-600 text-white rounded refund-payment-btn"
                                    data-url="{{ route('admin.payments.refund', $payment) }}"
                                >
                                    Refund Payment
                                </button>
                            @endif

                        @elseif($payment->isRefunded())

                            <div class="mt-4 bg-orange-50 border border-orange-300 p-3 rounded">
                                This payment has been refunded.
                            </div>

                        @elseif($payment->status === 'failed')

                            <div class="mt-4 bg-red-50 border border-red-300 p-3 rounded">
                                Payment was rejected.
                            </div>

                        @endif

                        @if($payment->status === 'paid' || $payment->isRefunded())
                            <div class="mt-4">
                                <a
                                    href="{{ route('admin.receipts.show', $payment) }}"
                                    class="px-4 py-2 bg-blue-600 text-white rounded"
                                >
                                    View Receipt
                                </a>
                            </div>
                        @endif

                    </div>

                @empty

                    <p class="text-gray-500">
                        No payment attempts recorded.
                    </p>

                @endforelse

                @if($invoice->isPayable())

                    <div class="mt-6 text-right">
                        <a
                            href="{{ route('admin.payments.create', $invoice) }}"
                            class="px-4 py-2 bg-green-600 text-white rounded"
                        >
                            Pay Invoice
                        </a>
                    </div>

                @endif

                <div class="mt-6">
                    <x-secondary-button>
                        <a href="{{ route('admin.invoices.index') }}">
                            Back
                        </a>
                    </x-secondary-button>
                </div>

            </div>
        </div>
    </div>

    <x-confirm-modal
        name="confirm-delete-invoice-item"
        title="Delete Invoice Item"
        message="Are you sure?"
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
