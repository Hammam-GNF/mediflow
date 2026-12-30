@if ($queue->status === 'called')
    <form
        action="{{ route('doctor.examinations.start', $queue) }}"
        method="POST"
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
        @method('PATCH')

        <button
            type="submit"
            x-bind:disabled="submitting"
            x-bind:aria-busy="submitting"
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-3 py-2 text-xs font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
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

            <span x-text="submitting ? 'Starting...' : 'Start Examination'">
                Start Examination
            </span>
        </button>
    </form>
@else
    <a
        href="{{ route('doctor.examinations.create', $queue) }}"
        class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-3 py-2 text-xs font-medium text-white transition hover:bg-blue-700"
    >
        Open Examination
    </a>
@endif
