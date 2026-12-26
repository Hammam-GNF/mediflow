<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Edit Polyclinic
            </h2>

            <p class="text-sm text-slate-500">
                Update polyclinic information and status.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-6 lg:px-8">

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">

                <form
                    method="POST"
                    action="{{ route('admin.polyclinics.update', $polyclinic) }}"
                    x-data="{ submitting: false }"
                    @submit="if (submitting) { $event.preventDefault(); } else { submitting = true; }"
                    @pageshow.window="submitting = false"
                >
                    @csrf
                    @method('PUT')

                    <div class="mb-4">
                        <x-input-label for="name" value="Name" />

                        <x-text-input
                            id="name"
                            name="name"
                            type="text"
                            class="mt-1 block w-full"
                            :value="old('name', $polyclinic->name)"
                            placeholder="Enter polyclinic name"
                            required
                            autofocus
                        />

                        <x-input-error
                            :messages="$errors->get('name')"
                            class="mt-2"
                        />
                    </div>

                    <div class="mb-4">
                        <x-input-label
                            for="description"
                            value="Description"
                        />

                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            placeholder="Enter polyclinic description"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >{{ old('description', $polyclinic->description) }}</textarea>

                        <x-input-error
                            :messages="$errors->get('description')"
                            class="mt-2"
                        />
                    </div>

                    <div class="mb-4">
                        <x-input-label
                            for="satusehat_location_id"
                            value="SATUSEHAT Location ID"
                        />

                        <x-text-input
                            id="satusehat_location_id"
                            name="satusehat_location_id"
                            type="text"
                            class="mt-1 block w-full"
                            :value="old('satusehat_location_id', $polyclinic->satusehat_location_id)"
                            placeholder="Enter SATUSEHAT Location ID"
                        />

                        <x-input-error
                            :messages="$errors->get('satusehat_location_id')"
                            class="mt-2"
                        />

                        <p class="mt-1 text-xs text-slate-500">
                            FHIR Location ID registered in SATUSEHAT.
                        </p>
                    </div>

                    <div class="mb-6">
                        <x-input-label for="is_active" value="Status" />

                        <select
                            id="is_active"
                            name="is_active"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            required
                        >
                            <option
                                value="1"
                                @selected(old('is_active', (int) $polyclinic->is_active) == 1)
                            >
                                Active
                            </option>

                            <option
                                value="0"
                                @selected(old('is_active', (int) $polyclinic->is_active) == 0)
                            >
                                Inactive
                            </option>
                        </select>

                        <x-input-error
                            :messages="$errors->get('is_active')"
                            class="mt-2"
                        />
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 pt-6">
                        <a
                            href="{{ route('admin.polyclinics.index') }}"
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
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <circle
                                    class="opacity-25"
                                    cx="12"
                                    cy="12"
                                    r="10"
                                    stroke="currentColor"
                                    stroke-width="4"
                                />

                                <path
                                    class="opacity-75"
                                    fill="currentColor"
                                    d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                                />
                            </svg>

                            <span x-text="submitting ? 'Saving changes...' : 'Save Changes'">
                                Save Changes
                            </span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>
