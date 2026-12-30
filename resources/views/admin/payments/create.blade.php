<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl">
            Create Payment
        </h2>
    </x-slot>

    <div class="py-6">

        <div class="max-w-3xl mx-auto">

            <div class="bg-white p-6 rounded shadow">

                <div class="mb-6">

                    <p>
                        Invoice :
                        {{ $invoice->invoice_number }}
                    </p>

                    <p>
                        Patient :
                        {{ $invoice->registration->patient->name }}
                    </p>

                    <p>
                        Total :
                        Rp {{ number_format($invoice->total_amount) }}
                    </p>

                </div>

                @if($errors->has('payment'))

                    <div class="mb-4 rounded border border-red-300 bg-red-100 px-4 py-3 text-red-700">

                        {{ $errors->first('payment') }}

                    </div>

                @endif

                @if(! $currentShift)

                    <div
                        id="cashier-warning"
                        class="hidden mb-4 rounded border border-yellow-300 bg-yellow-100 px-4 py-3"
                    >

                        <div class="font-semibold">

                            Cash payment requires an open cashier shift.

                        </div>

                        <a
                            href="{{ route('admin.dashboard') }}"
                            class="text-blue-600 underline"
                        >
                            Open cashier shift first
                        </a>

                    </div>

                @endif

                <form
                    id="payment-form"
                    action="{{ route('admin.payments.store', $invoice) }}"
                    method="POST"
                    enctype="multipart/form-data"
                >
                    @csrf

                    <div class="mb-4">

                        <x-input-label
                            for="payment_method"
                            value="Payment Method"
                        />

                        <select
                            name="payment_method"
                            class="w-full border rounded"
                            required
                        >
                            <option value="">
                                Select Method
                            </option>

                            <option value="cash">
                                Cash
                            </option>

                            <option value="transfer">
                                Transfer
                            </option>

                            <option value="qris">
                                QRIS
                            </option>

                        </select>

                        <x-input-error
                            :messages="$errors->get('payment_method')"
                        />

                    </div>

                    <div id="transfer-fields" class="hidden">

                        <div class="mb-4">

                            <x-input-label
                                for="payment_reference"
                                value="Payment Reference"
                            />

                            <x-text-input
                                id="payment_reference"
                                type="text"
                                name="payment_reference"
                                class="mt-1 block w-full"
                                :value="old('payment_reference')"
                            />

                        </div>

                        <x-input-error
                            :messages="$errors->get('payment_reference')"
                            class="mt-2"
                        />

                        <div class="mb-4">

                            <x-input-label
                                for="payment_proof"
                                value="Payment Proof"
                            />

                            <input 
                                id="payment_proof"
                                type="file"
                                name="payment_proof"
                                class="w-full border rounded"
                                accept=".jpg,.jpeg,.png,.webp"
                            >

                        </div>

                        <x-input-error
                            :messages="$errors->get('payment_proof')"
                        />

                    </div>

                    <div class="mb-4">

                        <x-input-label
                            for="amount"
                            value="Amount"
                        />

                        <input
                            id="amount"
                            type="number"
                            name="amount"
                            value="{{ $invoice->total_amount }}"
                            class="mt-1 block w-full border rounded"
                            required
                            readonly
                        >

                    </div>

                    <div class="mb-4">

                        <x-input-label
                            for="notes"
                            value="Notes"
                        />

                        <textarea
                            name="notes"
                            class="mt-1 block w-full border rounded"
                        >{{ old('notes') }}</textarea>

                    </div>

                    <button
                        id="submit-payment"
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <svg
                            id="payment-spinner"
                            class="hidden h-4 w-4 animate-spin"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                        >
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                        </svg>

                        <span id="payment-submit-label">Submit Payment</span>
                    </button>

                    <x-secondary-button class="ms-3">
                        <a href="{{ route('admin.invoices.show', $invoice) }}">
                            Cancel
                        </a>
                    </x-secondary-button>

                </form>

            </div>

        </div>

    </div>

    @push('scripts')

    <script>

        function toggleTransferFields()
        {
            const method =
                document.querySelector('[name=payment_method]').value;

            const transfer =
                document.getElementById('transfer-fields');

            const warning =
                document.getElementById('cashier-warning');

            const submit =
                document.getElementById('submit-payment');

            transfer.classList.toggle(
                'hidden',
                method === 'cash'
            );

            if (warning) {

                const noShift =
                    {{ $currentShift ? 'false' : 'true' }};

                if (method === 'cash' && noShift) {

                    warning.classList.remove('hidden');

                    submit.disabled = true;

                }
                else {

                    warning.classList.add('hidden');

                    submit.disabled = false;

                }

            }

        }

        document
        .querySelector('[name=payment_method]')
        .addEventListener(
        'change',
        toggleTransferFields
        );

        toggleTransferFields();

        const paymentForm = document.getElementById('payment-form');
        const paymentSubmit = document.getElementById('submit-payment');
        const paymentSpinner = document.getElementById('payment-spinner');
        const paymentSubmitLabel = document.getElementById('payment-submit-label');

        let paymentSubmitting = false;

        paymentForm.addEventListener('submit', function (event) {
            if (paymentSubmitting) {
                event.preventDefault();
                return;
            }

            paymentSubmitting = true;

            paymentSubmit.disabled = true;
            paymentSubmit.setAttribute('aria-busy', 'true');

            paymentSpinner.classList.remove('hidden');
            paymentSubmitLabel.textContent = 'Processing Payment...';
        });

    </script>

    @endpush

</x-app-layout>