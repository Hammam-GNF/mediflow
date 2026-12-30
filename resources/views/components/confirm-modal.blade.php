@props([
    'name',
    'title',
    'message',
    'method' => 'DELETE',
    'submitText' => 'Confirm',
    'loadingText' => 'Processing...',
])

<x-modal :name="$name" focusable>
    <form
        id="{{ $name }}-form"
        method="POST"
        class="p-6"
        x-data="{ submitting: false }"
        x-on:submit="
            if (submitting) {
                $event.preventDefault();
            } else {
                submitting = true;
                $dispatch('modal-submitting', true);
            }
        "
        x-on:pageshow.window="
            submitting = false;
            $dispatch('modal-submitting', false);
        "
    >
        @csrf
        @method($method)

        <h2 class="text-lg font-medium text-gray-900">
            {{ $title }}
        </h2>

        <p class="mt-2 text-sm text-gray-600">
            {{ $message }}
        </p>

        <div class="mt-6 flex justify-end gap-2">
            <x-secondary-button
                type="button"
                x-on:click="$dispatch('close')"
                x-bind:disabled="submitting"
                class="disabled:opacity-50 disabled:cursor-not-allowed"
            >
                Cancel
            </x-secondary-button>

            <x-danger-button
                type="submit"
                x-bind:disabled="submitting"
                x-bind:aria-busy="submitting"
                class="disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <span
                    x-show="submitting"
                    x-cloak
                    class="inline-flex items-center gap-2"
                >
                    <svg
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

                    {{ $loadingText }}
                </span>

                <span x-show="!submitting">
                    {{ $submitText }}
                </span>
            </x-danger-button>
        </div>
    </form>
</x-modal>
