<x-modal
    name="logout-modal"
    maxWidth="md"
    focusable
>
    <div class="p-8">

        <div class="flex justify-center">
            <div
                class="
                    flex h-16 w-16
                    items-center justify-center
                    rounded-full
                    bg-red-100
                    text-red-600
                "
            >
                <svg
                    class="h-8 w-8"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.8"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15"
                    />
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M18 15l3-3m0 0l-3-3m3 3H9"
                    />
                </svg>
            </div>
        </div>

        <div class="mt-5 text-center">
            <h2 class="text-xl font-semibold text-slate-800">
                Log Out
            </h2>

            <p class="mt-2 text-sm text-slate-500">
                Are you sure you want to log out from your account?
            </p>
        </div>

        <div class="mt-8 flex justify-center gap-3">

            <button
                type="button"
                x-on:click="$dispatch('close')"
                class="
                    rounded-xl
                    border border-slate-300
                    px-5 py-2.5
                    transition
                    hover:bg-slate-100
                "
            >
                Cancel
            </button>

            <form
                method="POST"
                action="{{ route('logout') }}"
                x-data="{ submitting: false }"
                x-on:submit="if (submitting) $event.preventDefault(); else submitting = true"
            >
                @csrf

                <button
                    type="submit"
                    :disabled="submitting"
                    class="
                        inline-flex items-center justify-center gap-2
                        rounded-xl
                        bg-red-600
                        px-5 py-2.5
                        text-white
                        transition
                        hover:bg-red-700
                        disabled:cursor-not-allowed
                        disabled:opacity-70
                    "
                >
                    <svg
                        x-show="submitting"
                        x-cloak
                        class="h-4 w-4 animate-spin"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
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

                    <span x-text="submitting ? 'Logging Out...' : 'Log Out'">
                        Log Out
                    </span>
                </button>
            </form>

        </div>

    </div>
</x-modal>
