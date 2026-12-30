<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-800">
                    Dashboard
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Overview aktivitas klinik hari ini.
                </p>
            </div>

        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Header action --}}
            <section class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-lg font-semibold text-slate-800">
                        Clinic Overview
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Informasi operasional dan aktivitas klinik.
                    </p>
                </div>

                <button
                    type="button"
                    x-data
                    x-on:click="$dispatch('open-modal', 'open-cashier-shift')"
                    class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                >
                    Open Cashier Shift
                </button>
            </section>

            {{-- Main statistics --}}
            <section>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-sm font-medium text-slate-500">
                            Total Patients
                        </p>
                        <p class="mt-3 text-2xl font-semibold text-slate-800">
                            {{ number_format($totalPatients) }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-sm font-medium text-slate-500">
                            Total Doctors
                        </p>
                        <p class="mt-3 text-2xl font-semibold text-slate-800">
                            {{ number_format($totalDoctors) }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-sm font-medium text-slate-500">
                            Registrations Today
                        </p>
                        <p class="mt-3 text-2xl font-semibold text-slate-800">
                            {{ number_format($todayRegistrations) }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-sm font-medium text-slate-500">
                            Queue Today
                        </p>
                        <p class="mt-3 text-2xl font-semibold text-slate-800">
                            {{ number_format($todayQueue) }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-sm font-medium text-slate-500">
                            Revenue Today
                        </p>
                        <p class="mt-3 text-2xl font-semibold text-slate-800">
                            Rp {{ number_format($todayRevenue, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-sm font-medium text-slate-500">
                            Revenue This Month
                        </p>
                        <p class="mt-3 text-2xl font-semibold text-slate-800">
                            Rp {{ number_format($monthlyRevenue, 0, ',', '.') }}
                        </p>
                    </div>

                    @if($isAdmin)
                        <div class="rounded-xl border border-slate-200 bg-white p-5">
                            <p class="text-sm font-medium text-slate-500">
                                Medical Records
                            </p>
                            <p class="mt-3 text-2xl font-semibold text-slate-800">
                                {{ number_format($totalMedicalRecords) }}
                            </p>
                        </div>
                    @endif

                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-sm font-medium text-slate-500">
                            Open Cashier Shifts
                        </p>
                        <p class="mt-3 text-2xl font-semibold text-slate-800">
                            {{ number_format($currentShifts->count()) }}
                        </p>
                    </div>

                </div>
            </section>

            {{-- Current cashier shifts --}}
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-semibold text-slate-800">
                        Current Cashier Shifts
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Active cashier sessions.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[650px] text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Cashier</th>
                                <th class="px-5 py-3">Opened At</th>
                                <th class="px-5 py-3 text-right">Transactions</th>
                                <th class="px-5 py-3 text-right">Revenue</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse($currentShifts as $currentShift)
                                <tr>
                                    <td class="px-5 py-4 font-medium text-slate-800">
                                        {{ $currentShift->cashier?->name ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">
                                        {{ $currentShift->opened_at?->format('d M Y, H:i') ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4 text-right text-slate-700">
                                        {{ number_format($currentShift->transaction_count) }}
                                    </td>
                                    <td class="px-5 py-4 text-right font-medium text-slate-800">
                                        Rp {{ number_format($currentShift->revenue, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10 text-center text-slate-500">
                                        No active cashier shifts.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @if($isAdmin)
                {{-- SATUSEHAT overview --}}
                <section class="rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 class="font-semibold text-slate-800">
                                    SATUSEHAT Dashboard
                                </h2>
                                <p class="mt-1 text-sm text-slate-500">
                                    Synchronization monitoring.
                                </p>
                            </div>

                            <span class="text-sm font-semibold text-slate-700">
                                {{ $satusehatSuccessRate }}% success rate
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 p-5 sm:grid-cols-4">
                        <div>
                            <p class="text-sm text-slate-500">Success</p>
                            <p class="mt-2 text-2xl font-semibold text-green-700">
                                {{ number_format($satusehatSuccess) }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-slate-500">Pending</p>
                            <p class="mt-2 text-2xl font-semibold text-amber-600">
                                {{ number_format($satusehatPending) }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-slate-500">Failed</p>
                            <p class="mt-2 text-2xl font-semibold text-red-600">
                                {{ number_format($satusehatFailed) }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-slate-500">Total Registrations</p>
                            <p class="mt-2 text-2xl font-semibold text-slate-800">
                                {{ number_format($satusehatTotal) }}
                            </p>
                        </div>
                    </div>

                    <div class="px-5 pb-5">
                        <div class="mb-2 flex justify-between text-xs text-slate-500">
                            <span>Synchronization success</span>
                            <span>{{ $satusehatSuccessRate }}%</span>
                        </div>

                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                            <div
                                class="h-full rounded-full bg-blue-600"
                                style="width: {{ min(100, max(0, $satusehatSuccessRate)) }}%"
                            ></div>
                        </div>
                    </div>
                </section>

                {{-- Failed SATUSEHAT --}}
                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="font-semibold text-slate-800">
                                Failed SATUSEHAT Synchronization
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Registrations requiring retry.
                            </p>
                        </div>

                        <span class="text-sm font-medium text-red-600">
                            {{ $satusehatFailed }} failed
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[650px] text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Registration</th>
                                    <th class="px-5 py-3">Patient</th>
                                    <th class="px-5 py-3">Action</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @forelse($failedSatusehatRegistrations as $registration)
                                    <tr>
                                        <td class="px-5 py-4">
                                            <p class="font-medium text-slate-800">
                                                {{ $registration->registration_number }}
                                            </p>
                                            <p class="mt-1 max-w-md text-xs text-red-600">
                                                {{ Str::limit($registration->satusehat_error_message, 50) }}
                                            </p>
                                        </td>

                                        <td class="px-5 py-4 text-slate-700">
                                            {{ $registration->patient?->name ?? '-' }}
                                        </td>

                                        <td class="px-5 py-4">
                                            <form
                                                method="POST"
                                                action="{{ route('admin.registrations.retry-satusehat', $registration) }}"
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

                                                <button
                                                    type="submit"
                                                    x-bind:disabled="submitting"
                                                    x-bind:aria-busy="submitting"
                                                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-3 py-2 text-xs font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                                                >
                                                    <svg
                                                        x-show="submitting"
                                                        style="display: none;"
                                                        class="h-3.5 w-3.5 animate-spin"
                                                        xmlns="http://www.w3.org/2000/svg"
                                                        fill="none"
                                                        viewBox="0 0 24 24"
                                                    >
                                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                                                    </svg>

                                                    <span x-text="submitting ? 'Retrying...' : 'Retry'">Retry</span>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-5 py-10 text-center text-slate-500">
                                            No failed synchronization.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            {{-- Recent activity --}}
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

                {{-- Recent registrations --}}
                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="font-semibold text-slate-800">
                            Recent Registrations
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Latest patient registrations.
                        </p>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($recentRegistrations as $registration)
                            <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="font-medium text-slate-800">
                                        {{ $registration->patient?->name ?? '-' }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $registration->registration_number }}
                                    </p>
                                </div>

                                <p class="text-sm text-slate-600">
                                    {{ $registration->doctor?->user?->name ?? 'No doctor assigned' }}
                                </p>
                            </div>
                        @empty
                            <div class="px-5 py-10 text-center text-sm text-slate-500">
                                No registrations yet.
                            </div>
                        @endforelse
                    </div>
                </section>

                {{-- Recent payments --}}
                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="font-semibold text-slate-800">
                            Recent Payments
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Latest completed payments.
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[500px] text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Payment</th>
                                    <th class="px-5 py-3">Patient</th>
                                    <th class="px-5 py-3 text-right">Amount</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @forelse($recentPayments as $payment)
                                    <tr>
                                        <td class="px-5 py-4 font-medium text-slate-800">
                                            {{ $payment->payment_number }}
                                        </td>
                                        <td class="px-5 py-4 text-slate-700">
                                            {{ $payment->invoice?->registration?->patient?->name ?? '-' }}
                                        </td>
                                        <td class="px-5 py-4 text-right font-medium text-slate-800">
                                            Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-5 py-10 text-center text-slate-500">
                                            No payments found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

            </div>
        </div>
    </div>

    {{-- Open cashier shift modal --}}
    <x-modal
        name="open-cashier-shift"
        focusable
    >
        <form
            method="POST"
            action="{{ route('admin.cashier-shifts.open') }}"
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

            <h2 class="text-lg font-semibold text-slate-800">
                Open Cashier Shift
            </h2>

            <div class="mt-6 space-y-4">
                <div>
                    <label for="opening_balance" class="mb-1 block text-sm font-medium text-slate-700">
                        Opening Balance
                    </label>

                    <input
                        id="opening_balance"
                        type="number"
                        name="opening_balance"
                        step="0.01"
                        min="0"
                        required
                        class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    >

                    <p class="mt-1 text-xs text-slate-500">
                        Enter the starting cash available in the cashier drawer.
                    </p>
                </div>

                <div>
                    <label for="notes" class="mb-1 block text-sm font-medium text-slate-700">
                        Notes
                    </label>

                    <textarea
                        id="notes"
                        name="notes"
                        rows="3"
                        class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    ></textarea>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <x-secondary-button
                    type="button"
                    x-on:click="$dispatch('close')"
                    x-bind:disabled="submitting"
                >
                    Cancel
                </x-secondary-button>

                <x-primary-button
                    x-bind:disabled="submitting"
                    x-bind:aria-busy="submitting"
                >
                    <svg
                        x-show="submitting"
                        style="display: none;"
                        class="h-4 w-4 animate-spin"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                    >
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                    </svg>

                    <span x-text="submitting ? 'Opening Shift...' : 'Open Shift'">
                        Open Shift
                    </span>
                </x-primary-button>
            </div>
        </form>
    </x-modal>
</x-app-layout>
