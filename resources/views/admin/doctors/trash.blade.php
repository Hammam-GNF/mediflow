<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-xl font-semibold text-slate-800">
                Deleted Doctors
            </h2>
            <p class="text-sm text-slate-500">
                Restore deleted doctors or permanently delete them.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-6">
                <a
                    href="{{ route('admin.doctors.index') }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                    Back to Doctors
                </a>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-5">
                    <h3 class="text-base font-semibold text-slate-800">
                        Trash
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Deleted doctors can be restored or permanently deleted
                        if they have no registration history.
                    </p>
                </div>

                <div class="p-4 sm:p-6">
                    <div class="overflow-x-auto">
                        <table
                            id="trash-doctors-table"
                            class="w-full min-w-[900px] text-sm"
                        >
                            <thead>
                                <tr>
                                    <th>Doctor Code</th>
                                    <th>Polyclinic</th>
                                    <th>User Account</th>
                                    <th>Status</th>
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
            #trash-doctors-table_wrapper .dataTables_filter {
                float: none;
                display: flex;
                justify-content: flex-end;
                margin-bottom: 1rem;
            }

            #trash-doctors-table_wrapper .dataTables_filter label {
                width: 100%;
            }

            #trash-doctors-table_wrapper .dataTables_filter input {
                width: 100%;
                max-width: 320px;
                margin-left: 0;
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                padding: 0.55rem 0.75rem;
                outline: none;
            }

            #trash-doctors-table_wrapper .dataTables_filter input:focus {
                border-color: #64748b;
                box-shadow: 0 0 0 3px rgb(148 163 184 / 15%);
            }

            @media (max-width: 640px) {
                #trash-doctors-table_wrapper .dataTables_filter {
                    justify-content: stretch;
                }

                #trash-doctors-table_wrapper .dataTables_filter input {
                    max-width: none;
                }
            }
        </style>
    @endpush

    <x-confirm-modal
        name="confirm-restore-doctor"
        title="Restore Doctor"
        message="Are you sure you want to restore this doctor?"
        method="PUT"
        submit-text="Restore Doctor"
    />

    <x-confirm-modal
        name="confirm-force-delete-doctor"
        title="Permanently Delete Doctor"
        message="This doctor will be permanently deleted. This action cannot be undone. Doctors with registration history cannot be permanently deleted."
        method="DELETE"
        submit-text="Delete Permanently"
    />

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                $('#trash-doctors-table').DataTable({
                    processing: true,
                    serverSide: true,
                    responsive: false,
                    searchDelay: 400,

                    ajax: '{{ route("admin.doctors.trash") }}',

                    pageLength: 10,

                    language: {
                        search: '',
                        searchPlaceholder: 'Search deleted doctors...',
                        processing: 'Loading deleted doctors...',
                        emptyTable: 'No deleted doctors found.',
                        zeroRecords: 'No matching doctors found.',
                        lengthMenu: 'Show _MENU_ entries',
                    },

                    columns: [
                        {
                            data: 'doctor_code',
                            name: 'doctor_code',
                        },
                        {
                            data: 'polyclinic',
                            name: 'polyclinic',
                            defaultContent: '-',
                        },
                        {
                            data: 'user_account',
                            name: 'user_account',
                            defaultContent: '-',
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

                $(document).on('click', '.restore-doctor-btn', function (event) {
                    event.preventDefault();

                    const action = $(this).data('url');

                    $('#confirm-restore-doctor-form').attr('action', action);

                    window.dispatchEvent(
                        new CustomEvent('open-modal', {
                            detail: 'confirm-restore-doctor',
                        })
                    );
                });

                $(document).on('click', '.force-delete-btn', function (event) {
                    event.preventDefault();

                    const action = $(this).data('url');

                    $('#confirm-force-delete-doctor-form').attr('action', action);

                    window.dispatchEvent(
                        new CustomEvent('open-modal', {
                            detail: 'confirm-force-delete-doctor',
                        })
                    );
                });
            });
        </script>
    @endpush
</x-app-layout>
