@php
    $user = auth()->user();

    $isAdmin = $user->hasRole('admin');
    $isCashier = $user->hasRole('cashier');
    $isDoctor = $user->hasRole('doctor');

    $dashboardRoute = $isDoctor
        ? 'doctor.dashboard'
        : 'admin.dashboard';

    $menuGroups = [];

    /*
    |--------------------------------------------------------------------------
    | Master Data
    |--------------------------------------------------------------------------
    */
    if ($isAdmin) {
        $menuGroups[] = [
            'id' => 'master-data',
            'label' => 'Master Data',
            'icon' => '🗂️',
            'items' => [
                [
                    'label' => 'Users',
                    'route' => 'admin.users.index',
                    'active' => 'admin.users.*',
                ],
                [
                    'label' => 'Polyclinics',
                    'route' => 'admin.polyclinics.index',
                    'active' => 'admin.polyclinics.*',
                ],
                [
                    'label' => 'Doctors',
                    'route' => 'admin.doctors.index',
                    'active' => 'admin.doctors.*',
                ],
                [
                    'label' => 'Patients',
                    'route' => 'admin.patients.index',
                    'active' => 'admin.patients.*',
                ],
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Clinic Operations
    |--------------------------------------------------------------------------
    */
    if ($isAdmin || $isCashier) {
        $menuGroups[] = [
            'id' => 'clinic-operations',
            'label' => 'Clinic Operations',
            'icon' => '🏥',
            'items' => [
                [
                    'label' => 'Registrations',
                    'route' => 'admin.registrations.index',
                    'active' => 'admin.registrations.*',
                ],
                [
                    'label' => 'Queues',
                    'route' => 'admin.queues.index',
                    'active' => 'admin.queues.*',
                ],
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Pharmacy
    |--------------------------------------------------------------------------
    */
    if ($isAdmin) {
        $menuGroups[] = [
            'id' => 'pharmacy',
            'label' => 'Pharmacy',
            'icon' => '💊',
            'items' => [
                [
                    'label' => 'Medications',
                    'route' => 'admin.medications.index',
                    'active' => 'admin.medications.*',
                ],
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Cashier
    |--------------------------------------------------------------------------
    */
    if ($isAdmin || $isCashier) {
        $menuGroups[] = [
            'id' => 'cashier',
            'label' => 'Cashier',
            'icon' => '💰',
            'items' => [
                [
                    'label' => 'Cashier Shifts',
                    'route' => 'admin.cashier-shifts.index',
                    'active' => 'admin.cashier-shifts.*',
                ],
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Billing
    |--------------------------------------------------------------------------
    */
    if ($isAdmin || $isCashier) {
        $menuGroups[] = [
            'id' => 'billing',
            'label' => 'Billing',
            'icon' => '🧾',
            'items' => [
                [
                    'label' => 'Invoices',
                    'route' => 'admin.invoices.index',
                    'active' => 'admin.invoices.*',
                ],
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Reports
    |--------------------------------------------------------------------------
    */
    if ($isAdmin || $isCashier) {
        if ($isAdmin) {
            $reportItems = [
                [
                    'label' => 'Financial Report',
                    'route' => 'admin.reports.financial',
                    'active' => 'admin.reports.financial*',
                ],
                [
                    'label' => 'Cashier Shift Report',
                    'route' => 'admin.reports.cashier-shifts',
                    'active' => 'admin.reports.cashier-shifts*',
                ],
                [
                    'label' => 'Registration Report',
                    'route' => 'admin.reports.registrations',
                    'active' => 'admin.reports.registrations*',
                ],
                [
                    'label' => 'Patient Report',
                    'route' => 'admin.reports.patients',
                    'active' => 'admin.reports.patients*',
                ],
                [
                    'label' => 'Medical Record Report',
                    'route' => 'admin.reports.medical-records',
                    'active' => 'admin.reports.medical-records*',
                ],
            ];
        } else {
            $reportItems = [
                [
                    'label' => 'Cashier Shift Report',
                    'route' => 'admin.reports.cashier-shifts',
                    'active' => 'admin.reports.cashier-shifts*',
                ],
            ];
        }

        $menuGroups[] = [
            'id' => 'reports',
            'label' => 'Reports',
            'icon' => '📊',
            'items' => $reportItems,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | System
    |--------------------------------------------------------------------------
    */
    if ($isAdmin) {
        $menuGroups[] = [
            'id' => 'system',
            'label' => 'System',
            'icon' => '⚙️',
            'items' => [
                [
                    'label' => 'Activity Logs',
                    'route' => 'admin.activity-logs.index',
                    'active' => 'admin.activity-logs.*',
                ],
                [
                    'label' => 'Media Library',
                    'route' => 'admin.media.index',
                    'active' => 'admin.media.*',
                ],
                [
                    'label' => 'Settings',
                    'route' => 'admin.settings.index',
                    'active' => 'admin.settings.*',
                ],
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Doctor Medical Services
    |--------------------------------------------------------------------------
    */
    if ($isDoctor) {
        $menuGroups[] = [
            'id' => 'medical-services',
            'label' => 'Medical Services',
            'icon' => '🩺',
            'items' => [
                [
                    'label' => 'Examination Queue',
                    'route' => 'doctor.examinations.index',
                    'active' => 'doctor.examinations.*',
                ],
                [
                    'label' => 'Medical Records',
                    'route' => 'doctor.medical-records.index',
                    'active' => 'doctor.medical-records.*',
                ],
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Active Sidebar Group
    |--------------------------------------------------------------------------
    */
    $activeGroup = null;

    foreach ($menuGroups as $group) {
        foreach ($group['items'] as $item) {
            if (request()->routeIs($item['active'])) {
                $activeGroup = $group['id'];
                break 2;
            }
        }
    }
@endphp

{{-- Mobile backdrop --}}
<div
    x-cloak
    x-show="sidebarOpen"
    @click="sidebarOpen = false"
    class="fixed inset-0 z-40 bg-black/50 lg:hidden"
></div>

<aside
    x-cloak
    x-data="{ openGroup: @js($activeGroup) }"
    @keydown.escape.window="sidebarOpen = false"
    :class="sidebarOpen
        ? 'translate-x-0'
        : '-translate-x-full'"
    class="
        fixed inset-y-0 left-0 z-50
        flex w-64 flex-col
        bg-gray-900 text-gray-100
        transition-transform duration-200
        lg:translate-x-0
    "
>
    {{-- Brand --}}
    <div
        class="
            flex shrink-0 items-center justify-between
            border-b border-gray-800
            px-5 py-4
        "
    >
        <a
            href="{{ route($dashboardRoute) }}"
            @click="sidebarOpen = false"
            class="text-xl font-bold tracking-wide text-white"
        >
            MediFlow
        </a>

        <button
            type="button"
            @click="sidebarOpen = false"
            class="
                rounded-lg p-2 text-gray-400
                hover:bg-gray-800 hover:text-white
                lg:hidden
            "
            aria-label="Close sidebar"
        >
            <svg
                xmlns="http://www.w3.org/2000/svg"
                class="h-5 w-5"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M6 18 18 6M6 6l12 12"
                />
            </svg>
        </button>
    </div>

    {{-- Navigation --}}
    <nav
        class="
            flex-1 overflow-y-auto overscroll-contain
            px-3 py-3
        "
        aria-label="Main navigation"
    >
        {{-- Dashboard --}}
        <a
            href="{{ route($dashboardRoute) }}"
            @click="sidebarOpen = false"
            @class([
                'flex items-center gap-3 rounded-lg px-3 py-2.5',
                'text-sm font-medium transition-colors',
                'bg-blue-600 text-white' =>
                    request()->routeIs($dashboardRoute),
                'text-gray-300 hover:bg-gray-800 hover:text-white' =>
                    !request()->routeIs($dashboardRoute),
            ])
            @if(request()->routeIs($dashboardRoute))
                aria-current="page"
            @endif
        >
            <span class="w-5 text-center" aria-hidden="true">
                🏠
            </span>

            <span>Dashboard</span>
        </a>

        <div class="my-3 border-t border-gray-800"></div>

        {{-- Accordion groups --}}
        <div class="space-y-1">
            @foreach($menuGroups as $group)
                @php
                    $groupIsActive = $activeGroup === $group['id'];
                @endphp

                <div>
                    <button
                        type="button"
                        @click="
                            openGroup = openGroup === @js($group['id'])
                                ? null
                                : @js($group['id'])
                        "
                        :aria-expanded="
                            openGroup === @js($group['id'])
                        "
                        aria-controls="sidebar-{{ $group['id'] }}"
                        @class([
                            'flex w-full items-center gap-3',
                            'rounded-lg px-3 py-2.5 text-left',
                            'text-sm font-medium transition-colors',
                            'text-white' => $groupIsActive,
                            'text-gray-300 hover:bg-gray-800 hover:text-white' =>
                                !$groupIsActive,
                        ])
                    >
                        <span
                            class="w-5 shrink-0 text-center"
                            aria-hidden="true"
                        >
                            {{ $group['icon'] }}
                        </span>

                        <span class="flex-1">
                            {{ $group['label'] }}
                        </span>

                        <svg
                            class="h-4 w-4 shrink-0 text-gray-400 transition-transform"
                            :class="{
                                'rotate-180': openGroup === @js($group['id'])
                            }"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="m6 9 6 6 6-6"
                            />
                        </svg>
                    </button>

                    <div
                        id="sidebar-{{ $group['id'] }}"
                        x-cloak
                        x-show="openGroup === @js($group['id'])"
                        class="
                            ml-5 mt-1 space-y-0.5
                            border-l border-gray-700 pl-3
                        "
                    >
                        @foreach($group['items'] as $item)
                            <a
                                href="{{ route($item['route']) }}"
                                @click="sidebarOpen = false"
                                @class([
                                    'block rounded-lg px-3 py-2',
                                    'text-sm transition-colors',
                                    'bg-blue-600 font-medium text-white' =>
                                        request()->routeIs($item['active']),
                                    'text-gray-300 hover:bg-gray-800 hover:text-white' =>
                                        !request()->routeIs($item['active']),
                                ])
                                @if(request()->routeIs($item['active']))
                                    aria-current="page"
                                @endif
                            >
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </nav>
</aside>
