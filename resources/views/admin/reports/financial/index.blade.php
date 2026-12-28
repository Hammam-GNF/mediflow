<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Financial Report
            </h2>
            <p class="text-sm text-slate-500">
                Gross receipts, refunds and net revenue.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-[90rem] mx-auto px-6 lg:px-8">

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
                <form method="GET" action="{{ route('admin.reports.financial') }}">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                        <div>
                            <x-input-label for="start_date" value="Start Date" />
                            <x-text-input
                                id="start_date"
                                name="start_date"
                                type="date"
                                value="{{ $startDate }}"
                                class="mt-1 block w-full"
                            />
                        </div>

                        <div>
                            <x-input-label for="end_date" value="End Date" />
                            <x-text-input
                                id="end_date"
                                name="end_date"
                                type="date"
                                value="{{ $endDate }}"
                                class="mt-1 block w-full"
                            />
                        </div>

                        <div class="flex gap-2 items-end">
                            <x-primary-button>
                                Filter
                            </x-primary-button>

                            <a
                                href="{{ route('admin.reports.financial.pdf', request()->query()) }}"
                                class="inline-flex items-center rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700 hover:bg-red-100"
                            >
                                Export PDF
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <p class="text-sm text-slate-500">Gross Receipts</p>
                    <h3 class="text-2xl font-bold mt-2">
                        Rp {{ number_format($grossReceipts, 0, ',', '.') }}
                    </h3>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <p class="text-sm text-slate-500">Total Refunds</p>
                    <h3 class="text-2xl font-bold mt-2 text-red-600">
                        Rp {{ number_format($totalRefunds, 0, ',', '.') }}
                    </h3>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <p class="text-sm text-slate-500">Net Revenue</p>
                    <h3 class="text-2xl font-bold mt-2">
                        Rp {{ number_format($netRevenue, 0, ',', '.') }}
                    </h3>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <p class="text-sm text-slate-500">Successful Transactions</p>
                    <h3 class="text-2xl font-bold mt-2">
                        {{ $totalTransactions }}
                    </h3>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <p class="text-sm text-slate-500">Refund Transactions</p>
                    <h3 class="text-2xl font-bold mt-2">
                        {{ $totalRefundTransactions }}
                    </h3>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-6 border-b border-slate-200">
                    <h3 class="text-lg font-semibold text-slate-800">
                        Financial Transactions
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Payment and refund history based on their respective transaction dates.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-slate-600 uppercase tracking-wide text-xs">
                            <tr>
                                <th class="px-6 py-4 text-left">Payment No</th>
                                <th class="px-6 py-4 text-left">Patient</th>
                                <th class="px-6 py-4 text-left">Type</th>
                                <th class="px-6 py-4 text-left">Method</th>
                                <th class="px-6 py-4 text-right">Amount</th>
                                <th class="px-6 py-4 text-left">Date</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-200">
                            @forelse($events as $event)
                                @php
                                    $payment = $event['payment'];
                                @endphp

                                <tr>
                                    <td class="px-6 py-4 font-mono font-medium text-slate-700">
                                        {{ $payment->payment_number }}
                                    </td>

                                    <td class="px-6 py-4">
                                        {{ $payment->invoice?->registration?->patient?->name ?? '-' }}
                                    </td>

                                    <td class="px-6 py-4">
                                        @if($event['type'] === 'refund')
                                            <span class="rounded-full px-3 py-1 text-xs font-semibold bg-red-100 text-red-700">
                                                REFUND
                                            </span>
                                        @else
                                            <span class="rounded-full px-3 py-1 text-xs font-semibold bg-emerald-100 text-emerald-700">
                                                PAYMENT
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4">
                                        {{ strtoupper($payment->payment_method) }}
                                    </td>

                                    <td class="px-6 py-4 text-right font-medium {{ $event['type'] === 'refund' ? 'text-red-600' : '' }}">
                                        {{ $event['type'] === 'refund' ? '-' : '+' }}
                                        Rp {{ number_format($event['amount'], 0, ',', '.') }}
                                    </td>

                                    <td class="px-6 py-4">
                                        {{ $event['event_at']?->format('d-m-Y H:i') ?? '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-6 text-slate-500">
                                        No data available.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
