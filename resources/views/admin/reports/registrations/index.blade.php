<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-xl font-semibold text-slate-800">
                Registration Report
            </h2>

            <p class="text-sm text-slate-500">
                View registration history and outpatient visit statistics.
            </p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Filters --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-slate-800">
                        Report Filters
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Filter registration records by date, doctor, or polyclinic.
                    </p>
                </div>

                <form method="GET" action="{{ route('admin.reports.registrations') }}">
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
                            <x-input-label for="doctor_id" value="Doctor" />

                            <select
                                id="doctor_id"
                                name="doctor_id"
                                class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                                <option value="">All Doctors</option>

                                @foreach ($doctors as $doctor)
                                    <option
                                        value="{{ $doctor->id }}"
                                        @selected(request('doctor_id') == $doctor->id)
                                    >
                                        {{ $doctor->user?->name ?? 'Unknown Doctor' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="polyclinic_id" value="Polyclinic" />

                            <select
                                id="polyclinic_id"
                                name="polyclinic_id"
                                class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                                <option value="">All Polyclinics</option>

                                @foreach ($polyclinics as $polyclinic)
                                    <option
                                        value="{{ $polyclinic->id }}"
                                        @selected(request('polyclinic_id') == $polyclinic->id)
                                    >
                                        {{ $polyclinic->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                        <x-primary-button>
                            Apply Filter
                        </x-primary-button>

                        <a
                            href="{{ route('admin.reports.registrations') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Reset
                        </a>
                    </div>
                </form>
            </section>

            {{-- Export --}}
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
                                Preview or download the registration report as PDF.
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <a
                                href="{{ route('admin.reports.registrations.pdf', request()->query()) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            >
                                Preview PDF
                            </a>

                            <a
                                href="{{ route('admin.reports.registrations.pdf.download', request()->query()) }}"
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
                                Preview or download registration records as Excel.
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <a
                                href="{{ route('admin.reports.registrations.preview', request()->query()) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            >
                                Preview Excel
                            </a>

                            <a
                                href="{{ route('admin.reports.registrations.export', request()->query()) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-emerald-200 bg-white px-4 py-2.5 text-sm font-medium text-emerald-700 transition hover:bg-emerald-50"
                            >
                                Download Excel
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Summary --}}
            <section class="space-y-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-800">
                        Report Summary
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Registration statistics based on the selected filters.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Total Registrations
                        </p>

                        <p class="mt-2 text-2xl font-semibold text-slate-800">
                            {{ number_format($totalRegistrations) }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Registration Table --}}
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="text-base font-semibold text-slate-800">
                        Registration History
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        View patient registrations based on the selected filters.
                    </p>
                </div>

                <div class="overflow-x-auto p-5">
                    <table id="registrationsTable" class="min-w-[950px] w-full text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-4 py-3 text-left">Registration No</th>
                                <th class="px-4 py-3 text-left">Patient</th>
                                <th class="px-4 py-3 text-left">Doctor</th>
                                <th class="px-4 py-3 text-left">Polyclinic</th>
                                <th class="px-4 py-3 text-left">Date</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($registrations as $registration)
                                <tr class="transition hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-4 py-3 font-mono font-medium text-slate-700">
                                        {{ $registration->registration_number }}
                                    </td>

                                    <td class="px-4 py-3 font-medium text-slate-700">
                                        {{ $registration->patient?->name ?? '-' }}
                                    </td>

                                    <td class="px-4 py-3 text-slate-600">
                                        {{ $registration->doctor?->user?->name ?? '-' }}
                                    </td>

                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">
                                            {{ $registration->polyclinic?->name ?? '-' }}
                                        </span>
                                    </td>

                                    <td
                                        class="whitespace-nowrap px-4 py-3 text-slate-600"
                                        data-order="{{ $registration->registration_date?->timestamp ?? 0 }}"
                                    >
                                        {{ $registration->registration_date?->format('d M Y H:i') ?? '-' }}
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
        />

        <style>
            #registrationsTable {
                width: 100% !important;
                border-collapse: collapse !important;
                margin: 0 !important;
            }

            #registrationsTable thead th {
                padding: 14px 18px !important;
                border-bottom: 1px solid #e2e8f0 !important;
                background: #f8fafc !important;
                color: #475569 !important;
                font-size: 12px !important;
                font-weight: 700 !important;
                letter-spacing: 0.05em !important;
                text-transform: uppercase !important;
                white-space: nowrap !important;
            }

            #registrationsTable tbody td {
                padding: 16px 18px !important;
                border-bottom: 1px solid #f1f5f9 !important;
                color: #334155 !important;
                vertical-align: middle !important;
            }

            #registrationsTable tbody tr:hover {
                background: #f8fafc !important;
            }

            #registrationsTable_wrapper {
                width: 100%;
                color: #64748b;
                font-size: 0.875rem;
            }

            #registrationsTable_wrapper .dataTables_filter {
                display: flex;
                justify-content: flex-end;
                float: none;
                margin-bottom: 1.25rem;
            }

            #registrationsTable_wrapper .dataTables_filter label {
                width: 100%;
                text-align: right;
            }

            #registrationsTable_wrapper .dataTables_filter input {
                width: 100%;
                max-width: 320px;
                margin-left: 0;
                padding: 0.5rem 0.75rem;
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                color: #334155;
                font-size: 0.875rem;
            }

            #registrationsTable_wrapper .dataTables_filter input:focus {
                outline: 2px solid #bfdbfe;
                outline-offset: 1px;
                border-color: #3b82f6;
            }

            #registrationsTable_wrapper .dataTables_length,
            #registrationsTable_wrapper .dataTables_info {
                color: #64748b;
                font-size: 0.875rem;
            }

            #registrationsTable_wrapper .dataTables_length select {
                margin: 0 0.35rem;
                padding: 0.35rem 0.5rem;
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                background: white;
                color: #334155;
            }

            #registrationsTable_wrapper .dataTables_paginate {
                padding-top: 1rem;
            }

            #registrationsTable_wrapper .dataTables_paginate .paginate_button {
                margin: 0.125rem;
                border-radius: 0.5rem;
            }

            #registrationsTable_wrapper .dataTables_paginate .paginate_button.current,
            #registrationsTable_wrapper .dataTables_paginate .paginate_button.current:hover {
                border: 1px solid #bfdbfe !important;
                background: #eff6ff !important;
                color: #1d4ed8 !important;
            }

            #registrationsTable_wrapper .dataTables_paginate .paginate_button:hover {
                border: 1px solid #e2e8f0 !important;
                background: #f8fafc !important;
                color: #334155 !important;
            }

            #registrationsTable_wrapper table.dataTable.no-footer {
                border-bottom: 1px solid #e2e8f0;
            }

            @media (max-width: 640px) {
                #registrationsTable_wrapper .dataTables_filter {
                    justify-content: stretch;
                }

                #registrationsTable_wrapper .dataTables_filter label {
                    text-align: left;
                }

                #registrationsTable_wrapper .dataTables_filter input {
                    max-width: none;
                    margin-top: 0.5rem;
                }
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                if ($.fn.DataTable.isDataTable('#registrationsTable')) {
                    return;
                }

                $('#registrationsTable').DataTable({
                    processing: true,
                    serverSide: false,
                    responsive: false,
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    order: [[4, 'desc']],
                    searchDelay: 400,
                    language: {
                        search: '',
                        searchPlaceholder: 'Search registration data...',
                        processing: 'Loading registration data...',
                        emptyTable: 'No registration data available.',
                        zeroRecords: 'No matching registration records found.',
                        lengthMenu: 'Show _MENU_ entries',
                        info: 'Showing _START_ to _END_ of _TOTAL_ registrations',
                        infoEmpty: 'No registrations available',
                        infoFiltered: '(filtered from _MAX_ total registrations)',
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
