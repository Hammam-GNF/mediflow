<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-xl font-semibold text-slate-800">
                Patient Report
            </h2>

            <p class="text-sm text-slate-500">
                View patient statistics and demographic information.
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
                        Filter patient records by gender and patient status.
                    </p>
                </div>

                <form method="GET" action="{{ route('admin.reports.patients') }}">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="gender" value="Gender" />

                            <select
                                id="gender"
                                name="gender"
                                class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                                <option value="">All Gender</option>
                                <option value="male" @selected(request('gender') == 'male')>
                                    Male
                                </option>
                                <option value="female" @selected(request('gender') == 'female')>
                                    Female
                                </option>
                            </select>
                        </div>

                        <div>
                            <x-input-label for="is_active" value="Status" />

                            <select
                                id="is_active"
                                name="is_active"
                                class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                                <option value="">All Status</option>
                                <option value="1" @selected(request('is_active') === '1')>
                                    Active
                                </option>
                                <option value="0" @selected(request('is_active') === '0')>
                                    Inactive
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                        <x-primary-button>
                            Apply Filter
                        </x-primary-button>

                        <a
                            href="{{ route('admin.reports.patients') }}"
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
                        Preview or download the patient report as PDF. Current filters will be applied.
                    </p>
                </div>

                <div class="rounded-lg border border-slate-200 p-4">
                    <div class="mb-3">
                        <h4 class="text-sm font-semibold text-slate-700">
                            PDF Document
                        </h4>

                        <p class="mt-1 text-xs text-slate-500">
                            Preview or download patient statistics and demographic information.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a
                            href="{{ route('admin.reports.patients.pdf', request()->query()) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Preview PDF
                        </a>

                        <a
                            href="{{ route('admin.reports.patients.pdf.download', request()->query()) }}"
                            class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-medium text-red-700 transition hover:bg-red-50"
                        >
                            Download PDF
                        </a>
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
                        Patient statistics based on the selected filters.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Total Patients
                        </p>

                        <p class="mt-2 text-2xl font-semibold text-slate-800">
                            {{ number_format($totalPatients) }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Active Patients
                        </p>

                        <p class="mt-2 text-2xl font-semibold text-green-600">
                            {{ number_format($activePatients) }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Inactive Patients
                        </p>

                        <p class="mt-2 text-2xl font-semibold text-red-600">
                            {{ number_format($inactivePatients) }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Patient Table --}}
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="text-base font-semibold text-slate-800">
                        Patient List
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        View registered patients based on the selected filters.
                    </p>
                </div>

                <div class="overflow-x-auto p-5">
                    <table id="patientsTable" class="min-w-[750px] w-full text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-4 py-3 text-left">MRN</th>
                                <th class="px-4 py-3 text-left">Name</th>
                                <th class="px-4 py-3 text-left">Gender</th>
                                <th class="px-4 py-3 text-left">Phone</th>
                                <th class="px-4 py-3 text-left">Status</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($patients as $patient)
                                <tr class="transition hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-4 py-3 font-mono font-medium text-slate-700">
                                        {{ $patient->medical_record_number }}
                                    </td>

                                    <td class="px-4 py-3 font-medium text-slate-700">
                                        {{ $patient->name }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                        {{ ucfirst($patient->gender) }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                        {{ $patient->phone ?: '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($patient->is_active)
                                            <span class="inline-flex rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                                Active
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700">
                                                Inactive
                                            </span>
                                        @endif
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
            #patientsTable_wrapper {
                color: #475569;
                font-size: 0.875rem;
            }

            #patientsTable_wrapper .dataTables_length,
            #patientsTable_wrapper .dataTables_filter {
                margin-bottom: 1rem;
            }

            #patientsTable_wrapper .dataTables_filter input {
                width: 220px;
                margin-left: 0.5rem;
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                padding: 0.5rem 0.75rem;
                outline: none;
            }

            #patientsTable_wrapper .dataTables_filter input:focus {
                border-color: #3b82f6;
                box-shadow: 0 0 0 2px rgb(59 130 246 / 15%);
            }

            #patientsTable_wrapper .dataTables_length select {
                margin: 0 0.35rem;
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                padding: 0.35rem;
            }

            #patientsTable_wrapper .dataTables_info {
                padding-top: 1rem;
            }

            #patientsTable_wrapper .dataTables_paginate {
                padding-top: 0.75rem;
            }

            #patientsTable_wrapper .paginate_button {
                border-radius: 0.375rem !important;
            }

            #patientsTable_wrapper .paginate_button.current {
                border: 1px solid #2563eb !important;
                background: #2563eb !important;
                color: white !important;
            }

            #patientsTable_wrapper table.dataTable {
                border-collapse: collapse !important;
                width: 100% !important;
                margin: 0 !important;
            }

            #patientsTable_wrapper table.dataTable thead th {
                border-bottom: 1px solid #e2e8f0;
            }

            #patientsTable_wrapper table.dataTable.no-footer {
                border-bottom: 1px solid #e2e8f0;
            }

            @media (max-width: 640px) {
                #patientsTable_wrapper .dataTables_filter input {
                    display: block;
                    width: 100%;
                    margin: 0.5rem 0 0;
                }

                #patientsTable_wrapper .dataTables_length,
                #patientsTable_wrapper .dataTables_filter {
                    float: none;
                    text-align: left;
                }
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                if ($.fn.DataTable.isDataTable('#patientsTable')) {
                    return;
                }

                $('#patientsTable').DataTable({
                    processing: true,
                    serverSide: false,
                    responsive: false,
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    order: [[1, 'asc']],
                    searchDelay: 400,
                    language: {
                        search: '',
                        searchPlaceholder: 'Search patient data...',
                        processing: 'Loading patient data...',
                        emptyTable: 'No patient data available.',
                        zeroRecords: 'No matching patient records found.',
                        lengthMenu: 'Show _MENU_ entries',
                        info: 'Showing _START_ to _END_ of _TOTAL_ patients',
                        infoEmpty: 'No patients available',
                        infoFiltered: '(filtered from _MAX_ total patients)',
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
