<div class="flex items-center gap-2 whitespace-nowrap">
    @can('syncSatusehat', $patient)
        <form
            method="POST"
            action="{{ route('admin.patients.sync-satusehat', $patient) }}"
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

            <button
                type="submit"
                x-bind:disabled="submitting"
                x-bind:aria-busy="submitting"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-violet-50 px-3 py-2 text-xs font-medium text-violet-700 transition hover:bg-violet-100 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <svg
                    x-show="submitting"
                    x-cloak
                    class="h-3.5 w-3.5 animate-spin"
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

                <span x-text="submitting ? 'Syncing...' : 'Sync'">Sync</span>
            </button>
        </form>
    @endcan

    @can('update', $patient)
        <a
            href="{{ route('admin.patients.edit', $patient) }}"
            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
        >
            Edit
        </a>
    @endcan

    @can('delete', $patient)
        <button
            type="button"
            data-url="{{ route('admin.patients.destroy', $patient) }}"
            class="delete-patient-btn inline-flex items-center justify-center rounded-lg bg-red-50 px-3 py-2 text-xs font-medium text-red-700 transition hover:bg-red-100"
        >
            Delete
        </button>
    @endcan
</div>
