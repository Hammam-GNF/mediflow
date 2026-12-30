<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">
                Doctor Examination Queue
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Review the patient queue and manage your examinations.
            </p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="font-semibold text-slate-800">
                        Patient Queue
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Patients waiting for or currently undergoing examination.
                    </p>
                </div>

                <div class="p-5">
                    <div class="overflow-x-auto">
                        <table
                            id="doctor-queues-table"
                            class="min-w-[650px] w-full text-sm"
                        >
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Queue Number</th>
                                    <th>Patient</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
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
            #doctor-queues-table {
                border-collapse: collapse !important;
                border-bottom: 1px solid #e2e8f0 !important;
            }

            #doctor-queues-table thead th {
                padding: 12px 16px;
                background: #f8fafc;
                color: #475569;
                font-size: 12px;
                font-weight: 600;
                text-align: left;
                border-bottom: 1px solid #e2e8f0;
            }

            #doctor-queues-table tbody td {
                padding: 14px 16px;
                color: #334155;
                border-bottom: 1px solid #f1f5f9;
                vertical-align: middle;
            }

            #doctor-queues-table tbody tr:hover {
                background: #f8fafc;
            }

            #doctor-queues-table_wrapper {
                width: 100%;
            }

            #doctor-queues-table_wrapper .dataTables_length,
            #doctor-queues-table_wrapper .dataTables_info,
            #doctor-queues-table_wrapper .dataTables_paginate {
                color: #64748b;
                font-size: 13px;
            }

            #doctor-queues-table_wrapper .dataTables_filter {
                float: none;
                display: flex;
                justify-content: flex-end;
                margin-bottom: 1.25rem;
            }

            #doctor-queues-table_wrapper .dataTables_filter label {
                width: 100%;
            }

            #doctor-queues-table_wrapper .dataTables_filter input,
            #doctor-queues-table_wrapper .dataTables_length select {
                border: 1px solid #cbd5e1;
                border-radius: 8px;
                color: #334155;
                background: white;
                padding: 0.5rem 0.75rem;
                font-size: 0.875rem;
            }

            #doctor-queues-table_wrapper .dataTables_filter input {
                width: 100%;
                max-width: 320px;
                margin-left: 0;
            }

            #doctor-queues-table_wrapper .dataTables_filter input:focus,
            #doctor-queues-table_wrapper .dataTables_length select:focus {
                outline: 2px solid #93c5fd;
                outline-offset: 1px;
            }

            #doctor-queues-table_wrapper .dataTables_paginate .paginate_button {
                border-radius: 6px !important;
            }

            #doctor-queues-table_wrapper .dataTables_paginate .paginate_button.current {
                border: 1px solid #bfdbfe !important;
                background: #eff6ff !important;
                color: #1d4ed8 !important;
            }

            @media (max-width: 640px) {
                #doctor-queues-table_wrapper .dataTables_filter {
                    justify-content: stretch;
                }

                #doctor-queues-table_wrapper .dataTables_filter input {
                    max-width: none;
                }
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                const table = $('#doctor-queues-table').DataTable({
                    processing: true,
                    serverSide: true,

                    searchDelay: 400,

                    ajax: '{{ route("doctor.examinations.index") }}',

                    columns: [
                        {
                            data: 'DT_RowIndex',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'queue_number',
                            name: 'queue_number'
                        },
                        {
                            data: 'patient_name',
                            name: 'patient_name'
                        },
                        {
                            data: 'status',
                            name: 'status',
                            render: function (data) {
                                if (data === 'called') {
                                    return `
                                        <span class="inline-flex rounded-full bg-blue-100 px-2.5 py-1 text-xs font-medium text-blue-700">
                                            Called
                                        </span>
                                    `;
                                }

                                if (data === 'in_progress') {
                                    return `
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-700">
                                            In Progress
                                        </span>
                                    `;
                                }

                                return data;
                            }
                        },
                        {
                            data: 'action',
                            searchable: false,
                            orderable: false
                        }
                    ],

                    pageLength: 10,

                    language: {
                        search: '',
                        searchPlaceholder: 'Search examination queue...',
                        processing: 'Loading examination queue...',
                        emptyTable: 'No examination queue available.',
                        zeroRecords: 'No matching examination queue found.',
                        lengthMenu: 'Show _MENU_ entries',
                    }
                });

                // Preserve automatic queue refresh.
                setInterval(function () {
                    table.ajax.reload(null, false);
                }, 10000);
            });
        </script>
    @endpush
</x-app-layout>
