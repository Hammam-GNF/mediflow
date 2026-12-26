<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Create Doctor
            </h2>

            <p class="text-sm text-slate-500">
                Create a doctor profile and assign an existing doctor account.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-6 lg:px-8">

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">

                <form
                    method="POST"
                    action="{{ route('admin.doctors.store') }}"
                    x-data="{ submitting: false }"
                    @submit="if (submitting) { $event.preventDefault(); } else { submitting = true; }"
                    @pageshow.window="submitting = false"
                >
                    @csrf

                    <div class="mb-4">
                        <x-input-label
                            for="user_id"
                            value="User Account"
                        />

                        @if ($users->isEmpty())
                            <div class="mt-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                                No available doctor accounts. Create a user with the doctor role first.
                            </div>
                        @endif

                        <select
                            id="user_id"
                            name="user_id"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @disabled($users->isEmpty())
                            required
                        >
                            <option value="">
                                Select Doctor Account
                            </option>

                            @foreach ($users as $user)
                                <option
                                    value="{{ $user->id }}"
                                    @selected(old('user_id') == $user->id)
                                >
                                    {{ $user->name }} ({{ $user->email }})
                                </option>
                            @endforeach
                        </select>

                        <x-input-error
                            :messages="$errors->get('user_id')"
                            class="mt-2"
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
                                    @selected(old('polyclinic_id') == $polyclinic->id)
                                >
                                    {{ $polyclinic->name }}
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
                            :value="$nextDoctorCode"
                            readonly
                        />

                        <p class="mt-1 text-xs text-slate-500">
                            The doctor code is generated automatically.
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
                            :value="old('nik')"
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
                            :value="old('sip_number')"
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
                            :value="old('phone')"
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
                        >{{ old('address') }}</textarea>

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
                                @selected(old('is_active', '1') == '1')
                            >
                                Active
                            </option>

                            <option
                                value="0"
                                @selected(old('is_active', '1') == '0')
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
                            :disabled="submitting || {{ $users->isEmpty() ? 'true' : 'false' }}"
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

                            <span x-text="submitting ? 'Creating doctor...' : 'Create Doctor'">
                                Create Doctor
                            </span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>
