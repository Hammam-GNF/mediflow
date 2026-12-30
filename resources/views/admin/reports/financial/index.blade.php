<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-xl font-semibold text-slate-800">
                Financial Report
            </h2>

            <p class="text-sm text-slate-500">
                Gross receipts, refunds and net revenue.
            </p>
        </div>
    </x-slot>

    @push('styles')
        <link
            rel="stylesheet"
            href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css"
        >

        <style>
            #financialTable {
                width: 100% !important;
                border-collapse: collapse !important;
                margin: 0 !important;
            }

            #financialTable thead th {
                padding: 14px 18px !important;
                border-bottom: 1px solid #e2e8f0 !important;
                background: #f8fafc !important;
                color: #475569 !important;
                font-size: 12px !important;
                font-weight: 700 !important;
                letter-spacing: .05em !important;
                text-transform: uppercase !important;
                white-space: nowrap !important;
            }

            #financialTable tbody td {
                padding: 16px 18px !important;
                border-bottom: 1px solid #f1f5f9 !important;
                color: #334155 !important;
                vertical-align: middle !important;
            }

            #financialTable tbody tr:hover {
                background: #f8fafc !important;
            }

            #financialTable_wrapper {
                width: 100%;
                color: #64748b;
                font-size: .875rem;
            }

            #financialTable_wrapper .dataTables_filter {
                float: none;
                display: flex;
                justify-content: flex-end;
                margin-bottom: 1.25rem;
            }

            #financialTable_wrapper .dataTables_filter label {
                width: 100%;
                text-align: right;
            }

            #financialTable_wrapper .dataTables_filter input {
                width: 100%;
                max-width: 320px;
                margin-left: 0;
                padding: .5rem .75rem;
                border: 1px solid #cbd5e1;
                border-radius: .5rem;
                color: #334155;
                font-size: .875rem;
            }

            #financialTable_wrapper .dataTables_filter input:focus {
                outline: 2px solid #bfdbfe;
                outline-offset: 1px;
                border-color: #3b82f6;
            }

            #financialTable_wrapper .dataTables_length,
            #financialTable_wrapper .dataTables_info {
                color: #64748b;
                font-size: .875rem;
            }

            #financialTable_wrapper .dataTables_length select {
                margin: 0 .35rem;
                padding: .35rem .5rem;
                border: 1px solid #cbd5e1;
                border-radius: .5rem;
                background: white;
                color: #334155;
            }

            #financialTable_wrapper .dataTables_paginate {
                padding-top: 1rem;
            }

            #financialTable_wrapper .dataTables_paginate .paginate_button {
                margin: 0 .125rem;
                border-radius: .5rem !important;
            }

            #financialTable_wrapper .dataTables_paginate .paginate_button.current,
            #financialTable_wrapper .dataTables_paginate .paginate_button.current:hover {
                border: 1px solid #bfdbfe !important;
                background: #eff6ff !important;
                color: #1d4ed8 !important;
            }

            #financialTable_wrapper .dataTables_paginate .paginate_button:hover {
                border: 1px solid #e2e8f0 !important;
                background: #f8fafc !important;
                color: #334155 !important;
            }

            #financialTable_wrapper table.dataTable.no-footer {
                border-bottom: 1px solid #e2e8f0;
            }

            @media (max-width: 640px) {
                #financialTable_wrapper .dataTables_filter {
                    justify-content: stretch;
                }

                #financialTable_wrapper .dataTables_filter label {
                    text-align: left;
                }

                #financialTable_wrapper .dataTables_filter input {
                    max-width: none;
                    margin-top: .5rem;
                }
            }
        </style>
    @endpush

    <div class="py-6">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Report Filters --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-5">
                    <h3 class="text-base font-semibold text-slate-800">
                        Report Filters
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Select a date range to filter financial transactions.
                    </p>
                </div>

                <form
                    method="GET"
                    action="{{ route('admin.reports.financial') }}"
                >
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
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

                        <div class="flex flex-wrap items-end gap-2">
                            <x-primary-button class="justify-center">
                                Apply Filter
                            </x-primary-button>

                            <a
                                href="{{ route('admin.reports.financial') }}"
                                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            >
                                Reset
                            </a>
                        </div>
                    </div>
                </form>
            </section>

            {{-- Export Report --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-slate-800">
                        Export Report
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Preview the report before downloading. Current filters will be applied.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

                    {{-- PDF --}}
                    <div class="rounded-lg border border-slate-200 p-4">
                        <div class="mb-3">
                            <h4 class="text-sm font-semibold text-slate-700">
                                PDF Document
                            </h4>

                            <p class="mt-1 text-xs text-slate-500">
                                Preview or download the financial report as PDF.
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <a
                                href="{{ route('admin.reports.financial.pdf', request()->query()) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            >
                                Preview PDF
                            </a>

                            <a
                                href="{{ route('admin.reports.financial.pdf.download', request()->query()) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-medium text-red-700 transition hover:bg-red-50"
                            >
                                Download PDF
                            </a>
                        </div>
                    </div>

                    {{-- Excel --}}
                    <div class="rounded-lg border border-slate-200 p-4">
                        <div class="mb-3">
                            <h4 class="text-sm font-semibold text-slate-700">
                                Excel Spreadsheet
                            </h4>

                            <p class="mt-1 text-xs text-slate-500">
                                Preview or download financial transactions as Excel.
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <a
                                href="{{ route('admin.reports.financial.preview', request()->query()) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            >
                                Preview Excel
                            </a>

                            <a
                                href="{{ route('admin.reports.financial.export', request()->query()) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-emerald-200 bg-white px-4 py-2.5 text-sm font-medium text-emerald-700 transition hover:bg-emerald-50"
                            >
                                Download Excel
                            </a>
                        </div>
                    </div>

                </div>
            </section>

            {{-- Revenue Summary --}}
            <section>
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-slate-800">
                        Revenue Summary
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Financial performance for the selected period.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Gross Receipts
                        </p>

                        <p class="mt-2 text-2xl font-semibold text-slate-800">
                            Rp {{ number_format($grossReceipts, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Total Refunds
                        </p>

                        <p class="mt-2 text-2xl font-semibold text-red-600">
                            Rp {{ number_format($totalRefunds, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Net Revenue
                        </p>

                        <p class="mt-2 text-2xl font-semibold text-emerald-600">
                            Rp {{ number_format($netRevenue, 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Transaction Summary --}}
            <section>
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-slate-800">
                        Transaction Summary
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Transaction counts for the selected period.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Successful Transactions
                        </p>

                        <p class="mt-2 text-2xl font-semibold text-slate-800">
                            {{ number_format($totalTransactions) }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Refund Transactions
                        </p>

                        <p class="mt-2 text-2xl font-semibold text-red-600">
                            {{ number_format($totalRefundTransactions) }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Financial Transactions --}}
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-5">
                    <h3 class="text-base font-semibold text-slate-800">
                        Financial Transactions
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Payment and refund history based on their respective transaction dates.
                    </p>
                </div>

                <div class="overflow-x-auto p-5">
                    <table
                        id="financialTable"
                        class="min-w-[900px] w-full text-sm"
                    >
                        <thead>
                            <tr>
                                <th>Payment No</th>
                                <th>Patient</th>
                                <th>Type</th>
                                <th>Method</th>
                                <th class="text-right">Amount</th>
                                <th>Date</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($events as $event)
                                @php
                                    $payment = $event['payment'];
                                    $isRefund = $event['type'] === 'refund';
                                @endphp

                                <tr>
                                    <td class="whitespace-nowrap font-mono font-medium text-slate-700">
                                        {{ $payment->payment_number }}
                                    </td>

                                    <td class="font-medium text-slate-700">
                                        {{ $payment->invoice?->registration?->patient?->name ?? '-' }}
                                    </td>

                                    <td class="whitespace-nowrap">
                                        @if ($isRefund)
                                            <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                                Refund
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                                                Payment
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap text-slate-600">
                                        {{ strtoupper($payment->payment_method) }}
                                    </td>

                                    <td
                                        class="whitespace-nowrap text-right font-semibold {{ $isRefund ? 'text-red-600' : 'text-emerald-700' }}"
                                        data-order="{{ $event['amount'] }}"
                                    >
                                        {{ $isRefund ? '-' : '+' }}Rp {{ number_format($event['amount'], 0, ',', '.') }}
                                    </td>

                                    <td
                                        class="whitespace-nowrap text-slate-600"
                                        data-order="{{ $event['event_at']?->timestamp ?? 0 }}"
                                    >
                                        {{ $event['event_at']?->format('d M Y H:i') ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </div>

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                if ($.fn.DataTable.isDataTable('#financialTable')) {
                    return;
                }

                $('#financialTable').DataTable({
                    processing: true,
                    serverSide: false,
                    responsive: false,
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    order: [[5, 'desc']],
                    searchDelay: 400,

                    language: {
                        search: '',
                        searchPlaceholder: 'Search financial transactions...',
                        processing: 'Loading financial transactions...',
                        emptyTable: 'No financial transactions available.',
                        zeroRecords: 'No matching financial transactions found.',
                        lengthMenu: 'Show _MENU_ entries',
                        info: 'Showing _START_ to _END_ of _TOTAL_ transactions',
                        infoEmpty: 'No transactions available',
                        infoFiltered: '(filtered from _MAX_ total transactions)',
                        paginate: {
                            previous: 'Previous',
                            next: 'Next'
                        }
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
