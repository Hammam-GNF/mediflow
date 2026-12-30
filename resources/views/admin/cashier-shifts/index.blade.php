<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">
                Cashier Shifts
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Monitor cashier activity, revenue, and shift closing.
            </p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Page heading --}}
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">
                        Shift History
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Review cashier activity and closing balances.
                    </p>
                </div>

                <a
                    href="{{ route('admin.dashboard') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
                >
                    Back to Dashboard
                </a>
            </div>

            {{-- Summary cards --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Total Shifts</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">
                        {{ number_format($totalShifts) }}
                    </p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Open Shifts</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-600">
                        {{ number_format($openShifts) }}
                    </p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Closed Shifts</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">
                        {{ number_format($closedShifts) }}
                    </p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Net Revenue</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">
                        Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                    </p>
                </div>
            </div>

            {{-- Shift table --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-5">
                    <h3 class="text-lg font-semibold text-slate-900">
                        Shift Records
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Detailed cashier shift and reconciliation records.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-[1200px] w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Cashier</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Opened</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Closed</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Opening</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Revenue</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Expected</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Actual</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Difference</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                                <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Action</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($shifts as $shift)
                                @php
                                    $difference = $shift->difference_amount;
                                @endphp

                                <tr class="transition hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-6 py-4 font-medium text-slate-900">
                                        {{ $shift->cashier->name }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-slate-600">
                                        {{ $shift->opened_at->format('d M Y H:i') }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-slate-600">
                                        {{ $shift->closed_at?->format('d M Y H:i') ?? '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 font-medium text-slate-700">
                                        Rp {{ number_format($shift->opening_balance, 0, ',', '.') }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4">
                                        <p class="font-medium text-slate-900">
                                            Rp {{ number_format($shift->revenue, 0, ',', '.') }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ $shift->transaction_count }} payments
                                        </p>
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 font-medium text-slate-700">
                                        Rp {{ number_format($shift->expected_closing_balance, 0, ',', '.') }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 font-medium text-slate-700">
                                        {{ $shift->closing_balance !== null
                                            ? 'Rp ' . number_format($shift->closing_balance, 0, ',', '.')
                                            : '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4">
                                        @if ($shift->status === 'closed')
                                            <span class="font-semibold {{ $difference == 0 ? 'text-emerald-600' : ($difference > 0 ? 'text-blue-600' : 'text-red-600') }}">
                                                Rp {{ number_format($difference, 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4">
                                        @if ($shift->status === 'open')
                                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                                                Open
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                                                Closed
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        @if ($shift->status === 'open')
                                            <button
                                                type="button"
                                                x-on:click="$dispatch('open-modal', 'close-shift-{{ $shift->id }}')"
                                                class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-medium text-red-700 transition hover:bg-red-50"
                                            >
                                                Close Shift
                                            </button>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-6 py-12 text-center text-sm text-slate-500">
                                        No cashier shifts found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 px-6 py-4">
                    {{ $shifts->links() }}
                </div>
            </div>
        </div>
    </div>

    {{-- Close shift modals --}}
    @foreach ($shifts as $shift)
        @if ($shift->status === 'open')
            <x-modal name="close-shift-{{ $shift->id }}" focusable>
                <form
                    method="POST"
                    action="{{ route('admin.cashier-shifts.close', $shift) }}"
                    class="p-6"
                    x-data="{ submitting: false }"
                    x-on:submit="
                        if (submitting) {
                            $event.preventDefault();
                        } else {
                            submitting = true;
                        }
                    "
                >
                    @csrf
                    @method('PATCH')

                    <div class="mb-6">
                        <h2 class="text-lg font-semibold text-slate-900">
                            Close Cashier Shift
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Confirm the actual cash balance before closing this shift.
                        </p>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                Expected Closing Balance
                            </label>
                            <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 font-semibold text-slate-800">
                                Rp {{ number_format($shift->expected_closing_balance, 0, ',', '.') }}
                            </div>
                        </div>

                        <div>
                            <label for="closing_balance_{{ $shift->id }}" class="mb-2 block text-sm font-medium text-slate-700">
                                Actual Cash
                            </label>
                            <input
                                id="closing_balance_{{ $shift->id }}"
                                type="number"
                                name="closing_balance"
                                required
                                min="0"
                                step="0.01"
                                class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                        </div>

                        <div>
                            <label for="notes_{{ $shift->id }}" class="mb-2 block text-sm font-medium text-slate-700">
                                Notes <span class="font-normal text-slate-400">(Optional)</span>
                            </label>
                            <textarea
                                id="notes_{{ $shift->id }}"
                                name="notes"
                                rows="3"
                                class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                placeholder="Add closing notes if necessary..."
                            ></textarea>
                        </div>
                    </div>

                    <div class="mt-8 flex flex-col-reverse justify-end gap-3 sm:flex-row">
                        <button
                            type="button"
                            x-on:click="$dispatch('close')"
                            x-bind:disabled="submitting"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            x-bind:disabled="submitting"
                            x-bind:aria-busy="submitting"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-medium text-red-700 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <svg
                                x-show="submitting"
                                x-cloak
                                class="h-4 w-4 animate-spin"
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                            >
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                            </svg>

                            <span x-text="submitting ? 'Closing Shift...' : 'Close Shift'">
                                Close Shift
                            </span>
                        </button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endforeach
</x-app-layout>
