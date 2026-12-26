<div>
    <div class="mb-4">
        <x-input-label
            for="medical_record_number"
            value="Medical Record Number"
        />

        <x-text-input
            id="medical_record_number"
            type="text"
            class="mt-1 block w-full bg-slate-100"
            :value="$medicalRecordNumber"
            readonly
        />

        <p class="mt-1 text-xs text-slate-500">
            @if (isset($patient))
                Medical record number cannot be changed.
            @else
                The final medical record number will be assigned
                automatically when the patient is saved.
            @endif
        </p>
    </div>

    <div class="mb-4">
        <x-input-label
            for="name"
            value="Name"
        />

        <x-text-input
            id="name"
            name="name"
            type="text"
            class="mt-1 block w-full"
            :value="old('name', $patient->name ?? '')"
            placeholder="Enter patient name"
            required
        />

        <x-input-error
            :messages="$errors->get('name')"
            class="mt-2"
        />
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
            class="mt-1 block w-full"
            :value="old('nik', $patient->nik ?? '')"
            placeholder="Enter 16-digit NIK"
            oninput="this.value = this.value.replace(/[^0-9]/g, '')"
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
            for="gender"
            value="Gender"
        />

        <select
            id="gender"
            name="gender"
            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
        >
            <option value="">
                Select Gender
            </option>

            <option
                value="male"
                @selected(old('gender', $patient->gender ?? '') === 'male')
            >
                Male
            </option>

            <option
                value="female"
                @selected(old('gender', $patient->gender ?? '') === 'female')
            >
                Female
            </option>
        </select>

        <x-input-error
            :messages="$errors->get('gender')"
            class="mt-2"
        />
    </div>

    <div class="mb-4">
        <x-input-label
            for="birth_date"
            value="Birth Date"
        />

        <x-text-input
            id="birth_date"
            name="birth_date"
            type="date"
            class="mt-1 block w-full"
            :value="old('birth_date', isset($patient) ? optional($patient->birth_date)->format('Y-m-d') : '')"
        />

        <x-input-error
            :messages="$errors->get('birth_date')"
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
            class="mt-1 block w-full"
            :value="old('phone', $patient->phone ?? '')"
            placeholder="Enter phone number"
        />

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
            placeholder="Enter patient address"
            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
        >{{ old('address', $patient->address ?? '') }}</textarea>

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
                @selected((string) old('is_active', $patient->is_active ?? 1) === '1')
            >
                Active
            </option>

            <option
                value="0"
                @selected((string) old('is_active', $patient->is_active ?? 1) === '0')
            >
                Inactive
            </option>
        </select>

        <x-input-error
            :messages="$errors->get('is_active')"
            class="mt-2"
        />
    </div>
</div>
