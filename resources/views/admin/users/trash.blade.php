<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-xl font-semibold text-slate-800">
                Deleted Users
            </h2>
            <p class="text-sm text-slate-500">
                Restore deleted staff accounts or permanently delete them.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-6">
                <a
                    href="{{ route('admin.users.index') }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                    Back to Users
                </a>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-5">
                    <h3 class="text-base font-semibold text-slate-800">
                        Trash
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Deleted accounts can be restored before permanent deletion.
                    </p>
                </div>

                <div class="p-4 sm:p-6">
                    <div class="overflow-x-auto">
                        <table
                            id="trash-users-table"
                            class="w-full min-w-[850px] text-sm"
                        >
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Deleted At</th>
                                    <th>Action</th>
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
            #trash-users-table_wrapper .dataTables_filter {
                float: none;
                display: flex;
                justify-content: flex-end;
                margin-bottom: 1rem;
            }

            #trash-users-table_wrapper .dataTables_filter label {
                width: 100%;
            }

            #trash-users-table_wrapper .dataTables_filter input {
                width: 100%;
                max-width: 320px;
                margin-left: 0;
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                padding: 0.55rem 0.75rem;
                outline: none;
            }

            #trash-users-table_wrapper .dataTables_filter input:focus {
                border-color: #64748b;
                box-shadow: 0 0 0 3px rgb(148 163 184 / 15%);
            }

            @media (max-width: 640px) {
                #trash-users-table_wrapper .dataTables_filter {
                    justify-content: stretch;
                }

                #trash-users-table_wrapper .dataTables_filter input {
                    max-width: none;
                }
            }
        </style>
    @endpush

    <x-confirm-modal
        name="confirm-restore-user"
        title="Restore User"
        message="Are you sure you want to restore this user?"
        method="PUT"
        submit-text="Restore User"
    />

    <x-confirm-modal
        name="confirm-force-delete"
        title="Permanently Delete User"
        message="This user will be permanently deleted. This action cannot be undone."
        method="DELETE"
        submit-text="Delete Permanently"
    />

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                $('#trash-users-table').DataTable({
                    processing: true,
                    serverSide: true,
                    responsive: false,
                    searchDelay: 400,

                    ajax: "{{ route('admin.users.trash') }}",

                    pageLength: 10,

                    language: {
                        search: '',
                        searchPlaceholder: 'Search deleted users...',
                        processing: 'Loading deleted users...',
                        emptyTable: 'No deleted users found.',
                        zeroRecords: 'No matching users found.',
                        lengthMenu: 'Show _MENU_ entries',
                    },

                    columns: [
                        { data: 'name', name: 'name' },
                        { data: 'email', name: 'email' },
                        { data: 'role', name: 'role' },
                        { data: 'deleted_at', name: 'deleted_at' },
                        {
                            data: 'action',
                            name: 'action',
                            orderable: false,
                            searchable: false,
                        },
                    ],
                });

                $(document).on('click', '.restore-user-btn', function (event) {
                    event.preventDefault();

                    const action = $(this).data('url');

                    $('#confirm-restore-user-form').attr('action', action);

                    window.dispatchEvent(
                        new CustomEvent('open-modal', {
                            detail: 'confirm-restore-user',
                        })
                    );
                });

                $(document).on('click', '.force-delete-btn', function (event) {
                    event.preventDefault();

                    const action = $(this).data('url');

                    $('#confirm-force-delete-form').attr('action', action);

                    window.dispatchEvent(
                        new CustomEvent('open-modal', {
                            detail: 'confirm-force-delete',
                        })
                    );
                });
            });
        </script>
    @endpush
</x-app-layout>
