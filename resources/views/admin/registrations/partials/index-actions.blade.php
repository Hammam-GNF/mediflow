<div class="flex items-center gap-2 whitespace-nowrap">
    @if (auth()->user()->hasRole('admin'))
        <a
            href="{{ route('admin.registrations.edit', $registration) }}"
            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-50"
        >
            Edit
        </a>

        <button
            type="button"
            data-url="{{ route('admin.registrations.destroy', $registration) }}"
            class="delete-registration-btn inline-flex items-center justify-center rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-medium text-red-700 transition hover:bg-red-50"
        >
            Delete
        </button>

        @if (in_array($registration->satusehat_sync_status, ['failed', 'pending']))
            <form
                method="POST"
                action="{{ route('admin.registrations.retry-satusehat', $registration) }}"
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
                    class="inline-flex items-center justify-center gap-2 rounded-lg border border-amber-200 bg-white px-3 py-2 text-xs font-medium text-amber-700 transition hover:bg-amber-50 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <svg
                        x-show="submitting"
                        style="display: none;"
                        class="h-3.5 w-3.5 animate-spin"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                    >
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                    </svg>

                    <span x-text="submitting ? 'Retrying...' : 'Retry SATUSEHAT'">
                        Retry SATUSEHAT
                    </span>
                </button>
            </form>
        @endif
    @endif
</div>
