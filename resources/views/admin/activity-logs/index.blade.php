<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-xl font-semibold text-slate-800">
                Activity Logs
            </h2>

            <p class="text-sm text-slate-500">
                Monitor and review important activities performed throughout MediFlow.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Summary --}}
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @php
                    $summaryCards = [
                        [
                            'label' => 'Total Activities',
                            'value' => $summary['total'],
                            'description' => 'Recorded system activities',
                            'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 7h6m-6 4h6',
                            'color' => 'blue',
                        ],
                        [
                            'label' => "Today's Activities",
                            'value' => $summary['today'],
                            'description' => 'Activities recorded today',
                            'icon' => 'M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z',
                            'color' => 'emerald',
                        ],
                        [
                            'label' => 'Active Users',
                            'value' => $summary['users'],
                            'description' => 'Users with recorded activities',
                            'icon' => 'M16 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2m16 0v-2a4 4 0 00-3-3.87M14 3.13a4 4 0 010 7.75M14 7a4 4 0 11-8 0 4 4 0 018 0z',
                            'color' => 'violet',
                        ],
                        [
                            'label' => 'Recorded Modules',
                            'value' => $summary['modules'],
                            'description' => 'Modules with recorded activities',
                            'icon' => 'M4 5a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm9 0a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2h-3a2 2 0 01-2-2V5zM4 16a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2H6a2 2 0 01-2-2v-3zm9 0a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2h-3a2 2 0 01-2-2v-3z',
                            'color' => 'amber',
                        ],
                    ];
                @endphp

                @foreach ($summaryCards as $card)
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-medium text-slate-500">
                                {{ $card['label'] }}
                            </p>

                            <div class="rounded-lg bg-{{ $card['color'] }}-50 p-2 text-{{ $card['color'] }}-600">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $card['icon'] }}" />
                                </svg>
                            </div>
                        </div>

                        <p class="mt-3 text-2xl font-semibold text-slate-800">
                            {{ number_format($card['value']) }}
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            {{ $card['description'] }}
                        </p>
                    </div>
                @endforeach
            </section>

            {{-- Filters --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-5">
                    <h3 class="text-base font-semibold text-slate-800">
                        Filter Activities
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Narrow down activity records using date, user, module, or activity type.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <label for="date-from" class="mb-1.5 block text-sm font-medium text-slate-700">
                            From Date
                        </label>

                        <input
                            type="date"
                            id="date-from"
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>

                    <div>
                        <label for="date-to" class="mb-1.5 block text-sm font-medium text-slate-700">
                            To Date
                        </label>

                        <input
                            type="date"
                            id="date-to"
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >

                        <p id="date-filter-error" class="mt-1 hidden text-xs text-red-600" role="alert">
                            To Date must be on or after From Date.
                        </p>
                    </div>

                    <div>
                        <label for="user-filter" class="mb-1.5 block text-sm font-medium text-slate-700">
                            User
                        </label>

                        <select
                            id="user-filter"
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="">All Users</option>

                            @foreach ($users as $user)
                                <option value="{{ $user->id }}">
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="module-filter" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Module
                        </label>

                        <select
                            id="module-filter"
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="">All Modules</option>

                            @foreach ($modules as $module)
                                <option value="{{ $module['value'] }}">
                                    {{ $module['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2 xl:col-span-4">
                        <label for="event-filter" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Activity Type
                        </label>

                        <select
                            id="event-filter"
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:max-w-md"
                        >
                            <option value="">All Activities</option>

                            @foreach ($events as $event)
                                <option value="{{ $event['value'] }}">
                                    {{ $event['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-5 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        id="reset-filters"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 focus:ring-offset-2"
                    >
                        Reset Filters
                    </button>

                    <button
                        type="button"
                        id="apply-filters"
                        class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                    >
                        <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18l-7 8v6l-4 2v-8L3 4z" />
                        </svg>
                        Apply Filters
                    </button>
                </div>
            </section>

            {{-- Activity History --}}
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-5">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-slate-800">
                                Activity History
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                Review recorded actions, users, and associated targets.
                            </p>
                        </div>

                        <span class="mt-2 inline-flex w-fit items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 sm:mt-0">
                            Audit Trail
                        </span>
                    </div>
                </div>

                <div class="p-5">
                    <div class="overflow-x-auto">
                        <table id="activity-table" class="w-full min-w-[1050px] text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th class="px-4 py-4 text-left font-semibold">User</th>
                                    <th class="px-4 py-4 text-left font-semibold">Activity</th>
                                    <th class="px-4 py-4 text-left font-semibold">Module</th>
                                    <th class="px-4 py-4 text-left font-semibold">Description</th>
                                    <th class="px-4 py-4 text-left font-semibold">Target</th>
                                    <th class="px-4 py-4 text-left font-semibold">Date</th>
                                </tr>
                            </thead>

                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>

    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">

        <style>
            #activity-table {
                width: 100% !important;
                border-collapse: collapse;
            }

            #activity-table thead th {
                border-bottom: 1px solid #e2e8f0;
                white-space: nowrap;
            }

            #activity-table tbody td {
                padding: 14px 16px;
                border-bottom: 1px solid #f1f5f9;
                color: #475569;
                vertical-align: middle;
            }

            #activity-table tbody tr:hover {
                background-color: #f8fafc;
            }

            #activity-table_wrapper {
                width: 100%;
                color: #64748b;
                font-size: 0.875rem;
            }

            #activity-table_wrapper .dataTables_length,
            #activity-table_wrapper .dataTables_filter {
                margin-bottom: 1rem;
            }

            #activity-table_wrapper .dataTables_filter {
                text-align: left;
            }

            #activity-table_wrapper .dataTables_filter label {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 0.5rem;
            }

            #activity-table_wrapper .dataTables_filter input {
                width: min(100%, 280px);
                margin-left: 0;
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                padding: 0.55rem 0.75rem;
                color: #334155;
                outline: none;
            }

            #activity-table_wrapper .dataTables_filter input:focus {
                border-color: #3b82f6;
                box-shadow: 0 0 0 2px rgb(59 130 246 / 15%);
            }

            #activity-table_wrapper .dataTables_length select {
                margin: 0 0.35rem;
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                padding: 0.4rem 1.5rem 0.4rem 0.5rem;
                color: #334155;
            }

            #activity-table_wrapper .dataTables_info,
            #activity-table_wrapper .dataTables_paginate {
                margin-top: 1rem;
            }

            #activity-table_wrapper .dataTables_paginate .paginate_button {
                border-radius: 0.5rem;
            }

            #activity-table_wrapper .dataTables_paginate .paginate_button.current {
                border: 1px solid #cbd5e1;
                background: #f8fafc;
                color: #334155 !important;
            }

            #activity-table_wrapper .dataTables_paginate .paginate_button:hover {
                border: 1px solid #cbd5e1;
                background: #f1f5f9;
                color: #334155 !important;
            }

            #activity-table_wrapper .dataTables_processing {
                border: 1px solid #e2e8f0;
                border-radius: 0.75rem;
                background: white;
                color: #475569;
                box-shadow: 0 1px 3px rgb(15 23 42 / 8%);
            }

            @media (max-width: 640px) {
                #activity-table_wrapper .dataTables_length,
                #activity-table_wrapper .dataTables_filter {
                    float: none;
                    width: 100%;
                }

                #activity-table_wrapper .dataTables_filter input {
                    width: 100%;
                    margin-top: 0.35rem;
                }

                #activity-table_wrapper .dataTables_info,
                #activity-table_wrapper .dataTables_paginate {
                    float: none;
                    text-align: left;
                }

                #activity-table_wrapper .dataTables_paginate {
                    margin-top: 0.75rem;
                }
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

        <script>
            $(function () {
                const $dateFrom = $('#date-from');
                const $dateTo = $('#date-to');
                const $dateError = $('#date-filter-error');

                const table = $('#activity-table').DataTable({
                    autoWidth: false,
                    responsive: false,
                    processing: true,
                    serverSide: true,
                    searchDelay: 400,
                    pageLength: 10,
                    order: [[5, 'desc']],

                    language: {
                        search: '',
                        searchPlaceholder: 'Search activity history...',
                        processing: 'Loading activity records...',
                        emptyTable: 'No activity records available.',
                        zeroRecords: 'No matching activity records found.',
                        lengthMenu: 'Show _MENU_ entries',
                        info: 'Showing _START_ to _END_ of _TOTAL_ activities',
                        infoEmpty: 'Showing 0 to 0 of 0 activities',
                        paginate: {
                            previous: 'Previous',
                            next: 'Next'
                        }
                    },

                    ajax: {
                        url: '{{ route("admin.activity-logs.index") }}',
                        data: function (data) {
                            data.date_from = $dateFrom.val();
                            data.date_to = $dateTo.val();
                            data.user = $('#user-filter').val();
                            data.module = $('#module-filter').val();
                            data.event = $('#event-filter').val();
                        }
                    },

                    columns: [
                        {
                            data: 'user',
                            name: 'user',
                            searchable: true,
                            orderable: false
                        },
                        {
                            data: 'event',
                            name: 'event',
                            searchable: true,
                            orderable: false
                        },
                        {
                            data: 'module',
                            name: 'module',
                            searchable: true,
                            orderable: false
                        },
                        {
                            data: 'description',
                            name: 'description',
                            searchable: true,
                            orderable: false,
                            defaultContent: '-'
                        },
                        {
                            data: 'target',
                            name: 'target',
                            searchable: true,
                            orderable: false
                        },
                        {
                            data: 'created_at',
                            name: 'created_at',
                            searchable: false,
                            orderable: true
                        }
                    ]
                });

                function validateDateRange() {
                    const from = $dateFrom.val();
                    const to = $dateTo.val();
                    const isInvalid = from && to && from > to;

                    $dateError.toggleClass('hidden', !isInvalid);
                    $dateFrom.toggleClass('border-red-500', isInvalid);
                    $dateTo.toggleClass('border-red-500', isInvalid);

                    return !isInvalid;
                }

                $('#apply-filters').on('click', function () {
                    if (!validateDateRange()) {
                        return;
                    }

                    table.ajax.reload();
                });

                $('#reset-filters').on('click', function () {
                    $dateFrom.val('');
                    $dateTo.val('');
                    $('#user-filter').val('');
                    $('#module-filter').val('');
                    $('#event-filter').val('');

                    $dateError.addClass('hidden');
                    $dateFrom.removeClass('border-red-500');
                    $dateTo.removeClass('border-red-500');

                    table.ajax.reload();
                });

                $dateFrom.add($dateTo).on('change', validateDateRange);

                $(window).on('resize', function () {
                    table.columns.adjust();
                });
            });
        </script>
    @endpush
</x-app-layout>
