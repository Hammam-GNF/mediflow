<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-xl font-semibold text-slate-800">
                Cashier Shift Report
            </h2>

            <p class="text-sm text-slate-500">
                Monitor cashier activity and daily cash reconciliation.
            </p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Report Filters --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-5">
                    <h3 class="text-base font-semibold text-slate-800">
                        Report Filters
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Filter cashier shifts by date, cashier, and status.
                    </p>
                </div>

                <form
                    method="GET"
                    action="{{ route('admin.reports.cashier-shifts') }}"
                >
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <div>
                            <x-input-label for="start_date" value="Start Date" />

                            <x-text-input
                                id="start_date"
                                name="start_date"
                                type="date"
                                value="{{ request('start_date') }}"
                                class="mt-1 block w-full"
                            />
                        </div>

                        <div>
                            <x-input-label for="end_date" value="End Date" />

                            <x-text-input
                                id="end_date"
                                name="end_date"
                                type="date"
                                value="{{ request('end_date') }}"
                                class="mt-1 block w-full"
                            />
                        </div>

                        <div>
                            <x-input-label for="cashier_id" value="Cashier" />

                            <select
                                id="cashier_id"
                                name="cashier_id"
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                                <option value="">All Cashiers</option>

                                @foreach ($cashiers as $cashier)
                                    <option
                                        value="{{ $cashier->id }}"
                                        @selected(request('cashier_id') == $cashier->id)
                                    >
                                        {{ $cashier->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="status" value="Shift Status" />

                            <select
                                id="status"
                                name="status"
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                                <option value="">All Status</option>

                                <option
                                    value="open"
                                    @selected(request('status') === 'open')
                                >
                                    Open
                                </option>

                                <option
                                    value="closed"
                                    @selected(request('status') === 'closed')
                                >
                                    Closed
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                        <x-primary-button>
                            Apply Filter
                        </x-primary-button>

                        <a
                            href="{{ route('admin.reports.cashier-shifts') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Reset
                        </a>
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
                                Preview or download the cashier shift report as PDF.
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <a
                                href="{{ route('admin.reports.cashier-shifts.pdf', request()->query()) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            >
                                Preview PDF
                            </a>

                            <a
                                href="{{ route('admin.reports.cashier-shifts.pdf.download', request()->query()) }}"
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
                                Preview or download cashier shift records as Excel.
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <a
                                href="{{ route('admin.reports.cashier-shifts.preview', request()->query()) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            >
                                Preview Excel
                            </a>

                            <a
                                href="{{ route('admin.reports.cashier-shifts.export', request()->query()) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-emerald-200 bg-white px-4 py-2.5 text-sm font-medium text-emerald-700 transition hover:bg-emerald-50"
                            >
                                Download Excel
                            </a>
                        </div>
                    </div>

                </div>
            </section>

            {{-- Report Summary --}}
            <section>
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-slate-800">
                        Report Summary
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Cashier shift statistics and reconciliation totals based on the selected filters.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Total Shifts
                        </p>

                        <p class="mt-2 text-2xl font-semibold text-slate-800">
                            {{ number_format($totalShifts) }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Open Shifts
                        </p>

                        <p class="mt-2 text-2xl font-semibold text-amber-600">
                            {{ number_format($openShifts) }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Closed Shifts
                        </p>

                        <p class="mt-2 text-2xl font-semibold text-slate-800">
                            {{ number_format($closedShifts) }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Total Revenue
                        </p>

                        <p class="mt-2 text-xl font-semibold text-emerald-600">
                            Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Opening Cash
                        </p>

                        <p class="mt-2 text-xl font-semibold text-slate-800">
                            Rp {{ number_format($totalOpeningBalance, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Expected Closing
                        </p>

                        <p class="mt-2 text-xl font-semibold text-slate-800">
                            Rp {{ number_format($totalExpectedClosing, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Actual Closing
                        </p>

                        <p class="mt-2 text-xl font-semibold text-slate-800">
                            Rp {{ number_format($totalClosingBalance, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Total Difference
                        </p>

                        <p class="mt-2 text-xl font-semibold
                            {{ $totalDifference == 0
                                ? 'text-emerald-600'
                                : ($totalDifference > 0 ? 'text-blue-600' : 'text-red-600')
                            }}"
                        >
                            Rp {{ number_format($totalDifference, 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Cashier Shift Table --}}
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-5">
                    <h3 class="text-base font-semibold text-slate-800">
                        Daily Cash Reconciliation
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Review cashier shift balances and reconciliation results.
                    </p>
                </div>

                <div class="overflow-x-auto p-5">
                    <table
                        id="cashier-shift-report-table"
                        class="min-w-[1100px] w-full text-sm"
                    >
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Cashier</th>
                                <th>Opening</th>
                                <th>Revenue</th>
                                <th>Expected</th>
                                <th>Actual</th>
                                <th>Difference</th>
                                <th>Status</th>
                                <th class="text-center">Detail</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($shifts as $shift)
                                @php
                                    $isOpen = $shift->status === 'open';
                                    $difference = $shift->difference_amount;
                                @endphp

                                <tr>
                                    <td
                                        data-order="{{ $shift->opened_at->timestamp }}"
                                        class="whitespace-nowrap"
                                    >
                                        {{ $shift->opened_at->format('d M Y H:i') }}
                                    </td>

                                    <td class="font-medium text-slate-700">
                                        {{ $shift->cashier?->name ?? '-' }}
                                    </td>

                                    <td data-order="{{ $shift->opening_balance }}">
                                        Rp {{ number_format($shift->opening_balance, 0, ',', '.') }}
                                    </td>

                                    <td data-order="{{ $shift->revenue }}">
                                        <div class="font-medium text-slate-700">
                                            Rp {{ number_format($shift->revenue, 0, ',', '.') }}
                                        </div>

                                        <div class="mt-1 text-xs text-slate-500">
                                            {{ $shift->transaction_count }} payments
                                        </div>
                                    </td>

                                    <td data-order="{{ $shift->expected_closing_balance }}">
                                        Rp {{ number_format($shift->expected_closing_balance, 0, ',', '.') }}
                                    </td>

                                    <td data-order="{{ $isOpen ? '' : $shift->closing_balance }}">
                                        @if ($isOpen)
                                            <span class="text-slate-400">-</span>
                                        @else
                                            Rp {{ number_format($shift->closing_balance, 0, ',', '.') }}
                                        @endif
                                    </td>

                                    <td
                                        data-order="{{ $isOpen ? '' : $difference }}"
                                        class="font-semibold"
                                    >
                                        @if ($isOpen)
                                            <span class="text-slate-400">-</span>
                                        @else
                                            <span class="{{ $difference == 0
                                                ? 'text-emerald-600'
                                                : ($difference > 0 ? 'text-blue-600' : 'text-red-600')
                                            }}">
                                                Rp {{ number_format($difference, 0, ',', '.') }}
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        @if ($isOpen)
                                            <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                                                Open
                                            </span>
                                        @elseif ($difference == 0)
                                            <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                                                Balanced
                                            </span>
                                        @elseif ($difference > 0)
                                            <span class="inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">
                                                Over
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                                Short
                                            </span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        <a
                                            href="{{ route('admin.cashier-shifts.show', $shift) }}"
                                            class="inline-flex items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 transition hover:bg-blue-100"
                                        >
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </div>

    @push('styles')
        <link
            rel="stylesheet"
            href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css"
        >

        <style>
            #cashier-shift-report-table {
                width: 100% !important;
                border-collapse: collapse !important;
                margin: 0 !important;
            }

            #cashier-shift-report-table thead th {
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

            #cashier-shift-report-table tbody td {
                padding: 16px 18px !important;
                border-bottom: 1px solid #f1f5f9 !important;
                color: #334155 !important;
                vertical-align: middle !important;
            }

            #cashier-shift-report-table tbody tr:hover {
                background: #f8fafc !important;
            }

            #cashier-shift-report-table_wrapper {
                width: 100%;
                color: #64748b;
                font-size: .875rem;
            }

            #cashier-shift-report-table_wrapper .dataTables_filter {
                float: none;
                display: flex;
                justify-content: flex-end;
                margin-bottom: 1.25rem;
            }

            #cashier-shift-report-table_wrapper .dataTables_filter label {
                width: 100%;
                text-align: right;
            }

            #cashier-shift-report-table_wrapper .dataTables_filter input {
                width: 100%;
                max-width: 320px;
                margin-left: 0;
                padding: .5rem .75rem;
                border: 1px solid #cbd5e1;
                border-radius: .5rem;
                color: #334155;
                font-size: .875rem;
            }

            #cashier-shift-report-table_wrapper .dataTables_filter input:focus {
                outline: 2px solid #bfdbfe;
                outline-offset: 1px;
                border-color: #3b82f6;
            }

            #cashier-shift-report-table_wrapper .dataTables_length,
            #cashier-shift-report-table_wrapper .dataTables_info {
                color: #64748b;
                font-size: .875rem;
            }

            #cashier-shift-report-table_wrapper .dataTables_length select {
                margin: 0 .35rem;
                padding: .35rem .5rem;
                border: 1px solid #cbd5e1;
                border-radius: .5rem;
                background: white;
                color: #334155;
            }

            #cashier-shift-report-table_wrapper .dataTables_paginate {
                padding-top: 1rem;
            }

            #cashier-shift-report-table_wrapper .dataTables_paginate .paginate_button {
                margin: 0 .125rem;
                border-radius: .5rem !important;
            }

            #cashier-shift-report-table_wrapper .dataTables_paginate .paginate_button.current,
            #cashier-shift-report-table_wrapper .dataTables_paginate .paginate_button.current:hover {
                border: 1px solid #bfdbfe !important;
                background: #eff6ff !important;
                color: #1d4ed8 !important;
            }

            #cashier-shift-report-table_wrapper .dataTables_paginate .paginate_button:hover {
                border: 1px solid #e2e8f0 !important;
                background: #f8fafc !important;
                color: #334155 !important;
            }

            #cashier-shift-report-table_wrapper table.dataTable.no-footer {
                border-bottom: 1px solid #e2e8f0;
            }

            @media (max-width: 640px) {
                #cashier-shift-report-table_wrapper .dataTables_filter {
                    justify-content: stretch;
                }

                #cashier-shift-report-table_wrapper .dataTables_filter label {
                    text-align: left;
                }

                #cashier-shift-report-table_wrapper .dataTables_filter input {
                    max-width: none;
                    margin-top: .5rem;
                }
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                if ($.fn.DataTable.isDataTable('#cashier-shift-report-table')) {
                    return;
                }

                $('#cashier-shift-report-table').DataTable({
                    processing: true,
                    serverSide: false,
                    responsive: false,
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    order: [[0, 'desc']],
                    searchDelay: 400,

                    language: {
                        search: '',
                        searchPlaceholder: 'Search cashier shifts...',
                        processing: 'Loading cashier shift reports...',
                        emptyTable: 'No cashier shift reports available.',
                        zeroRecords: 'No matching cashier shift reports found.',
                        lengthMenu: 'Show _MENU_ entries',
                        info: 'Showing _START_ to _END_ of _TOTAL_ shifts',
                        infoEmpty: 'No shifts available',
                        infoFiltered: '(filtered from _MAX_ total shifts)',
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
