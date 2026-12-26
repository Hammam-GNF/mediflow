<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Edit Doctor
            </h2>

            <p class="text-sm text-slate-500">
                Update doctor information, polyclinic and status.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-6 lg:px-8">

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">

                <form
                    method="POST"
                    action="{{ route('admin.doctors.update', $doctor) }}"
                    x-data="{ submitting: false }"
                    @submit="if (submitting) { $event.preventDefault(); } else { submitting = true; }"
                    @pageshow.window="submitting = false"
                >
                    @csrf
                    @method('PUT')

                    <div class="mb-4">
                        <x-input-label
                            for="doctor_account"
                            value="Doctor Account"
                        />

                        <x-text-input
                            id="doctor_account"
                            type="text"
                            class="mt-1 block w-full bg-slate-100"
                            :value="$doctor->user->name . ' (' . $doctor->user->email . ')'"
                            readonly
                        />
                    </div>

                    <div class="mb-4">
                        <x-input-label
                            for="polyclinic_id"
                            value="Polyclinic"
                        />

                        <select
                            id="polyclinic_id"
                            name="polyclinic_id"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            required
                        >
                            <option value="">
                                Select Polyclinic
                            </option>

                            @foreach ($polyclinics as $polyclinic)
                                <option
                                    value="{{ $polyclinic->id }}"
                                    @selected(old('polyclinic_id', $doctor->polyclinic_id) == $polyclinic->id)
                                >
                                    {{ $polyclinic->name }}

                                    @if (! $polyclinic->is_active)
                                        (Inactive)
                                    @endif
                                </option>
                            @endforeach
                        </select>

                        <x-input-error
                            :messages="$errors->get('polyclinic_id')"
                            class="mt-2"
                        />
                    </div>

                    <div class="mb-4">
                        <x-input-label
                            for="doctor_code"
                            value="Doctor Code"
                        />

                        <x-text-input
                            id="doctor_code"
                            type="text"
                            class="mt-1 block w-full bg-slate-100"
                            :value="$doctor->doctor_code"
                            readonly
                        />

                        <p class="mt-1 text-xs text-slate-500">
                            Doctor code cannot be changed.
                        </p>
                    </div>

                    <div class="mb-4">
                        <x-input-label
                            for="nik"
                            value="NIK"
                        />

                        <x-text-input
                            id="nik"
                            name="nik"
                            type="text"
                            inputmode="numeric"
                            maxlength="16"
                            pattern="[0-9]{16}"
                            title="NIK must contain exactly 16 digits."
                            oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                            class="mt-1 block w-full"
                            :value="old('nik', $doctor->nik)"
                            placeholder="Enter 16-digit NIK"
                        />

                        <p class="mt-1 text-xs text-slate-500">
                            Optional. If provided, NIK must contain exactly 16 digits.
                        </p>

                        <x-input-error
                            :messages="$errors->get('nik')"
                            class="mt-2"
                        />
                    </div>

                    <div class="mb-4">
                        <x-input-label
                            for="sip_number"
                            value="SIP Number"
                        />

                        <x-text-input
                            id="sip_number"
                            name="sip_number"
                            type="text"
                            maxlength="255"
                            class="mt-1 block w-full"
                            :value="old('sip_number', $doctor->sip_number)"
                            placeholder="Enter SIP number"
                        />

                        <x-input-error
                            :messages="$errors->get('sip_number')"
                            class="mt-2"
                        />
                    </div>

                    <div class="mb-4">
                        <x-input-label
                            for="phone"
                            value="Phone"
                        />

                        <x-text-input
                            id="phone"
                            name="phone"
                            type="tel"
                            inputmode="tel"
                            maxlength="16"
                            pattern="\+?[0-9]{8,15}"
                            title="Enter 8 to 15 digits, optionally starting with +."
                            class="mt-1 block w-full"
                            :value="old('phone', $doctor->phone)"
                            placeholder="Enter phone number"
                        />

                        <p class="mt-1 text-xs text-slate-500">
                            Optional. Enter 8 to 15 digits, with an optional + prefix.
                        </p>

                        <x-input-error
                            :messages="$errors->get('phone')"
                            class="mt-2"
                        />
                    </div>

                    <div class="mb-4">
                        <x-input-label
                            for="address"
                            value="Address"
                        />

                        <textarea
                            id="address"
                            name="address"
                            rows="4"
                            placeholder="Enter doctor address"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >{{ old('address', $doctor->address) }}</textarea>

                        <x-input-error
                            :messages="$errors->get('address')"
                            class="mt-2"
                        />
                    </div>

                    <div class="mb-6">
                        <x-input-label
                            for="is_active"
                            value="Status"
                        />

                        <select
                            id="is_active"
                            name="is_active"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            required
                        >
                            <option
                                value="1"
                                @selected(old('is_active', (int) $doctor->is_active) == 1)
                            >
                                Active
                            </option>

                            <option
                                value="0"
                                @selected(old('is_active', (int) $doctor->is_active) == 0)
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
                            href="{{ route('admin.doctors.index') }}"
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
