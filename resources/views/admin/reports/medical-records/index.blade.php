<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-xl font-semibold text-slate-800">
                Medical Record Report
            </h2>
            <p class="text-sm text-slate-500">
                View examination history and medical record statistics.
            </p>
        </div>
    </x-slot>

    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">

        <style>
            .dataTables_wrapper .dataTables_filter input {
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                padding: 0.5rem 0.75rem;
                margin-left: 0.5rem;
                outline: none;
            }

            .dataTables_wrapper .dataTables_filter input:focus {
                border-color: #3b82f6;
                box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.12);
            }

            .dataTables_wrapper .dataTables_length select {
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                padding: 0.35rem 0.5rem;
                margin: 0 0.35rem;
            }

            .dataTables_wrapper .dataTables_paginate .paginate_button {
                border-radius: 0.5rem !important;
            }

            .dataTables_wrapper .dataTables_paginate .paginate_button.current {
                border: 1px solid #bfdbfe !important;
                background: #eff6ff !important;
                color: #1d4ed8 !important;
            }

            table.dataTable.no-footer {
                border-bottom: 1px solid #e2e8f0;
            }

            table.dataTable thead th {
                border-bottom: 1px solid #e2e8f0;
            }

            @media (max-width: 640px) {
                .dataTables_wrapper .dataTables_filter {
                    float: none;
                    text-align: left;
                    margin-top: 1rem;
                }

                .dataTables_wrapper .dataTables_filter input {
                    width: 100%;
                    margin: 0.5rem 0 0;
                }

                .dataTables_wrapper .dataTables_length {
                    float: none;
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
                        Filter medical records by examination date, doctor, or patient.
                    </p>
                </div>

                <form method="GET" action="{{ route('admin.reports.medical-records') }}">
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
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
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
                            <x-input-label for="patient_id" value="Patient" />
                            <select
                                id="patient_id"
                                name="patient_id"
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                                <option value="">All Patients</option>

                                @foreach ($patients as $patient)
                                    <option
                                        value="{{ $patient->id }}"
                                        @selected(request('patient_id') == $patient->id)
                                    >
                                        {{ $patient->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4">
                        <x-primary-button class="justify-center">
                            Apply Filter
                        </x-primary-button>

                        <a
                            href="{{ route('admin.reports.medical-records') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Reset
                        </a>
                    </div>
                </form>
            </section>

            {{-- Export Report --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-5">
                    <h3 class="text-base font-semibold text-slate-800">
                        Export Report
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Preview or download the medical records report in PDF format.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4">
                    <div class="rounded-lg border border-slate-200 p-4">
                        <h4 class="text-sm font-semibold text-slate-800">
                            PDF Document
                        </h4>
                        <p class="mt-1 text-sm text-slate-500">
                            Preview or download the medical records report as a PDF document.
                        </p>

                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            <a
                                href="{{ route('admin.reports.medical-records.pdf', request()->query()) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            >
                                Preview PDF
                            </a>

                            <a
                                href="{{ route('admin.reports.medical-records.pdf.download', request()->query()) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-medium text-red-700 transition hover:bg-red-50"
                            >
                                Download PDF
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
                        Overview of medical records matching the selected filters.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            Total Medical Records
                        </p>
                        <p class="mt-2 text-2xl font-semibold text-slate-800">
                            {{ $totalMedicalRecords }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Medical Record History --}}
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-5">
                    <h3 class="text-base font-semibold text-slate-800">
                        Medical Record History
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Examination records based on the selected filters.
                    </p>
                </div>

                <div class="p-5">
                    <div class="overflow-x-auto">
                        <table id="medicalRecordsTable" class="min-w-[1100px] w-full text-sm">
                            <thead class="bg-slate-50">
                                <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                                    <th class="px-5 py-4">MRN</th>
                                    <th class="px-5 py-4">Patient</th>
                                    <th class="px-5 py-4">Doctor</th>
                                    <th class="px-5 py-4">Complaint</th>
                                    <th class="px-5 py-4">Diagnosis</th>
                                    <th class="px-5 py-4">Examined At</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach ($medicalRecords as $record)
                                    <tr class="transition hover:bg-slate-50">
                                        <td class="whitespace-nowrap px-5 py-4 font-mono font-medium text-slate-700">
                                            {{ $record->registration?->patient?->medical_record_number ?? '-' }}
                                        </td>

                                        <td class="px-5 py-4 font-medium text-slate-700">
                                            {{ $record->registration?->patient?->name ?? '-' }}
                                        </td>

                                        <td class="px-5 py-4 text-slate-600">
                                            {{ $record->registration?->doctor?->user?->name ?? '-' }}
                                        </td>

                                        <td class="max-w-xs px-5 py-4 text-slate-600">
                                            {{ $record->chief_complaint ?: '-' }}
                                        </td>

                                        <td class="max-w-xs px-5 py-4 text-slate-600">
                                            {{ $record->diagnosis ?: '-' }}
                                        </td>

                                        <td
                                            class="whitespace-nowrap px-5 py-4 text-slate-600"
                                            data-order="{{ $record->examined_at?->timestamp ?? 0 }}"
                                        >
                                            {{ $record->examined_at?->format('d M Y H:i') ?? '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

        </div>
    </div>

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(document).ready(function () {
                if ($.fn.DataTable.isDataTable('#medicalRecordsTable')) {
                    return;
                }

                $('#medicalRecordsTable').DataTable({
                    processing: true,
                    serverSide: false,
                    responsive: false,
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    order: [[5, 'desc']],
                    searchDelay: 400,
                    language: {
                        search: '',
                        searchPlaceholder: 'Search medical records...',
                        lengthMenu: 'Show _MENU_ entries',
                        processing: 'Loading medical records...',
                        emptyTable: 'No medical record data available.',
                        zeroRecords: 'No matching medical records found.',
                        info: 'Showing _START_ to _END_ of _TOTAL_ records',
                        infoEmpty: 'Showing 0 to 0 of 0 records',
                        infoFiltered: '(filtered from _MAX_ total records)',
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
