<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Cashier Shift Detail
            </h2>

            <a
                href="{{ route('admin.cashier-shifts.index') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-200 rounded-md hover:bg-gray-300"
            >
                Back
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow rounded-lg overflow-hidden">

                {{-- Shift Information --}}
                <div class="p-6 border-b">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold">
                                {{ $cashierShift->cashier->name }}
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ $cashierShift->opened_at->format('d M Y H:i') }}

                                @if ($cashierShift->closed_at)
                                    &nbsp;—&nbsp;
                                    {{ $cashierShift->closed_at->format('d M Y H:i') }}
                                @endif
                            </p>
                        </div>

                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold
                            {{ $cashierShift->status === 'open'
                                ? 'bg-green-100 text-green-800'
                                : 'bg-gray-100 text-gray-700' }}">
                            {{ strtoupper($cashierShift->status) }}
                        </span>
                    </div>
                </div>

                {{-- Shift Summary --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 p-6">

                    <div>
                        <div class="text-sm text-gray-500">
                            Opening Balance
                        </div>
                        <div class="mt-1 font-semibold">
                            Rp {{ number_format($cashierShift->opening_balance, 0, ',', '.') }}
                        </div>
                    </div>

                    <div>
                        <div class="text-sm text-gray-500">
                            Cash Revenue (Net)
                        </div>
                        <div class="mt-1 font-semibold">
                            Rp {{ number_format($cashierShift->cash_revenue, 0, ',', '.') }}
                        </div>
                    </div>

                    <div>
                        <div class="text-sm text-gray-500">
                            Non-Cash Revenue (Net)
                        </div>
                        <div class="mt-1 font-semibold">
                            Rp {{ number_format($cashierShift->non_cash_revenue, 0, ',', '.') }}
                        </div>
                    </div>

                    <div>
                        <div class="text-sm text-gray-500">
                            Total Net Revenue
                        </div>
                        <div class="mt-1 font-semibold">
                            Rp {{ number_format($cashierShift->revenue, 0, ',', '.') }}
                        </div>
                    </div>

                    <div>
                        <div class="text-sm text-gray-500">
                            Expected Closing Balance
                        </div>
                        <div class="mt-1 font-semibold">
                            Rp {{ number_format($cashierShift->expected_closing_balance, 0, ',', '.') }}
                        </div>
                    </div>

                    <div>
                        <div class="text-sm text-gray-500">
                            Actual Closing Balance
                        </div>
                        <div class="mt-1 font-semibold">
                            @if ($cashierShift->closing_balance !== null)
                                Rp {{ number_format($cashierShift->closing_balance, 0, ',', '.') }}
                            @else
                                -
                            @endif
                        </div>
                    </div>

                    <div>
                        <div class="text-sm text-gray-500">
                            Difference
                        </div>
                        <div class="mt-1 font-semibold">
                            @if ($cashierShift->difference_amount !== null)
                                Rp {{ number_format($cashierShift->difference_amount, 0, ',', '.') }}
                            @else
                                -
                            @endif
                        </div>
                    </div>

                    <div>
                        <div class="text-sm text-gray-500">
                            Transactions
                        </div>
                        <div class="mt-1 font-semibold">
                            {{ $cashierShift->transaction_count }}
                        </div>
                    </div>

                </div>

                {{-- Payment History --}}
                <div class="border-t">
                    <div class="p-6 border-b">
                        <h3 class="text-lg font-semibold">
                            Payment History
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Includes successful, pending, failed, and refunded payment attempts.
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr class="text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    <th class="px-4 py-3">Payment No</th>
                                    <th class="px-4 py-3">Patient</th>
                                    <th class="px-4 py-3">Method</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">Amount</th>
                                    <th class="px-4 py-3 text-right">Refund</th>
                                    <th class="px-4 py-3 text-right">Net Amount</th>
                                    <th class="px-4 py-3">Date</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($cashierShift->payments as $payment)
                                    <tr>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            {{ $payment->payment_number }}
                                        </td>

                                        <td class="px-4 py-3">
                                            {{ $payment->invoice->registration->patient->name ?? '-' }}
                                        </td>

                                        <td class="px-4 py-3 whitespace-nowrap">
                                            {{ strtoupper($payment->payment_method) }}
                                        </td>

                                        <td class="px-4 py-3 whitespace-nowrap">
                                            @if ($payment->isRefunded())
                                                <span class="inline-flex px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                                    Refunded
                                                </span>
                                            @elseif ($payment->status === 'paid')
                                                <span class="inline-flex px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                    Paid
                                                </span>
                                            @elseif ($payment->status === 'pending')
                                                <span class="inline-flex px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                                    Pending
                                                </span>
                                            @else
                                                <span class="inline-flex px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                                    {{ ucfirst($payment->status) }}
                                                </span>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                        </td>

                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            @if ($payment->isRefunded())
                                                Rp {{ number_format($payment->refunded_amount ?? 0, 0, ',', '.') }}
                                            @else
                                                -
                                            @endif
                                        </td>

                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            Rp {{ number_format(
                                                $payment->isRefunded()
                                                    ? $payment->amount - ($payment->refunded_amount ?? 0)
                                                    : ($payment->status === 'paid' ? $payment->amount : 0),
                                                0,
                                                ',',
                                                '.'
                                            ) }}
                                        </td>

                                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                                            {{ $payment->paid_at?->format('d M Y H:i') ?? '-' }}

                                            @if ($payment->isRefunded())
                                                <div class="text-xs text-red-600 mt-1">
                                                    Refunded:
                                                    {{ $payment->refunded_at?->format('d M Y H:i') ?? '-' }}
                                                </div>
                                            @endif
                                        </td>
                                    </tr>

                                    @if ($payment->isRefunded() && $payment->refund_reason)
                                        <tr>
                                            <td colspan="8" class="px-4 py-2 bg-red-50 text-sm text-gray-600">
                                                <span class="font-semibold">Refund reason:</span>
                                                {{ $payment->refund_reason }}
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-10 text-center text-gray-500">
                                            No payment found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
