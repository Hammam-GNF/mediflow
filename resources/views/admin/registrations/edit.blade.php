<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit Registration
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto">

            <div class="bg-white shadow-sm rounded-lg p-6">

                <form
                    method="POST"
                    action="{{ route('admin.registrations.update', $registration) }}"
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
                    @method('PUT')

                    <div class="mb-4">

                        <x-input-label
                            for="registration_number"
                            value="Registration Number"
                        />

                        <x-text-input
                            id="registration_number"
                            class="mt-1 block w-full bg-gray-100"
                            :value="$registration->registration_number"
                            readonly
                        />

                    </div>

                    <div class="mb-4">

                        <x-input-label
                            for="patient_id"
                            value="Patient"
                        />

                        <select
                            id="patient_id"
                            name="patient_id"
                            class="w-full border-gray-300 rounded-md"
                        >
                            @foreach($patients as $patient)
                                <option
                                    value="{{ $patient->id }}"
                                    {{
                                        old('patient_id', $registration->patient_id)
                                        == $patient->id
                                            ? 'selected'
                                            : ''
                                    }}
                                >
                                    {{ $patient->medical_record_number }}
                                    -
                                    {{ $patient->name }}
                                </option>
                            @endforeach
                        </select>

                        <x-input-error
                            :messages="$errors->get('patient_id')"
                        />

                    </div>

                    <div class="mb-4">

                        <x-input-label
                            for="doctor_id"
                            value="Doctor"
                        />

                        <select
                            id="doctor_id"
                            name="doctor_id"
                            class="w-full border-gray-300 rounded-md"
                        >
                            @foreach($doctors as $doctor)
                                <option
                                    value="{{ $doctor->id }}"
                                    {{
                                        old('doctor_id', $registration->doctor_id)
                                        == $doctor->id
                                            ? 'selected'
                                            : ''
                                    }}
                                >
                                    {{ $doctor->doctor_code }}
                                    -
                                    {{ $doctor->user?->name }}
                                </option>
                            @endforeach
                        </select>

                        <x-input-error
                            :messages="$errors->get('doctor_id')"
                        />

                    </div>

                    <div class="mb-4">

                        <x-input-label
                            for="status"
                            value="Status"
                        />

                        <select
                            id="status"
                            name="status"
                            class="w-full border-gray-300 rounded-md"
                        >
                            <option value="registered" {{ old('status', $registration->status) === 'registered' ? 'selected' : '' }}>
                                Registered
                            </option>

                            <option value="queued" {{ old('status', $registration->status) === 'queued' ? 'selected' : '' }}>
                                Queued
                            </option>

                            <option value="examined" {{ old('status', $registration->status) === 'examined' ? 'selected' : '' }}>
                                Examined
                            </option>

                            <option value="completed" {{ old('status', $registration->status) === 'completed' ? 'selected' : '' }}>
                                Completed
                            </option>

                            <option value="cancelled" {{ old('status', $registration->status) === 'cancelled' ? 'selected' : '' }}>
                                Cancelled
                            </option>
                        </select>

                        <x-input-error
                            :messages="$errors->get('status')"
                        />

                    </div>

                    <div class="mb-4">

                        <x-input-label
                            for="complaint"
                            value="Complaint"
                        />

                        <textarea
                            id="complaint"
                            name="complaint"
                            class="w-full border-gray-300 rounded-md"
                            rows="4"
                        >{{ old('complaint', $registration->complaint) }}</textarea>

                        <x-input-error
                            :messages="$errors->get('complaint')"
                        />

                    </div>

                    <div class="flex justify-end">
                        <x-secondary-button
                            type="button"
                            x-bind:disabled="submitting"
                            x-on:click="window.history.back()"
                        >
                            Cancel
                        </x-secondary-button>

                        <x-primary-button
                            class="ms-3"
                            x-bind:disabled="submitting"
                            x-bind:aria-busy="submitting"
                        >
                            <svg
                                x-show="submitting"
                                x-cloak
                                class="me-2 h-4 w-4 animate-spin"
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

                            <span x-text="submitting ? 'Saving...' : 'Save'">Save</span>
                        </x-primary-button>
                    </div>

                </form>

            </div>

        </div>
    </div>

</x-app-layout>
