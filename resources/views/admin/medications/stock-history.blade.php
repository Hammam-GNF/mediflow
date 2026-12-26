<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Stock Movement History
            </h2>

            <p class="text-sm text-slate-500">
                Review incoming and outgoing medication stock movements.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-[90rem] px-6 lg:px-8">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="flex flex-col gap-4 border-b border-slate-200 px-6 py-6 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-800">
                            {{ $medication->name }}
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            {{ $medication->code }}
                            · Current stock:
                            {{ $medication->stock?->current_stock ?? 0 }}
                            {{ $medication->unit }}
                        </p>
                    </div>

                    <a
                        href="{{ route('admin.medications.index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Back to Medications
                    </a>
                </div>

                <div class="px-6 py-5">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-full text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th class="px-6 py-4 text-left">Date</th>
                                    <th class="px-6 py-4 text-left">Type</th>
                                    <th class="px-6 py-4 text-left">Quantity</th>
                                    <th class="px-6 py-4 text-left">Notes</th>
                                    <th class="px-6 py-4 text-left">User</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-200">
                                @forelse ($movements as $movement)
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-4 text-slate-700">
                                            {{ $movement->created_at->format('d M Y H:i') }}
                                        </td>

                                        <td class="px-6 py-4">
                                            @if ($movement->type === 'in')
                                                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                                                    Stock In
                                                </span>
                                            @elseif ($movement->type === 'out')
                                                <span class="inline-flex rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700">
                                                    Stock Out
                                                </span>
                                            @else
                                                {{ strtoupper($movement->type) }}
                                            @endif
                                        </td>

                                        <td class="px-6 py-4 text-slate-700">
                                            {{ $movement->quantity }}
                                            {{ $medication->unit }}
                                        </td>

                                        <td class="px-6 py-4 text-slate-700">
                                            {{ $movement->notes ?: '-' }}
                                        </td>

                                        <td class="px-6 py-4 text-slate-700">
                                            {{ $movement->user?->name ?? 'System' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-8 text-center text-slate-500">
                                            No stock movements found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $movements->links() }}
                    </div>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
