<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Stock Adjustment
            </h2>

            <p class="text-sm text-slate-500">
                Record incoming or outgoing medication stock.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-6 lg:px-8">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">

                <div class="mb-6 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Medication
                    </p>

                    <h3 class="mt-1 font-semibold text-slate-800">
                        {{ $medication->name }}
                    </h3>

                    <p class="mt-1 text-sm text-slate-600">
                        {{ $medication->code }}
                    </p>

                    <p class="mt-3 text-sm text-slate-700">
                        Current Stock:
                        <strong>
                            {{ $medication->stock?->current_stock ?? 0 }}
                            {{ $medication->unit }}
                        </strong>
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.medications.store-adjustment', $medication) }}"
                    x-data="{ submitting: false }"
                    @submit="if (submitting) { $event.preventDefault(); } else { submitting = true; }"
                    @pageshow.window="submitting = false"
                >
                    @csrf

                    <div class="mb-4">
                        <x-input-label for="type" value="Adjustment Type" />

                        <select
                            id="type"
                            name="type"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            required
                        >
                            <option value="in" @selected(old('type', 'in') === 'in')>
                                Stock In
                            </option>

                            <option value="out" @selected(old('type') === 'out')>
                                Stock Out
                            </option>
                        </select>

                        <x-input-error :messages="$errors->get('type')" class="mt-2" />
                    </div>

                    <div class="mb-4">
                        <x-input-label for="quantity" value="Quantity" />

                        <x-text-input
                            id="quantity"
                            name="quantity"
                            type="number"
                            min="1"
                            step="1"
                            class="mt-1 block w-full"
                            :value="old('quantity')"
                            placeholder="Enter quantity"
                            required
                        />

                        <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
                    </div>

                    <div class="mb-6">
                        <x-input-label for="notes" value="Notes" />

                        <textarea
                            id="notes"
                            name="notes"
                            rows="4"
                            placeholder="Enter adjustment notes"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >{{ old('notes') }}</textarea>

                        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 pt-6">
                        <a
                            href="{{ route('admin.medications.index') }}"
                            :class="{ 'pointer-events-none opacity-50': submitting }"
                            :aria-disabled="submitting"
                            :tabindex="submitting ? -1 : 0"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Cancel
                        </a>

                        <button
                            type="submit"
                            :disabled="submitting"
                            :aria-busy="submitting"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-70"
                        >
                            <svg
                                x-show="submitting"
                                x-cloak
                                class="h-4 w-4 animate-spin"
                                viewBox="0 0 24 24"
                                fill="none"
                                aria-hidden="true"
                            >
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                            </svg>

                            <span x-text="submitting ? 'Saving adjustment...' : 'Save Adjustment'">
                                Save Adjustment
                            </span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>
