<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Deleted Doctors
            </h2>

            <p class="text-sm text-slate-500">
                Restore deleted doctors or permanently delete them.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">

            <div class="mb-6">
                <a
                    href="{{ route('admin.doctors.index') }}"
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

                    Back to Doctors
                </a>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-200 px-6 py-5">
                    <h3 class="text-lg font-semibold text-slate-800">
                        Trash
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Deleted doctors can be restored or permanently deleted
                        if they have no registration history.
                    </p>
                </div>

                <div class="overflow-x-auto p-6">
                    <table
                        id="trash-doctors-table"
                        class="w-full"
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

    @push('styles')
        <link
            rel="stylesheet"
            href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css"
        >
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

                    ajax: '{{ route("admin.doctors.trash") }}',

                    pageLength: 10,

                    language: {
                        emptyTable: 'No deleted doctors found.',
                        zeroRecords: 'No matching doctors found.',
                        search: 'Search:',
                        processing: 'Loading deleted doctors...',
                    },

                    columns: [
                        {
                            data: 'doctor_code',
                            name: 'doctor_code',
                        },
                        {
                            data: 'polyclinic',
                            name: 'polyclinic',
                            searchable: false,
                            orderable: false,
                            defaultContent: '-',
                        },
                        {
                            data: 'user_account',
                            name: 'user_account',
                            searchable: false,
                            orderable: false,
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
