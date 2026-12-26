<div class="mb-4">
    <x-input-label for="name" value="Medication Name" />

    <x-text-input
        id="name"
        name="name"
        type="text"
        class="mt-1 block w-full"
        :value="old('name', $medication?->name)"
        placeholder="Enter medication name"
        required
    />

    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div class="mb-4">
    <x-input-label for="unit" value="Unit" />

    <x-text-input
        id="unit"
        name="unit"
        type="text"
        class="mt-1 block w-full"
        :value="old('unit', $medication?->unit)"
        placeholder="Example: Tablet, Capsule, Bottle"
        required
    />

    <x-input-error :messages="$errors->get('unit')" class="mt-2" />
</div>

<div class="mb-4">
    <x-input-label for="price" value="Price (Rp)" />

    <x-text-input
        id="price"
        name="price"
        type="number"
        min="0"
        step="1"
        class="mt-1 block w-full"
        :value="old('price', $medication?->price)"
        placeholder="Enter price"
        required
    />

    <x-input-error :messages="$errors->get('price')" class="mt-2" />
</div>

@if ($medication === null)
    <div class="mb-4">
        <x-input-label for="current_stock" value="Initial Stock" />

        <x-text-input
            id="current_stock"
            name="current_stock"
            type="number"
            min="0"
            step="1"
            class="mt-1 block w-full"
            :value="old('current_stock', 0)"
            required
        />

        <x-input-error :messages="$errors->get('current_stock')" class="mt-2" />

        <p class="mt-1 text-xs text-slate-500">
            Initial stock will be recorded in stock movement history.
        </p>
    </div>
@endif

<div class="mb-6">
    <x-input-label for="is_active" value="Status" />

    <select
        id="is_active"
        name="is_active"
        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
        required
    >
        <option value="1" @selected(old('is_active', (int) ($medication?->is_active ?? true)) == 1)>
            Active
        </option>

        <option value="0" @selected(old('is_active', (int) ($medication?->is_active ?? true)) == 0)>
            Inactive
        </option>
    </select>

    <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
</div>
