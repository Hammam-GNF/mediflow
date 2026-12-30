<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">
                Medical Examination
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Record clinical findings, diagnosis, and prescription.
            </p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Patient Information --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <h3 class="font-semibold text-slate-800">Patient Information</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Patient currently assigned to this examination.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Patient Name
                        </p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ $queue->registration->patient->name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Medical Record Number
                        </p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ $queue->registration->patient->medical_record_number }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Medical History --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <h3 class="font-semibold text-slate-800">Medical History</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Previous examination records for this patient.
                    </p>
                </div>

                <div class="space-y-3">
                    @forelse ($medicalHistory as $history)
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <div class="mb-3 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                <span class="font-semibold text-slate-800">
                                    {{ $history->examined_at->format('d M Y H:i') }}
                                </span>
                                <span class="text-xs text-slate-500">
                                    {{ $history->registration->doctor->name ?? '-' }}
                                </span>
                            </div>

                            <div class="space-y-2 text-sm">
                                <div>
                                    <span class="font-medium text-slate-700">Diagnosis:</span>
                                    <p class="mt-1 text-slate-600">{{ $history->diagnosis }}</p>
                                </div>

                                <div>
                                    <span class="font-medium text-slate-700">Primary ICD-10:</span>
                                    <p class="mt-1 text-slate-600">
                                        {{ $history->icd10Codes->where('pivot.diagnosis_type', 'primary')->pluck('name')->join(', ') ?: '-' }}
                                    </p>
                                </div>

                                <div>
                                    <span class="font-medium text-slate-700">Secondary ICD-10:</span>
                                    <p class="mt-1 text-slate-600">
                                        {{ $history->icd10Codes->where('pivot.diagnosis_type', 'secondary')->pluck('name')->join(', ') ?: '-' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-lg border border-dashed border-slate-300 px-4 py-8 text-center">
                            <p class="text-sm text-slate-500">
                                No previous medical history.
                            </p>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Examination Form --}}
            <form
                method="POST"
                action="{{ route('doctor.examinations.store', $queue) }}"
                x-data="{ submitting: false }"
                x-on:submit="
                    if (submitting) {
                        $event.preventDefault();
                    } else {
                        submitting = true;
                    }
                "
                class="space-y-6"
            >
                @csrf

                {{-- Clinical Findings --}}
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-5">
                        <h3 class="font-semibold text-slate-800">Clinical Findings</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            Enter the patient's complaints, diagnosis, and vital signs.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="chief_complaint" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Chief Complaint
                            </label>
                            <textarea
                                id="chief_complaint"
                                name="chief_complaint"
                                rows="3"
                                class="w-full rounded-lg border border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >{{ old('chief_complaint') }}</textarea>
                        </div>

                        <div>
                            <label for="diagnosis" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Diagnosis <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                id="diagnosis"
                                name="diagnosis"
                                rows="3"
                                required
                                class="w-full rounded-lg border border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >{{ old('diagnosis') }}</textarea>
                        </div>

                        <div>
                            <label for="primary_icd10" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Primary ICD-10
                            </label>
                            <select
                                id="primary_icd10"
                                name="primary_icd10_id"
                                class="w-full rounded-lg border border-slate-300 text-sm"
                            ></select>

                            @error('primary_icd10_id')
                                <p class="mt-1 text-sm text-red-600">
                                    Primary diagnosis is required.
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="secondary_icd10" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Secondary ICD-10
                            </label>
                            <select
                                name="secondary_icd10_ids[]"
                                id="secondary_icd10"
                                class="w-full rounded-lg border border-slate-300 text-sm"
                                multiple
                            ></select>
                        </div>
                    </div>
                </section>

                {{-- Vital Signs --}}
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-5">
                        <h3 class="font-semibold text-slate-800">Vital Signs</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            Record the patient's physical measurements.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="height" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Height (cm)
                            </label>
                            <input id="height" type="number" step="0.01" name="height"
                                value="{{ old('height') }}"
                                class="w-full rounded-lg border border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label for="weight" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Weight (kg)
                            </label>
                            <input id="weight" type="number" step="0.01" name="weight"
                                value="{{ old('weight') }}"
                                class="w-full rounded-lg border border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label for="blood_pressure" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Blood Pressure
                            </label>
                            <input id="blood_pressure" type="text" name="blood_pressure"
                                value="{{ old('blood_pressure') }}"
                                class="w-full rounded-lg border border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label for="heart_rate" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Heart Rate
                            </label>
                            <input id="heart_rate" type="number" name="heart_rate"
                                value="{{ old('heart_rate') }}"
                                class="w-full rounded-lg border border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label for="body_temperature" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Temperature
                            </label>
                            <input id="body_temperature" type="number" step="0.1" name="body_temperature"
                                value="{{ old('body_temperature') }}"
                                class="w-full rounded-lg border border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label for="respiratory_rate" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Respiratory Rate
                            </label>
                            <input id="respiratory_rate" type="number" name="respiratory_rate"
                                value="{{ old('respiratory_rate') }}"
                                class="w-full rounded-lg border border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                    </div>

                    <div class="mt-5">
                        <label for="examination_notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Examination Notes
                        </label>
                        <textarea
                            id="examination_notes"
                            name="examination_notes"
                            rows="5"
                            class="w-full rounded-lg border border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >{{ old('examination_notes') }}</textarea>
                    </div>
                </section>

                {{-- Prescription --}}
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="font-semibold text-slate-800">Prescription</h3>
                            <p class="mt-1 text-sm text-slate-500">
                                Add medications prescribed for this patient.
                            </p>
                        </div>

                        <button
                            type="button"
                            id="add-medication"
                            class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700"
                        >
                            Add Medication
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[750px] text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-3 py-3">Medication</th>
                                    <th class="px-3 py-3">Qty</th>
                                    <th class="px-3 py-3">Dosage</th>
                                    <th class="px-3 py-3">Frequency</th>
                                    <th class="px-3 py-3">Duration</th>
                                    <th class="px-3 py-3">Action</th>
                                </tr>
                            </thead>
                            <tbody id="prescription-items" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>

                    <p id="prescription-empty" class="py-6 text-center text-sm text-slate-500">
                        No medications added.
                    </p>
                </section>

                {{-- Form Actions --}}
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('doctor.examinations.index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Cancel
                    </a>

                    <button
                        type="submit"
                        x-bind:disabled="submitting"
                        x-bind:aria-busy="submitting"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <svg
                            x-cloak
                            x-show="submitting"
                            class="h-4 w-4 animate-spin"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                        >
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                        </svg>

                        <span x-text="submitting ? 'Saving Medical Record...' : 'Save Medical Record'">
                            Save Medical Record
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

        <style>
            .select2-container {
                width: 100% !important;
            }

            .select2-container--default .select2-selection--single,
            .select2-container--default .select2-selection--multiple {
                min-height: 42px;
                border: 1px solid #cbd5e1;
                border-radius: 8px;
            }

            .select2-container--default .select2-selection--single .select2-selection__rendered {
                line-height: 40px;
                padding-left: 12px;
                color: #334155;
            }

            .select2-container--default .select2-selection--single .select2-selection__arrow {
                height: 40px;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__rendered {
                padding: 4px 8px;
            }

            .select2-container--default.select2-container--focus .select2-selection--single,
            .select2-container--default.select2-container--focus .select2-selection--multiple {
                border-color: #3b82f6;
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

        <script>
            let medicationIndex = 0;

            $(document).ready(function () {
                const icd10Config = {
                    placeholder: 'Search ICD-10',
                    allowClear: true,
                    minimumInputLength: 2,

                    language: {
                        inputTooShort: () => 'Enter at least 2 characters.',
                        searching: () => 'Searching ICD-10 codes...',
                        noResults: () => 'No matching ICD-10 codes found.',
                        errorLoading: () => 'Unable to load ICD-10 codes. Please try again.',
                    },

                    ajax: {
                        url: '{{ route("doctor.icd10.search") }}',
                        dataType: 'json',
                        delay: 300,
                        data: params => ({
                            q: params.term
                        }),
                        processResults: data => ({
                            results: data.map(item => ({
                                id: item.id,
                                text: `${item.code} - ${item.name}`
                            }))
                        })
                    }
                };

                $('#primary_icd10').select2(icd10Config);
                $('#secondary_icd10').select2(icd10Config);

                function updatePrescriptionEmptyState() {
                    $('#prescription-empty').toggle(
                        $('#prescription-items tr').length === 0
                    );
                }

                $('#add-medication').on('click', function () {
                    let row = `
                        <tr>
                            <td class="px-3 py-3">
                                <select
                                    name="medications[${medicationIndex}][medication_id]"
                                    class="w-full rounded-lg border border-slate-300 text-sm"
                                    required
                                >
                                    <option value="">Select Medication</option>
                                    @foreach($medications as $medication)
                                        <option value="{{ $medication->id }}">
                                            {{ $medication->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>

                            <td class="px-3 py-3">
                                <input type="number" min="1" value="1"
                                    name="medications[${medicationIndex}][quantity]"
                                    class="w-20 rounded-lg border border-slate-300 text-sm"
                                    required>
                            </td>

                            <td class="px-3 py-3">
                                <input type="text"
                                    name="medications[${medicationIndex}][dosage]"
                                    class="w-32 rounded-lg border border-slate-300 text-sm"
                                    required>
                            </td>

                            <td class="px-3 py-3">
                                <input type="text"
                                    name="medications[${medicationIndex}][frequency]"
                                    class="w-32 rounded-lg border border-slate-300 text-sm"
                                    required>
                            </td>

                            <td class="px-3 py-3">
                                <input type="text"
                                    name="medications[${medicationIndex}][duration]"
                                    class="w-28 rounded-lg border border-slate-300 text-sm"
                                    required>
                            </td>

                            <td class="px-3 py-3">
                                <button
                                    type="button"
                                    class="remove-medication rounded-lg bg-red-50 px-3 py-2 text-xs font-medium text-red-700 transition hover:bg-red-100"
                                >
                                    Remove
                                </button>
                            </td>
                        </tr>
                    `;

                    $('#prescription-items').append(row);
                    medicationIndex++;
                    updatePrescriptionEmptyState();
                });

                $(document).on('click', '.remove-medication', function () {
                    $(this).closest('tr').remove();
                    updatePrescriptionEmptyState();
                });

                updatePrescriptionEmptyState();
            });
        </script>
    @endpush
</x-app-layout>
