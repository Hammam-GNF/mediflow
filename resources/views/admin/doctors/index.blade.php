<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Doctor Management
            </h2>

            <p class="text-sm text-slate-500">
                Manage doctor information, assignments and operational status.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-[90rem] px-6 lg:px-8">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                {{-- Header --}}
                <div class="flex flex-col gap-5 border-b border-slate-200 px-6 py-6 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-800">
                            Doctors
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            View, create and manage doctor information.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            href="{{ route('admin.doctors.trash') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
                        >
                            Trash
                        </a>

                        @can('create', App\Models\Doctor::class)
                            <a
                                href="{{ route('admin.doctors.create') }}"
                                class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700"
                            >
                                Create Doctor
                            </a>
                        @endcan
                    </div>
                </div>

                {{-- Table --}}
                <div class="px-6 py-5">
                    <div class="overflow-x-auto">
                        <table
                            id="doctors-table"
                            class="w-full min-w-full text-sm"
                        >
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th class="px-6 py-4 text-left">No</th>
                                    <th class="px-6 py-4 text-left">Doctor Code</th>
                                    <th class="px-6 py-4 text-left">NIK</th>
                                    <th class="px-6 py-4 text-left">SATUSEHAT Status</th>
                                    <th class="px-6 py-4 text-left">Name</th>
                                    <th class="px-6 py-4 text-left">Polyclinic</th>
                                    <th class="px-6 py-4 text-left">User Account</th>
                                    <th class="px-6 py-4 text-left">Phone Number</th>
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
            #doctors-table {
                width: 100% !important;
            }

            #doctors-table_wrapper {
                width: 100%;
            }

            #doctors-table_wrapper .dataTables_length,
            #doctors-table_wrapper .dataTables_filter {
                margin-bottom: 1rem;
            }

            #doctors-table_wrapper .dataTables_info,
            #doctors-table_wrapper .dataTables_paginate {
                margin-top: 1rem;
            }

            #doctors-table_wrapper .dataTables_filter input,
            #doctors-table_wrapper .dataTables_length select {
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                background-color: #ffffff;
                color: #334155;
                padding: 0.5rem 0.75rem;
                font-size: 0.875rem;
            }

            #doctors-table_wrapper .dataTables_filter input:focus,
            #doctors-table_wrapper .dataTables_length select:focus {
                outline: 2px solid #93c5fd;
                outline-offset: 1px;
            }

            #doctors-table_wrapper .dataTables_info,
            #doctors-table_wrapper .dataTables_length,
            #doctors-table_wrapper .dataTables_filter {
                color: #475569;
                font-size: 0.875rem;
            }
        </style>
    @endpush

    <x-confirm-modal
        name="confirm-delete-doctor"
        title="Delete Doctor"
        message="Are you sure you want to delete this doctor? The doctor will be moved to trash."
        method="DELETE"
        submit-text="Delete Doctor"
    />

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                const table = $('#doctors-table').DataTable({
                    autoWidth: false,
                    responsive: false,

                    processing: true,
                    serverSide: true,

                    ajax: '{{ route("admin.doctors.index") }}',

                    pageLength: 10,

                    language: {
                        emptyTable: 'No doctors found.',
                        zeroRecords: 'No matching doctors found.',
                        search: 'Search:',
                        processing: 'Loading doctors...',
                    },

                    columns: [
                        {
                            data: 'DT_RowIndex',
                            name: 'DT_RowIndex',
                            searchable: false,
                            orderable: false,
                        },
                        {
                            data: 'doctor_code',
                            name: 'doctor_code',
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
                            data: 'doctor_name',
                            name: 'user.name',
                            defaultContent: '-',
                        },
                        {
                            data: 'polyclinic',
                            name: 'polyclinic.name',
                            defaultContent: '-',
                        },
                        {
                            data: 'user_account',
                            name: 'user.email',
                            defaultContent: '-',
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

                $(document).on('click', '.delete-doctor-btn', function (event) {
                    event.preventDefault();

                    const action = $(this).data('url');

                    $('#confirm-delete-doctor-form').attr('action', action);

                    window.dispatchEvent(
                        new CustomEvent('open-modal', {
                            detail: 'confirm-delete-doctor',
                        })
                    );
                });
            });
        </script>
    @endpush
</x-app-layout>
