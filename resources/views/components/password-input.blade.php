@props([
    'id',
    'name',
    'placeholder' => 'Enter password',
    'autocomplete' => 'new-password',
])

<div x-data="{ visible: false }" class="relative mt-1">
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="password"
        x-bind:type="visible ? 'text' : 'password'"
        placeholder="{{ $placeholder }}"
        autocomplete="{{ $autocomplete }}"
        {{ $attributes->merge([
            'class' => 'block w-full rounded-md border-gray-300 shadow-sm
                focus:border-blue-500 focus:ring-blue-500 pr-12'
        ]) }}
    />

    <button
        type="button"
        @click="visible = !visible"
        :aria-label="visible ? 'Hide password' : 'Show password'"
        :aria-pressed="visible"
        class="absolute inset-y-0 right-0 flex items-center
            px-3 text-slate-500 transition hover:text-slate-700"
    >
        <svg
            x-show="!visible"
            xmlns="http://www.w3.org/2000/svg"
            class="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="1.5"
            aria-hidden="true"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7Z"
            />
            <circle cx="12" cy="12" r="3" />
        </svg>

        <svg
            x-show="visible"
            x-cloak
            xmlns="http://www.w3.org/2000/svg"
            class="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="1.5"
            aria-hidden="true"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="m3 3 18 18M10.6 5.1A10 10 0 0 1 12 5c6 0 9.5 7 9.5 7a17 17 0 0 1-3.2 4.1M6.2 6.2A18 18 0 0 0 2.5 12s3.5 7 9.5 7a10 10 0 0 0 4.1-.9M9.9 9.9a3 3 0 0 0 4.2 4.2"
            />
        </svg>
    </button>
</div>
