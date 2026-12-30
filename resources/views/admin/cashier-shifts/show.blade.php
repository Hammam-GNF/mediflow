<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-slate-900">
                    Cashier Shift Detail
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Review shift information, cash reconciliation, and payment history.
                </p>
            </div>

            <a
                href="{{ route('admin.cashier-shifts.index') }}"
                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
            >
                Back to Shifts
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Shift Information --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">
                            {{ $cashierShift->cashier?->name ?? 'Unknown Cashier' }}
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Opened {{ $cashierShift->opened_at->format('d M Y, H:i') }}

                            @if ($cashierShift->closed_at)
                                <span class="mx-1">·</span>
                                Closed {{ $cashierShift->closed_at->format('d M Y, H:i') }}
                            @endif
                        </p>
                    </div>

                    @if ($cashierShift->status === 'open')
                        <span class="inline-flex w-fit items-center rounded-full bg-amber-100 px-3 py-1.5 text-xs font-semibold text-amber-700">
                            Open Shift
                        </span>
                    @else
                        <span class="inline-flex w-fit items-center rounded-full bg-emerald-100 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                            Closed Shift
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-5 bg-slate-50/70 p-6 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-sm text-slate-500">Cashier</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ $cashierShift->cashier?->name ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-slate-500">Opening Time</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ $cashierShift->opened_at->format('d M Y, H:i') }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-slate-500">Closing Time</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ $cashierShift->closed_at?->format('d M Y, H:i') ?? 'Not closed yet' }}
                        </p>
                    </div>
                </div>

                @if ($cashierShift->notes)
                    <div class="border-t border-slate-200 px-6 py-4">
                        <p class="text-sm font-medium text-slate-600">
                            Shift Notes
                        </p>

                        <p class="mt-1 text-sm text-slate-700">
                            {{ $cashierShift->notes }}
                        </p>
                    </div>
                @endif
            </div>

            {{-- Financial Summary --}}
            <section>
                <div class="mb-4">
                    <h3 class="text-lg font-semibold text-slate-900">
                        Financial Summary
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Cash and non-cash transactions recorded during this shift.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Opening Balance
                        </p>

                        <p class="mt-2 text-xl font-bold text-slate-900">
                            Rp {{ number_format($cashierShift->opening_balance, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Cash Revenue (Net)
                        </p>

                        <p class="mt-2 text-xl font-bold text-emerald-600">
                            Rp {{ number_format($cashierShift->cash_revenue, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Non-Cash Revenue (Net)
                        </p>

                        <p class="mt-2 text-xl font-bold text-slate-900">
                            Rp {{ number_format($cashierShift->non_cash_revenue, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Total Net Revenue
                        </p>

                        <p class="mt-2 text-xl font-bold text-emerald-600">
                            Rp {{ number_format($cashierShift->revenue, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Expected Closing Balance
                        </p>

                        <p class="mt-2 text-xl font-bold text-slate-900">
                            Rp {{ number_format($cashierShift->expected_closing_balance, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Actual Closing Balance
                        </p>

                        <p class="mt-2 text-xl font-bold text-slate-900">
                            @if ($cashierShift->closing_balance !== null)
                                Rp {{ number_format($cashierShift->closing_balance, 0, ',', '.') }}
                            @else
                                <span class="text-slate-400">Not available</span>
                            @endif
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Difference
                        </p>

                        <p class="mt-2 text-xl font-bold
                            {{ $cashierShift->difference_amount === null
                                ? 'text-slate-400'
                                : ($cashierShift->difference_amount == 0
                                    ? 'text-emerald-600'
                                    : ($cashierShift->difference_amount > 0
                                        ? 'text-blue-600'
                                        : 'text-red-600'))
                            }}"
                        >
                            @if ($cashierShift->difference_amount !== null)
                                Rp {{ number_format($cashierShift->difference_amount, 0, ',', '.') }}
                            @else
                                Not available
                            @endif
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Transactions
                        </p>

                        <p class="mt-2 text-2xl font-bold text-slate-900">
                            {{ $cashierShift->transaction_count }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Payment History --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-5">
                    <h3 class="text-lg font-semibold text-slate-900">
                        Payment History
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Includes successful, pending, failed, and refunded payment attempts.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-[1100px] w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr class="text-left text-xs font-bold uppercase tracking-wider text-slate-600">
                                <th class="px-5 py-4">Payment No</th>
                                <th class="px-5 py-4">Patient</th>
                                <th class="px-5 py-4">Method</th>
                                <th class="px-5 py-4">Status</th>
                                <th class="px-5 py-4 text-right">Amount</th>
                                <th class="px-5 py-4 text-right">Refund</th>
                                <th class="px-5 py-4 text-right">Net Amount</th>
                                <th class="px-5 py-4">Date</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse ($cashierShift->payments as $payment)
                                <tr class="transition hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-5 py-4 font-mono font-medium text-slate-700">
                                        {{ $payment->payment_number }}
                                    </td>

                                    <td class="px-5 py-4 font-medium text-slate-700">
                                        {{ $payment->invoice?->registration?->patient?->name ?? '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                        {{ strtoupper($payment->payment_method) }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4">
                                        @if ($payment->isRefunded())
                                            <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                                Refunded
                                            </span>
                                        @elseif ($payment->status === 'paid')
                                            <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                                                Paid
                                            </span>
                                        @elseif ($payment->status === 'pending')
                                            <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                                                Pending
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                                {{ ucfirst($payment->status) }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right text-slate-700">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right text-slate-700">
                                        @if ($payment->isRefunded())
                                            Rp {{ number_format($payment->refunded_amount ?? 0, 0, ',', '.') }}
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right font-semibold text-slate-800">
                                        Rp {{ number_format(
                                            $payment->isRefunded()
                                                ? $payment->amount - ($payment->refunded_amount ?? 0)
                                                : ($payment->status === 'paid' ? $payment->amount : 0),
                                            0,
                                            ',',
                                            '.'
                                        ) }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                        {{ $payment->paid_at?->format('d M Y H:i') ?? '-' }}

                                        @if ($payment->isRefunded())
                                            <div class="mt-1 text-xs text-red-600">
                                                Refunded:
                                                {{ $payment->refunded_at?->format('d M Y H:i') ?? '-' }}
                                            </div>
                                        @endif
                                    </td>
                                </tr>

                                @if ($payment->isRefunded() && $payment->refund_reason)
                                    <tr class="bg-red-50/70">
                                        <td colspan="8" class="px-5 py-3 text-sm text-red-800">
                                            <span class="font-semibold">
                                                Refund reason:
                                            </span>

                                            {{ $payment->refund_reason }}
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-12 text-center">
                                        <p class="font-medium text-slate-700">
                                            No payment found.
                                        </p>

                                        <p class="mt-1 text-sm text-slate-500">
                                            There are no payment attempts recorded for this shift.
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </div>
</x-app-layout>
