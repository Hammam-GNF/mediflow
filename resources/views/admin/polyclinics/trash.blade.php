<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Deleted Polyclinics
            </h2>

            <p class="text-sm text-slate-500">
                Restore deleted polyclinics or permanently delete them.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">

            <div class="mb-6">
                <a
                    href="{{ route('admin.polyclinics.index') }}"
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

                    Back to Polyclinics
                </a>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-200 px-6 py-5">
                    <h3 class="text-lg font-semibold text-slate-800">
                        Trash
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Deleted polyclinics can be restored or permanently deleted if no related records exist.
                    </p>
                </div>

                <div class="overflow-x-auto p-6">
                    <table
                        id="trash-polyclinics-table"
                        class="w-full"
                    >
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Description</th>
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
        name="confirm-restore-polyclinic"
        title="Restore Polyclinic"
        message="Are you sure you want to restore this polyclinic?"
        method="PUT"
        submit-text="Restore Polyclinic"
    />

    <x-confirm-modal
        name="confirm-force-delete-polyclinic"
        title="Permanently Delete Polyclinic"
        message="This polyclinic will be permanently deleted. This action cannot be undone."
        method="DELETE"
        submit-text="Delete Permanently"
    />

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                $('#trash-polyclinics-table').DataTable({
                    processing: true,
                    serverSide: true,
                    responsive: false,

                    ajax: '{{ route("admin.polyclinics.trash") }}',

                    pageLength: 10,

                    language: {
                        emptyTable: 'No deleted polyclinics found.',
                        zeroRecords: 'No matching polyclinics found.',
                        search: 'Search:',
                        processing: 'Loading deleted polyclinics...',
                    },

                    columns: [
                        {
                            data: 'name',
                            name: 'name',
                        },
                        {
                            data: 'description',
                            name: 'description',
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
                            orderable: false,
                            searchable: false,
                        },
                    ],
                });

                $(document).on('click', '.restore-polyclinic-btn', function (event) {
                    event.preventDefault();

                    const action = $(this).data('url');

                    $('#confirm-restore-polyclinic-form').attr('action', action);

                    window.dispatchEvent(
                        new CustomEvent('open-modal', {
                            detail: 'confirm-restore-polyclinic',
                        })
                    );
                });

                $(document).on('click', '.force-delete-btn', function (event) {
                    event.preventDefault();

                    const action = $(this).data('url');

                    $('#confirm-force-delete-polyclinic-form').attr('action', action);

                    window.dispatchEvent(
                        new CustomEvent('open-modal', {
                            detail: 'confirm-force-delete-polyclinic',
                        })
                    );
                });
            });
        </script>
    @endpush
</x-app-layout>
