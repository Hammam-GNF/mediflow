<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                User Management
            </h2>

            <p class="text-sm text-slate-500">
                Manage system users, roles and permissions.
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
                            Users
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            View, create and manage application users.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            href="{{ route('admin.users.export') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
                        >
                            Export Excel
                        </a>

                        <a
                            href="{{ route('admin.users.trash') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
                        >
                            Trash
                        </a>

                        @can('create', App\Models\User::class)
                            <a
                                href="{{ route('admin.users.create') }}"
                                class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700"
                            >
                                Create User
                            </a>
                        @endcan
                    </div>
                </div>

                {{-- Filter --}}
                <div class="border-b border-slate-200 px-6 py-5">
                    <div class="w-full max-w-xs">
                        <label
                            for="role-filter"
                            class="mb-2 block text-sm font-medium text-slate-700"
                        >
                            Filter by Role
                        </label>

                        <select
                            id="role-filter"
                            name="role"
                            class="w-full rounded-lg border-slate-300 bg-white text-sm text-slate-700 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="">All Roles</option>
                            <option value="admin">Admin</option>
                            <option value="doctor">Doctor</option>
                            <option value="cashier">Cashier</option>
                        </select>
                    </div>
                </div>

                {{-- Table --}}
                <div class="px-6 py-5">
                    <div class="overflow-x-auto">
                        <table
                            id="users-table"
                            class="w-full min-w-full text-sm"
                        >
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th class="px-6 py-4 text-left">
                                        No
                                    </th>

                                    <th class="px-6 py-4 text-left">
                                        Name
                                    </th>

                                    <th class="px-6 py-4 text-left">
                                        Email
                                    </th>

                                    <th class="px-6 py-4 text-left">
                                        Role
                                    </th>

                                    <th class="px-6 py-4 text-left">
                                        Action
                                    </th>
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
            href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css"
        >

        <style>
            #users-table {
                width: 100% !important;
            }

            #users-table_wrapper {
                width: 100%;
            }

            #users-table_wrapper .dataTables_length,
            #users-table_wrapper .dataTables_filter {
                margin-bottom: 1rem;
            }

            #users-table_wrapper .dataTables_info,
            #users-table_wrapper .dataTables_paginate {
                margin-top: 1rem;
            }

            #users-table_wrapper .dataTables_filter input,
            #users-table_wrapper .dataTables_length select {
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                background-color: #ffffff;
                color: #334155;
                padding: 0.5rem 0.75rem;
                font-size: 0.875rem;
            }

            #users-table_wrapper .dataTables_filter input:focus,
            #users-table_wrapper .dataTables_length select:focus {
                outline: 2px solid #93c5fd;
                outline-offset: 1px;
            }

            #users-table_wrapper .dataTables_info,
            #users-table_wrapper .dataTables_length,
            #users-table_wrapper .dataTables_filter {
                color: #475569;
                font-size: 0.875rem;
            }
        </style>
    @endpush

    <x-confirm-modal
        name="confirm-delete-user"
        title="Delete User"
        message="Are you sure you want to delete this user?"
        method="DELETE"
        submit-text="Delete"
    />

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                let table = $('#users-table').DataTable({
                    autoWidth: false,
                    responsive: false,

                    processing: true,
                    serverSide: true,

                    ajax: {
                        url: '{{ route("admin.users.index") }}',
                        data: function (d) {
                            d.role = $('#role-filter').val();
                        }
                    },

                    columns: [
                        {
                            data: 'DT_RowIndex',
                            name: 'DT_RowIndex',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'name',
                            name: 'name'
                        },
                        {
                            data: 'email',
                            name: 'email'
                        },
                        {
                            data: 'role',
                            name: 'role'
                        },
                        {
                            data: 'action',
                            name: 'action',
                            searchable: false,
                            orderable: false
                        }
                    ]
                });

                $('#role-filter').change(function () {
                    table.draw();
                });

                $(window).on('resize', function () {
                    table.columns.adjust();
                });
            });

            $(document).on('click', '.delete-user-btn', function () {
                let action = $(this).data('url');

                $('#confirm-delete-user-form').attr('action', action);

                window.dispatchEvent(
                    new CustomEvent('open-modal', {
                        detail: 'confirm-delete-user'
                    })
                );
            });
        </script>
    @endpush
</x-app-layout>
