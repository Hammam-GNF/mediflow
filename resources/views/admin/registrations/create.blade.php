<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Create Registration
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4">
            <div class="bg-white shadow-sm rounded-lg p-6">

                <form
                    id="registration-form"
                    method="POST"
                    action="{{ route('admin.registrations.store') }}"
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

                    {{-- Registration Number --}}
                    <div class="mb-6">
                        <x-input-label
                            for="registration_number"
                            value="Registration Number"
                        />

                        <x-text-input
                            id="registration_number"
                            class="mt-1 block w-full bg-gray-100"
                            :value="$nextRegistrationNumber"
                            readonly
                        />
                    </div>

                    {{-- Patient Selection --}}
                    <div class="mb-6">
                        <x-input-label
                            for="patient-search"
                            value="Patient"
                        />

                        <div class="mt-1 flex gap-2">
                            <input
                                id="patient-search"
                                type="text"
                                autocomplete="off"
                                placeholder="Search patient by name, MRN, or NIK..."
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />

                            <button
                                id="open-patient-modal"
                                type="button"
                                class="shrink-0 rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                            >
                                + New Patient
                            </button>
                        </div>

                        <p class="mt-1 text-xs text-gray-500">
                            Enter at least 2 characters to search.
                        </p>

                        <div
                            id="patient-search-results"
                            class="mt-2 hidden max-h-64 overflow-y-auto rounded-md border border-gray-200"
                        ></div>

                        <div
                            id="selected-patient"
                            class="mt-3 rounded-md border border-emerald-200 bg-emerald-50 p-3"
                            @if(!$selectedPatient) hidden @endif
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase text-emerald-700">
                                        Selected Patient
                                    </p>

                                    <p
                                        id="selected-patient-name"
                                        class="mt-1 font-semibold text-gray-900"
                                    >{{ $selectedPatient?->name }}</p>

                                    <p
                                        id="selected-patient-details"
                                        class="text-sm text-gray-600"
                                    >
                                        @if($selectedPatient)
                                            {{ $selectedPatient->medical_record_number }}
                                            @if($selectedPatient->nik)
                                                · {{ str_repeat('*', max(strlen($selectedPatient->nik) - 4, 0)) . substr($selectedPatient->nik, -4) }}
                                            @endif
                                        @endif
                                    </p>
                                </div>

                                <button
                                    id="clear-selected-patient"
                                    type="button"
                                    class="text-sm font-semibold text-red-600 hover:text-red-800"
                                >
                                    Remove
                                </button>
                            </div>
                        </div>

                        <input
                            type="hidden"
                            id="patient_id"
                            name="patient_id"
                            value="{{ $selectedPatient?->id ?? old('patient_id') }}"
                        />

                        <div
                            id="patient-selection-error"
                            class="mt-2 text-sm text-red-600"
                        >
                            @error('patient_id')
                                {{ $message }}
                            @enderror
                        </div>
                    </div>

                    {{-- Doctor --}}
                    <div class="mb-6">
                        <x-input-label
                            for="doctor_id"
                            value="Doctor"
                        />

                        <select
                            id="doctor_id"
                            name="doctor_id"
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                            required
                        >
                            <option value="">-- Select Doctor --</option>

                            @foreach($doctors as $doctor)
                                <option
                                    value="{{ $doctor->id }}"
                                    {{ old('doctor_id') == $doctor->id ? 'selected' : '' }}
                                >
                                    {{ $doctor->doctor_code }}
                                    - {{ $doctor->user?->name }}
                                </option>
                            @endforeach
                        </select>

                        <x-input-error
                            :messages="$errors->get('doctor_id')"
                        />
                    </div>

                    {{-- Complaint --}}
                    <div class="mb-6">
                        <x-input-label
                            for="complaint"
                            value="Complaint"
                        />

                        <textarea
                            id="complaint"
                            name="complaint"
                            rows="4"
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                        >{{ old('complaint') }}</textarea>

                        <x-input-error
                            :messages="$errors->get('complaint')"
                        />
                    </div>

                    {{-- Actions --}}
                    <div class="flex justify-end gap-3">
                        <a
                            href="{{ route('admin.registrations.index') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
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
                                x-show="submitting"
                                style="display: none;"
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
                                ></circle>
                                <path
                                    class="opacity-75"
                                    fill="currentColor"
                                    d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                                ></path>
                            </svg>

                            <span x-show="!submitting">
                                Save Registration
                            </span>

                            <span x-show="submitting" style="display: none;">
                                Saving Registration...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- New Patient Modal --}}
    <div
        id="patient-modal"
        class="fixed inset-0 z-50 hidden overflow-y-auto"
        aria-labelledby="patient-modal-title"
        aria-modal="true"
        role="dialog"
    >
        <div class="flex min-h-screen items-center justify-center bg-black/50 px-4 py-8">
            <div class="w-full max-w-xl rounded-lg bg-white p-6 shadow-xl">

                <div class="mb-5 flex items-center justify-between">
                    <h3
                        id="patient-modal-title"
                        class="text-lg font-semibold text-gray-900"
                    >
                        Create New Patient
                    </h3>

                    <button
                        id="close-patient-modal"
                        type="button"
                        class="text-2xl text-gray-400 hover:text-gray-700"
                        aria-label="Close"
                    >
                        &times;
                    </button>
                </div>

                <div
                    id="patient-create-error"
                    class="mb-4 hidden rounded-md bg-red-50 p-3 text-sm text-red-700"
                    role="alert"
                ></div>

                <form id="patient-create-form">
                    <div class="mb-4">
                        <label
                            for="new-patient-name"
                            class="block text-sm font-medium text-gray-700"
                        >
                            Full Name *
                        </label>

                        <input
                            id="new-patient-name"
                            name="name"
                            type="text"
                            maxlength="255"
                            required
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                        />
                    </div>

                    <div class="mb-4">
                        <label
                            for="new-patient-nik"
                            class="block text-sm font-medium text-gray-700"
                        >
                            NIK
                        </label>

                        <input
                            id="new-patient-nik"
                            name="nik"
                            type="text"
                            inputmode="numeric"
                            maxlength="16"
                            pattern="[0-9]{16}"
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                        />

                        <p class="mt-1 text-xs text-gray-500">
                            Optional. Enter 16 digits if provided.
                        </p>
                    </div>

                    <div class="mb-4">
                        <label
                            for="new-patient-gender"
                            class="block text-sm font-medium text-gray-700"
                        >
                            Gender *
                        </label>

                        <select
                            id="new-patient-gender"
                            name="gender"
                            required
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                        >
                            <option value="">-- Select Gender --</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label
                            for="new-patient-birth-date"
                            class="block text-sm font-medium text-gray-700"
                        >
                            Birth Date
                        </label>

                        <input
                            id="new-patient-birth-date"
                            name="birth_date"
                            type="date"
                            max="{{ now()->toDateString() }}"
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                        />
                    </div>

                    <div class="mb-4">
                        <label
                            for="new-patient-phone"
                            class="block text-sm font-medium text-gray-700"
                        >
                            Phone
                        </label>

                        <input
                            id="new-patient-phone"
                            name="phone"
                            type="text"
                            maxlength="20"
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                        />
                    </div>

                    <div class="mb-5">
                        <label
                            for="new-patient-address"
                            class="block text-sm font-medium text-gray-700"
                        >
                            Address
                        </label>

                        <textarea
                            id="new-patient-address"
                            name="address"
                            rows="3"
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-3">
                        <button
                            id="cancel-patient-modal"
                            type="button"
                            class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            Cancel
                        </button>

                        <button
                            id="save-new-patient"
                            type="submit"
                            aria-busy="false"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <svg
                                data-spinner
                                class="hidden h-4 w-4 animate-spin"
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
                                ></circle>
                                <path
                                    class="opacity-75"
                                    fill="currentColor"
                                    d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                                ></path>
                            </svg>

                            <span data-label>Save Patient</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchUrl = @js(route('admin.registrations.patient-search'));
    const createUrl = @js(route('admin.registrations.patients.store'));
    const csrfToken = document.querySelector(
        '#registration-form input[name="_token"]'
    ).value;

    const searchInput = document.getElementById('patient-search');
    const resultsContainer = document.getElementById('patient-search-results');
    const selectedContainer = document.getElementById('selected-patient');
    const patientIdInput = document.getElementById('patient_id');
    const selectedName = document.getElementById('selected-patient-name');
    const selectedDetails = document.getElementById('selected-patient-details');
    const selectionError = document.getElementById('patient-selection-error');

    const modal = document.getElementById('patient-modal');
    const createForm = document.getElementById('patient-create-form');
    const createError = document.getElementById('patient-create-error');
    const saveButton = document.getElementById('save-new-patient');

    let searchTimeout = null;
    let searchController = null;

    function selectPatient(patient) {
        patientIdInput.value = patient.id;
        selectedName.textContent = patient.name;

        selectedDetails.textContent = [
            patient.medical_record_number,
            patient.nik
        ].filter(Boolean).join(' · ');

        selectedContainer.hidden = false;
        selectionError.textContent = '';
        searchInput.value = '';
        resultsContainer.replaceChildren();
        resultsContainer.classList.add('hidden');
    }

    function clearSelection() {
        patientIdInput.value = '';
        selectedContainer.hidden = true;
        selectedName.textContent = '';
        selectedDetails.textContent = '';
    }

    function showMessage(message) {
        resultsContainer.replaceChildren();

        const element = document.createElement('p');
        element.className = 'p-3 text-sm text-gray-500';
        element.textContent = message;

        resultsContainer.appendChild(element);
        resultsContainer.classList.remove('hidden');
    }

    function renderPatients(patients) {
        resultsContainer.replaceChildren();

        if (patients.length === 0) {
            showMessage('No matching active patients found.');
            return;
        }

        patients.forEach((patient) => {
            const button = document.createElement('button');

            button.type = 'button';
            button.className =
                'block w-full border-b border-gray-100 p-3 text-left hover:bg-gray-50 last:border-b-0';

            const name = document.createElement('span');
            name.className = 'block font-semibold text-gray-900';
            name.textContent = patient.name;

            const details = document.createElement('span');
            details.className = 'block text-sm text-gray-500';
            details.textContent = [
                patient.medical_record_number,
                patient.nik
            ].filter(Boolean).join(' · ');

            button.append(name, details);

            button.addEventListener('click', () => {
                selectPatient(patient);
            });

            resultsContainer.appendChild(button);
        });

        resultsContainer.classList.remove('hidden');
    }

    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimeout);

        if (searchController) {
            searchController.abort();
        }

        const term = searchInput.value.trim();

        if (term.length < 2) {
            resultsContainer.replaceChildren();
            resultsContainer.classList.add('hidden');
            return;
        }

        searchTimeout = setTimeout(async () => {
            searchController = new AbortController();

            showMessage('Searching patients...');

            try {
                const url = new URL(searchUrl, window.location.origin);
                url.searchParams.set('search', term);

                const response = await fetch(url, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: searchController.signal
                });

                if (!response.ok) {
                    throw new Error('Unable to search patients.');
                }

                const result = await response.json();

                renderPatients(result.data);
            } catch (error) {
                if (error.name !== 'AbortError') {
                    showMessage(error.message);
                }
            }
        }, 300);
    });

    document.getElementById('clear-selected-patient')
        .addEventListener('click', clearSelection);

    function openModal() {
        createError.classList.add('hidden');
        createError.replaceChildren();
        modal.classList.remove('hidden');

        document.getElementById('new-patient-name').focus();
    }

    function closeModal() {
        modal.classList.add('hidden');
    }

    document.getElementById('open-patient-modal')
        .addEventListener('click', openModal);

    document.getElementById('close-patient-modal')
        .addEventListener('click', closeModal);

    document.getElementById('cancel-patient-modal')
        .addEventListener('click', closeModal);

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    createForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        createError.classList.add('hidden');
        createError.replaceChildren();

        saveButton.disabled = true;
        saveButton.setAttribute('aria-busy', 'true');
        saveButton.querySelector('[data-label]').textContent = 'Saving...';
        saveButton.querySelector('[data-spinner]').classList.remove('hidden');

        const payload = Object.fromEntries(
            new FormData(createForm).entries()
        );

        Object.keys(payload).forEach((key) => {
            if (payload[key] === '') {
                delete payload[key];
            }
        });

        try {
            const response = await fetch(createUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json();

            if (!response.ok) {
                if (response.status === 422 && result.errors) {
                    const messages = Object.values(result.errors).flat();

                    messages.forEach((message) => {
                        const item = document.createElement('p');
                        item.textContent = message;
                        createError.appendChild(item);
                    });
                } else {
                    const item = document.createElement('p');
                    item.textContent = result.message || 'Unable to create patient.';
                    createError.appendChild(item);
                }

                createError.classList.remove('hidden');
                return;
            }

            selectPatient(result.data);
            createForm.reset();
            closeModal();

        } catch (error) {
            const item = document.createElement('p');
            item.textContent = 'An unexpected error occurred. Please try again.';
            createError.appendChild(item);
            createError.classList.remove('hidden');

        } finally {
            saveButton.disabled = false;
            saveButton.setAttribute('aria-busy', 'false');
            saveButton.querySelector('[data-label]').textContent = 'Save Patient';
            saveButton.querySelector('[data-spinner]').classList.add('hidden');
        }
    });
});
</script>
