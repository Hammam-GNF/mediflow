<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Medication Management
            </h2>

            <p class="text-sm text-slate-500">
                Manage medications, stock availability and status.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-[90rem] px-6 lg:px-8">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="flex flex-col gap-5 border-b border-slate-200 px-6 py-6 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-800">
                            Medications
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            View, create and manage medication master data.
                        </p>
                    </div>

                    <a
                        href="{{ route('admin.medications.create') }}"
                        class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700"
                    >
                        Create Medication
                    </a>
                </div>

                <div class="px-6 py-5">
                    <div class="overflow-x-auto">
                        <table
                            id="medications-table"
                            class="w-full min-w-full text-sm"
                        >
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th class="px-6 py-4 text-left">No</th>
                                    <th class="px-6 py-4 text-left">Code</th>
                                    <th class="px-6 py-4 text-left">Name</th>
                                    <th class="px-6 py-4 text-left">Unit</th>
                                    <th class="px-6 py-4 text-left">Price</th>
                                    <th class="px-6 py-4 text-left">Stock</th>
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
            #medications-table {
                width: 100% !important;
            }

            #medications-table_wrapper {
                width: 100%;
            }

            #medications-table_wrapper .dataTables_length,
            #medications-table_wrapper .dataTables_filter {
                margin-bottom: 1rem;
            }

            #medications-table_wrapper .dataTables_info,
            #medications-table_wrapper .dataTables_paginate {
                margin-top: 1rem;
            }

            #medications-table_wrapper .dataTables_filter input,
            #medications-table_wrapper .dataTables_length select {
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                background-color: #ffffff;
                color: #334155;
                padding: 0.5rem 0.75rem;
                font-size: 0.875rem;
            }

            #medications-table_wrapper .dataTables_filter input:focus,
            #medications-table_wrapper .dataTables_length select:focus {
                outline: 2px solid #93c5fd;
                outline-offset: 1px;
            }

            #medications-table_wrapper .dataTables_info,
            #medications-table_wrapper .dataTables_length,
            #medications-table_wrapper .dataTables_filter {
                color: #475569;
                font-size: 0.875rem;
            }
        </style>
    @endpush

    <x-confirm-modal
        name="confirm-toggle-medication"
        title="Update Medication Status"
        message="Are you sure you want to update this medication status?"
        method="DELETE"
        submit-text="Confirm"
    />

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                const table = $('#medications-table').DataTable({
                    autoWidth: false,
                    responsive: false,
                    processing: true,
                    serverSide: true,
                    searchDelay: 400,
                    pageLength: 10,

                    ajax: @json(route('admin.medications.index')),

                    language: {
                        search: '',
                        searchPlaceholder: 'Search medications...',
                        processing: 'Loading medications...',
                        emptyTable: 'No medications available.',
                        zeroRecords: 'No matching medications found.',
                    },

                    columns: [
                        {
                            data: 'DT_RowIndex',
                            name: 'DT_RowIndex',
                            searchable: false,
                            orderable: false,
                        },
                        { data: 'code', name: 'code' },
                        { data: 'name', name: 'name' },
                        { data: 'unit', name: 'unit' },
                        { data: 'price', name: 'price' },
                        {
                            data: 'stock',
                            name: 'stock',
                            searchable: false,
                            orderable: false,
                        },
                        {
                            data: 'status',
                            searchable: false,
                            orderable: false,
                        },
                        {
                            data: 'action',
                            searchable: false,
                            orderable: false,
                        },
                    ],
                });

                $(window).on('resize', function () {
                    table.columns.adjust();
                });

                $(document).on('click', '.toggle-medication-btn', function (event) {
                    event.preventDefault();

                    $('#confirm-toggle-medication-form')
                        .attr('action', $(this).data('url'));

                    window.dispatchEvent(
                        new CustomEvent('open-modal', {
                            detail: 'confirm-toggle-medication',
                        })
                    );
                });
            });
        </script>
    @endpush
</x-app-layout>
