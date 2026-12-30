<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Queue Management
            </h2>
            <p class="text-sm text-slate-500">
                Manage clinic queue workflow and patient calling.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-[90rem] space-y-6 px-6 lg:px-8">

            {{-- Summary --}}
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">
                        Total Queue
                    </p>
                    <h3 class="mt-2 text-3xl font-bold text-slate-800">
                        {{ $queueCount }}
                    </h3>
                </div>

                <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5">
                    <p class="text-sm font-medium text-blue-600">
                        Called
                    </p>
                    <h3 class="mt-2 text-3xl font-bold text-blue-700">
                        {{ $calledCount }}
                    </h3>
                </div>

                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
                    <p class="text-sm font-medium text-amber-600">
                        Waiting
                    </p>
                    <h3 class="mt-2 text-3xl font-bold text-amber-700">
                        {{ $waitingCount }}
                    </h3>
                </div>

                <div class="rounded-2xl border border-red-200 bg-red-50 p-5">
                    <p class="text-sm font-medium text-red-600">
                        Cancelled
                    </p>
                    <h3 class="mt-2 text-3xl font-bold text-red-700">
                        {{ $cancelledCount }}
                    </h3>
                </div>
            </div>

            {{-- Queue Table --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-200 px-6 py-6">
                    <h3 class="text-lg font-semibold text-slate-800">
                        Queue List
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Monitor patient queue in real time.
                    </p>
                </div>

                <div class="px-6 py-5">
                    <div class="overflow-x-auto">
                        <table
                            id="queues-table"
                            class="w-full min-w-[1000px] text-sm"
                        >
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th class="px-6 py-4 text-left">No</th>
                                    <th class="px-6 py-4 text-left">Queue Number</th>
                                    <th class="px-6 py-4 text-left">Patient</th>
                                    <th class="px-6 py-4 text-left">Doctor</th>
                                    <th class="px-6 py-4 text-left">Polyclinic</th>
                                    <th class="px-6 py-4 text-left">Queue Date</th>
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

    <x-confirm-modal
        name="confirm-workflow-queue"
        title="Queue Action"
        message="Are you sure?"
        method="PATCH"
        submit-text="Confirm"
    />

    @push('styles')
        <link
            rel="stylesheet"
            href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css"
        >

        <style>
            #queues-table {
                width: 100% !important;
            }

            #queues-table_wrapper {
                width: 100%;
            }

            #queues-table_wrapper .dataTables_length,
            #queues-table_wrapper .dataTables_filter {
                margin-bottom: 1rem;
            }

            #queues-table_wrapper .dataTables_info,
            #queues-table_wrapper .dataTables_paginate {
                margin-top: 1rem;
            }

            #queues-table_wrapper .dataTables_filter input,
            #queues-table_wrapper .dataTables_length select {
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                background-color: #ffffff;
                color: #334155;
                padding: 0.5rem 0.75rem;
                font-size: 0.875rem;
            }

            #queues-table_wrapper .dataTables_filter input:focus,
            #queues-table_wrapper .dataTables_length select:focus {
                outline: 2px solid #93c5fd;
                outline-offset: 1px;
            }

            #queues-table_wrapper .dataTables_info,
            #queues-table_wrapper .dataTables_length,
            #queues-table_wrapper .dataTables_filter {
                color: #475569;
                font-size: 0.875rem;
            }

            #queues-table_wrapper .dataTables_filter {
                float: none;
                display: flex;
                justify-content: flex-end;
                margin-bottom: 1.25rem;
            }

            #queues-table_wrapper .dataTables_filter label {
                width: 100%;
            }

            #queues-table_wrapper .dataTables_filter input {
                width: 100%;
                max-width: 320px;
                margin-left: 0;
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                padding: 0.5rem 0.75rem;
                font-size: 0.875rem;
            }

            @media (max-width: 640px) {
                #queues-table_wrapper .dataTables_filter {
                    justify-content: stretch;
                }

                #queues-table_wrapper .dataTables_filter input {
                    max-width: none;
                }
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                let table = $('#queues-table').DataTable({
                    autoWidth: false,
                    responsive: false,

                    processing: true,
                    serverSide: true,

                    searchDelay: 400,

                    language: {
                        search: '',
                        searchPlaceholder: 'Search queues...',
                        processing: 'Loading queues...',
                        emptyTable: 'No queues available.',
                        zeroRecords: 'No matching queues found.',
                        lengthMenu: 'Show _MENU_ entries',
                    },

                    ajax: '{{ route("admin.queues.index") }}',

                    columns: [
                        {
                            data: 'DT_RowIndex',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'queue_number'
                        },
                        {
                            data: 'patient_name'
                        },
                        {
                            data: 'doctor_name'
                        },
                        {
                            data: 'polyclinic_name'
                        },
                        {
                            data: 'queue_date'
                        },
                        {
                            data: 'status'
                        },
                        {
                            data: 'action',
                            searchable: false,
                            orderable: false
                        }
                    ]
                });

                setInterval(function () {
                    table.ajax.reload(null, false);
                }, 10000);

                $(window).on('resize', function () {
                    table.columns.adjust();
                });
            });

            $(document).on(
                'click',
                '.call-queue-btn,.cancel-queue-btn',
                function () {
                    $('#confirm-workflow-queue-form')
                        .attr('action', $(this).data('url'));

                    window.dispatchEvent(
                        new CustomEvent('open-modal', {
                            detail: 'confirm-workflow-queue'
                        })
                    );
                }
            );
        </script>
    @endpush
</x-app-layout>
