<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Patient Trash
            </h2>

            <p class="text-sm text-slate-500">
                Restore deleted patient records or permanently delete eligible records.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">

            <div class="mb-6">
                <a
                    href="{{ route('admin.patients.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-4 w-4"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M19 12H5m7 7-7-7 7-7"
                        />
                    </svg>

                    Back to Patients
                </a>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-200 px-6 py-5">
                    <h3 class="text-lg font-semibold text-slate-800">
                        Trash
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Deleted patients can be restored or permanently deleted
                        if they have no registration history or SATUSEHAT identity.
                    </p>
                </div>

                <div class="overflow-x-auto p-6">
                    <table
                        id="trash-patients-table"
                        class="w-full min-w-full text-sm"
                    >
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-6 py-4 text-left">MRN</th>
                                <th class="px-6 py-4 text-left">Name</th>
                                <th class="px-6 py-4 text-left">Gender</th>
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

    @push('styles')
        <link
            rel="stylesheet"
            href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css"
        >

        <style>
            #trash-patients-table {
                width: 100% !important;
            }

            #trash-patients-table_wrapper {
                width: 100%;
            }

            #trash-patients-table_wrapper .dataTables_length,
            #trash-patients-table_wrapper .dataTables_filter {
                margin-bottom: 1rem;
            }

            #trash-patients-table_wrapper .dataTables_info,
            #trash-patients-table_wrapper .dataTables_paginate {
                margin-top: 1rem;
            }

            #trash-patients-table_wrapper .dataTables_filter input,
            #trash-patients-table_wrapper .dataTables_length select {
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                background-color: #ffffff;
                color: #334155;
                padding: 0.5rem 0.75rem;
                font-size: 0.875rem;
            }

            #trash-patients-table_wrapper .dataTables_filter input:focus,
            #trash-patients-table_wrapper .dataTables_length select:focus {
                outline: 2px solid #93c5fd;
                outline-offset: 1px;
            }

            #trash-patients-table_wrapper .dataTables_info,
            #trash-patients-table_wrapper .dataTables_length,
            #trash-patients-table_wrapper .dataTables_filter {
                color: #475569;
                font-size: 0.875rem;
            }

            #trash-patients-table_wrapper .dataTables_filter {
                float: none;
                display: flex;
                justify-content: flex-end;
                margin-bottom: 1.25rem;
            }

            #trash-patients-table_wrapper .dataTables_filter label {
                width: 100%;
            }

            #trash-patients-table_wrapper .dataTables_filter input {
                width: 100%;
                max-width: 320px;
                margin-left: 0;
            }

            @media (max-width: 640px) {
                #trash-patients-table_wrapper .dataTables_filter {
                    justify-content: stretch;
                }

                #trash-patients-table_wrapper .dataTables_filter input {
                    max-width: none;
                }
            }
        </style>
    @endpush

    <x-confirm-modal
        name="confirm-restore-patient"
        title="Restore Patient"
        message="Are you sure you want to restore this patient?"
        method="PUT"
        submit-text="Restore Patient"
    />

    <x-confirm-modal
        name="confirm-force-delete-patient"
        title="Permanently Delete Patient"
        message="This patient will be permanently deleted. This action cannot be undone. Patients with registration history or SATUSEHAT identity cannot be permanently deleted."
        method="DELETE"
        submit-text="Delete Permanently"
    />

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                const table = $('#trash-patients-table').DataTable({
                    autoWidth: false,
                    responsive: false,

                    processing: true,
                    serverSide: true,

                    ajax: '{{ route("admin.patients.trash") }}',

                    pageLength: 10,
                    searchDelay: 400,

                    language: {
                        search: '',
                        searchPlaceholder: 'Search deleted patients...',
                        processing: 'Loading deleted patients...',
                        emptyTable: 'No deleted patients found.',
                        zeroRecords: 'No matching patients found.',
                        lengthMenu: 'Show _MENU_ entries',
                    },

                    columns: [
                        {
                            data: 'medical_record_number',
                            name: 'medical_record_number',
                        },
                        {
                            data: 'name',
                            name: 'name',
                        },
                        {
                            data: 'gender',
                            name: 'gender',
                        },
                        {
                            data: 'is_active',
                            name: 'is_active',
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

                $(window).on('resize', function () {
                    table.columns.adjust();
                });

                $(document).on('click', '.restore-patient-btn', function (event) {
                    event.preventDefault();

                    const action = $(this).data('url');

                    $('#confirm-restore-patient-form').attr('action', action);

                    window.dispatchEvent(
                        new CustomEvent('open-modal', {
                            detail: 'confirm-restore-patient',
                        })
                    );
                });

                $(document).on('click', '.force-delete-btn', function (event) {
                    event.preventDefault();

                    const action = $(this).data('url');

                    $('#confirm-force-delete-patient-form').attr('action', action);

                    window.dispatchEvent(
                        new CustomEvent('open-modal', {
                            detail: 'confirm-force-delete-patient',
                        })
                    );
                });
            });
        </script>
    @endpush
</x-app-layout>
