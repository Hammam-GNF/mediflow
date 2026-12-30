<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">
                Medical Record History
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Review medical records from your previous examinations.
            </p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="font-semibold text-slate-800">
                        Medical Records
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Search and view your patients' examination records.
                    </p>
                </div>

                <div class="p-5">
                    <div class="overflow-x-auto">
                        <table
                            id="medical-record-table"
                            class="min-w-[900px] w-full text-sm"
                        >
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>MRN</th>
                                    <th>Patient</th>
                                    <th>Diagnosis</th>
                                    <th>Examined At</th>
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
            #medical-record-table {
                border-collapse: collapse !important;
                border-bottom: 1px solid #e2e8f0 !important;
            }

            #medical-record-table thead th {
                padding: 12px 16px;
                background: #f8fafc;
                color: #475569;
                font-size: 12px;
                font-weight: 600;
                text-align: left;
                border-bottom: 1px solid #e2e8f0;
            }

            #medical-record-table tbody td {
                padding: 14px 16px;
                color: #334155;
                border-bottom: 1px solid #f1f5f9;
                vertical-align: middle;
            }

            #medical-record-table tbody tr:hover {
                background: #f8fafc;
            }

            .dataTables_wrapper .dataTables_length,
            .dataTables_wrapper .dataTables_filter,
            .dataTables_wrapper .dataTables_info,
            .dataTables_wrapper .dataTables_paginate {
                color: #64748b;
                font-size: 13px;
            }

            .dataTables_wrapper .dataTables_filter input,
            .dataTables_wrapper .dataTables_length select {
                margin-left: 6px;
                padding: 6px 10px;
                border: 1px solid #cbd5e1;
                border-radius: 8px;
                color: #334155;
                background: white;
            }

            .dataTables_wrapper .dataTables_paginate .paginate_button {
                border-radius: 6px !important;
            }

            .dataTables_wrapper .dataTables_paginate .paginate_button.current {
                border: 1px solid #bfdbfe !important;
                background: #eff6ff !important;
                color: #1d4ed8 !important;
            }

            #medical-record-table_wrapper {
                width: 100%;
            }

            #medical-record-table_wrapper .dataTables_filter {
                float: none;
                display: flex;
                justify-content: flex-end;
                margin-bottom: 1.25rem;
            }

            #medical-record-table_wrapper .dataTables_filter label {
                width: 100%;
            }

            #medical-record-table_wrapper .dataTables_filter input {
                width: 100%;
                max-width: 320px;
                margin-left: 0;
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                padding: 0.5rem 0.75rem;
                font-size: 0.875rem;
            }

            #medical-record-table_wrapper .dataTables_filter input:focus {
                outline: 2px solid #93c5fd;
                outline-offset: 1px;
            }

            @media (max-width: 640px) {
                #medical-record-table_wrapper .dataTables_filter {
                    justify-content: stretch;
                }

                #medical-record-table_wrapper .dataTables_filter input {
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
                $('#medical-record-table').DataTable({
                    processing: true,
                    serverSide: true,

                    searchDelay: 400,

                    language: {
                        search: '',
                        searchPlaceholder: 'Search medical records...',
                        processing: 'Loading medical records...',
                        emptyTable: 'No medical records available.',
                        zeroRecords: 'No matching medical records found.',
                        lengthMenu: 'Show _MENU_ entries',
                    },

                    ajax: '{{ route("doctor.medical-records.index") }}',

                    columns: [
                        {
                            data: 'DT_RowIndex',
                            name: 'DT_RowIndex',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'mrn',
                            name: 'mrn'
                        },
                        {
                            data: 'patient_name',
                            name: 'patient_name'
                        },
                        {
                            data: 'diagnosis',
                            name: 'diagnosis'
                        },
                        {
                            data: 'examined_at',
                            name: 'examined_at'
                        },
                        {
                            data: 'action',
                            name: 'action',
                            orderable: false,
                            searchable: false
                        }
                    ]
                });
            });
        </script>
    @endpush
</x-app-layout>
