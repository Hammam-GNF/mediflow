<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Registration Trash
            </h2>

            <p class="text-sm text-slate-500">
                Restore deleted registrations or permanently delete records.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-[90rem] px-6 lg:px-8">
            <div class="mb-6">
                <a
                    href="{{ route('admin.registrations.index') }}"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                    Back to Registrations
                </a>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-5">
                    <h3 class="text-lg font-semibold text-slate-800">
                        Deleted Registrations
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Review deleted registration records and manage their restoration or permanent deletion.
                    </p>
                </div>

                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table
                            id="trash-registrations-table"
                            class="w-full min-w-[1100px] text-sm"
                        >
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th class="px-6 py-4 text-left">No</th>
                                    <th class="px-6 py-4 text-left">Registration No</th>
                                    <th class="px-6 py-4 text-left">Patient</th>
                                    <th class="px-6 py-4 text-left">Doctor</th>
                                    <th class="px-6 py-4 text-left">Polyclinic</th>
                                    <th class="px-6 py-4 text-left">Status</th>
                                    <th class="px-6 py-4 text-left">Deleted At</th>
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
            #trash-registrations-table {
                width: 100% !important;
                border-collapse: collapse !important;
            }

            #trash-registrations-table thead th {
                padding: 14px 18px !important;
                border-bottom: 1px solid #e2e8f0 !important;
                background: #f8fafc;
                color: #475569;
                font-size: 12px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: .05em;
            }

            #trash-registrations-table tbody td {
                padding: 16px 18px !important;
                border-bottom: 1px solid #f1f5f9;
                color: #334155;
                vertical-align: middle;
            }

            #trash-registrations-table tbody tr:hover {
                background: #f8fafc;
            }

            #trash-registrations-table_wrapper {
                width: 100%;
            }

            #trash-registrations-table_wrapper .dataTables_filter {
                float: none;
                display: flex;
                justify-content: flex-end;
                margin-bottom: 1.25rem;
            }

            #trash-registrations-table_wrapper .dataTables_filter label {
                width: 100%;
            }

            #trash-registrations-table_wrapper .dataTables_filter input,
            #trash-registrations-table_wrapper .dataTables_length select {
                border: 1px solid #cbd5e1;
                border-radius: .5rem;
                background: #ffffff;
                color: #334155;
                padding: .5rem .75rem;
                font-size: .875rem;
            }

            #trash-registrations-table_wrapper .dataTables_filter input {
                width: 100%;
                max-width: 320px;
                margin-left: 0;
            }

            #trash-registrations-table_wrapper .dataTables_filter input:focus,
            #trash-registrations-table_wrapper .dataTables_length select:focus {
                outline: 2px solid #93c5fd;
                outline-offset: 1px;
            }

            #trash-registrations-table_wrapper .dataTables_info,
            #trash-registrations-table_wrapper .dataTables_length,
            #trash-registrations-table_wrapper .dataTables_filter {
                color: #475569;
                font-size: .875rem;
            }

            #trash-registrations-table_wrapper .dataTables_info,
            #trash-registrations-table_wrapper .dataTables_paginate {
                margin-top: 1rem;
            }

            #trash-registrations-table_wrapper .dataTables_paginate .paginate_button {
                border-radius: .5rem !important;
                margin: 0 .125rem;
            }

            @media (max-width: 640px) {
                #trash-registrations-table_wrapper .dataTables_filter {
                    justify-content: stretch;
                }

                #trash-registrations-table_wrapper .dataTables_filter input {
                    max-width: none;
                }
            }
        </style>
    @endpush

    <x-confirm-modal
        name="confirm-restore-registration"
        title="Restore Registration"
        message="Are you sure you want to restore this registration?"
        method="PUT"
        submit-text="Restore"
    />

    <x-confirm-modal
        name="confirm-force-delete-registration"
        title="Force Delete Registration"
        message="This action cannot be undone."
        method="DELETE"
        submit-text="Delete"
    />

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                $('#trash-registrations-table').DataTable({
                    autoWidth: false,
                    responsive: false,

                    processing: true,
                    serverSide: true,

                    ajax: '{{ route("admin.registrations.trash") }}',

                    pageLength: 10,
                    searchDelay: 400,

                    language: {
                        search: '',
                        searchPlaceholder: 'Search deleted registrations...',
                        processing: 'Loading deleted registrations...',
                        emptyTable: 'No deleted registrations found.',
                        zeroRecords: 'No matching registrations found.',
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
                            data: 'registration_number',
                            name: 'registration_number',
                        },
                        {
                            data: 'patient_name',
                            name: 'patient_name',
                        },
                        {
                            data: 'doctor_name',
                            name: 'doctor_name',
                        },
                        {
                            data: 'polyclinic_name',
                            name: 'polyclinic_name',
                        },
                        {
                            data: 'status',
                            name: 'status',
                        },
                        {
                            data: 'deleted_at',
                            name: 'deleted_at',
                        },
                        {
                            data: 'action',
                            name: 'action',
                            searchable: false,
                            orderable: false,
                        },
                    ],
                });
            });

            $(document).on('click', '.restore-registration-btn', function (event) {
                event.preventDefault();

                const action = $(this).data('url');

                $('#confirm-restore-registration-form').attr('action', action);

                window.dispatchEvent(
                    new CustomEvent('open-modal', {
                        detail: 'confirm-restore-registration',
                    })
                );
            });

            $(document).on('click', '.force-delete-btn', function (event) {
                event.preventDefault();

                const action = $(this).data('url');

                $('#confirm-force-delete-registration-form').attr('action', action);

                window.dispatchEvent(
                    new CustomEvent('open-modal', {
                        detail: 'confirm-force-delete-registration',
                    })
                );
            });
        </script>
    @endpush
</x-app-layout>
