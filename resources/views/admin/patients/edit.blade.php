<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Edit Patient
            </h2>

            <p class="text-sm text-slate-500">
                Update patient information and record status.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-6 lg:px-8">

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">

                <form
                    method="POST"
                    action="{{ route('admin.patients.update', $patient) }}"
                    x-data="{ submitting: false }"
                    @submit="if (submitting) { $event.preventDefault(); } else { submitting = true; }"
                    @pageshow.window="submitting = false"
                >
                    @csrf
                    @method('PUT')

                    @include('admin.patients.partials.form', [
                        'medicalRecordNumber' => $patient->medical_record_number,
                        'patient' => $patient,
                    ])

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 pt-6">
                        <a
                            href="{{ route('admin.patients.index') }}"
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
