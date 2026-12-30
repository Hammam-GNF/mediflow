<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Patient Management
            </h2>

            <p class="text-sm text-slate-500">
                Manage patient information, medical record numbers and SATUSEHAT status.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-[90rem] px-6 lg:px-8">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="flex flex-col gap-5 border-b border-slate-200 px-6 py-6 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-800">
                            Patients
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            View, create and manage patient records.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            href="{{ route('admin.patients.trash') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
                        >
                            Trash
                        </a>

                        @can('create', App\Models\Patient::class)
                            <a
                                href="{{ route('admin.patients.create') }}"
                                class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700"
                            >
                                Create Patient
                            </a>
                        @endcan
                    </div>
                </div>

                <div class="px-6 py-5">
                    <div class="overflow-x-auto">
                        <table
                            id="patients-table"
                            class="w-full min-w-[1100px] text-sm"
                        >
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th class="px-6 py-4 text-left">No</th>
                                    <th class="px-6 py-4 text-left">MRN</th>
                                    <th class="px-6 py-4 text-left">Name</th>
                                    <th class="px-6 py-4 text-left">NIK</th>
                                    <th class="px-6 py-4 text-left">SATUSEHAT Status</th>
                                    <th class="px-6 py-4 text-left">Gender</th>
                                    <th class="px-6 py-4 text-left">Phone</th>
                                    <th class="px-6 py-4 text-left">Status</th>
                                    <th class="px-6 py-4 text-left">Action</th>
                                </tr>
                            </thead>

                            <tbody></tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    @push('styles')
        <link
            rel="stylesheet"
            href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css"
        >

        <style>
            #patients-table {
                width: 100% !important;
                border-collapse: collapse !important;
            }

            #patients-table thead th {
                padding: 14px 18px !important;
                border-bottom: 1px solid #e2e8f0 !important;
                background: #f8fafc;
                color: #475569;
                font-size: 12px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: .05em;
            }

            #patients-table tbody td {
                padding: 16px 18px !important;
                border-bottom: 1px solid #f1f5f9;
                color: #334155;
                vertical-align: middle;
            }

            #patients-table tbody tr:hover {
                background: #f8fafc;
            }

            #patients-table_wrapper {
                width: 100%;
            }

            #patients-table_wrapper .dataTables_length,
            #patients-table_wrapper .dataTables_info,
            #patients-table_wrapper .dataTables_paginate {
                color: #475569;
                font-size: .875rem;
            }

            #patients-table_wrapper .dataTables_filter {
                float: none;
                display: flex;
                justify-content: flex-end;
                margin-bottom: 1.25rem;
            }

            #patients-table_wrapper .dataTables_filter label {
                width: 100%;
            }

            #patients-table_wrapper .dataTables_filter input,
            #patients-table_wrapper .dataTables_length select {
                border: 1px solid #cbd5e1;
                border-radius: .5rem;
                background: white;
                color: #334155;
                padding: .5rem .75rem;
                font-size: .875rem;
            }

            #patients-table_wrapper .dataTables_filter input {
                width: 100%;
                max-width: 320px;
                margin-left: 0;
            }

            #patients-table_wrapper .dataTables_filter input:focus,
            #patients-table_wrapper .dataTables_length select:focus {
                outline: 2px solid #93c5fd;
                outline-offset: 1px;
            }

            #patients-table_wrapper .dataTables_paginate .paginate_button {
                border-radius: .5rem !important;
                margin: 0 .125rem;
            }

            @media (max-width: 640px) {
                #patients-table_wrapper .dataTables_filter {
                    justify-content: stretch;
                }

                #patients-table_wrapper .dataTables_filter input {
                    max-width: none;
                }
            }
        </style>
    @endpush

    <x-confirm-modal
        name="confirm-delete-patient"
        title="Delete Patient"
        message="Are you sure you want to delete this patient? The patient will be moved to trash."
        method="DELETE"
        submit-text="Delete Patient"
    />

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                const table = $('#patients-table').DataTable({
                    autoWidth: false,
                    responsive: false,

                    processing: true,
                    serverSide: true,

                    ajax: '{{ route("admin.patients.index") }}',

                    pageLength: 10,
                    searchDelay: 400,

                    language: {
                        search: '',
                        searchPlaceholder: 'Search patients...',
                        processing: 'Loading patients...',
                        emptyTable: 'No patients available.',
                        zeroRecords: 'No matching patients found.',
                        lengthMenu: 'Show _MENU_ entries',
                    },

                    columns: [
                        {
                            data: 'DT_RowIndex',
                            name: 'DT_RowIndex',
                            searchable: false,
                            orderable: false,
                        },
                        {
                            data: 'medical_record_number',
                            name: 'medical_record_number',
                        },
                        {
                            data: 'name',
                            name: 'name',
                        },
                        {
                            data: 'nik',
                            name: 'nik',
                            defaultContent: '-',
                        },
                        {
                            data: 'satusehat_status',
                            name: 'satusehat_status',
                            searchable: false,
                            orderable: false,
                        },
                        {
                            data: 'gender',
                            name: 'gender',
                        },
                        {
                            data: 'phone',
                            name: 'phone',
                            defaultContent: '-',
                        },
                        {
                            data: 'is_active',
                            name: 'is_active',
                            searchable: false,
                            orderable: true,
                        },
                        {
                            data: 'action',
                            name: 'action',
                            searchable: false,
                            orderable: false,
                        },
                    ],
                });

                $(window).on('resize', function () {
                    table.columns.adjust();
                });

                $(document).on('click', '.delete-patient-btn', function (event) {
                    event.preventDefault();

                    const action = $(this).data('url');

                    $('#confirm-delete-patient-form').attr('action', action);

                    window.dispatchEvent(
                        new CustomEvent('open-modal', {
                            detail: 'confirm-delete-patient',
                        })
                    );
                });
            });
        </script>
    @endpush
</x-app-layout>
