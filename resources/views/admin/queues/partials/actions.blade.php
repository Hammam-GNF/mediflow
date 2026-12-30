<div class="flex items-center gap-2 whitespace-nowrap">
    @if ($queue->status === 'waiting')
        <button
            type="button"
            data-url="{{ route('admin.queues.call', $queue) }}"
            class="call-queue-btn inline-flex items-center justify-center rounded-lg bg-blue-600 px-3 py-2 text-xs font-medium text-white transition hover:bg-blue-700"
        >
            Call
        </button>

        <button
            type="button"
            data-url="{{ route('admin.queues.cancel', $queue) }}"
            class="cancel-queue-btn inline-flex items-center justify-center rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-medium text-red-700 transition hover:bg-red-50"
        >
            Cancel
        </button>
    @elseif ($queue->status === 'called')
        <button
            type="button"
            data-url="{{ route('admin.queues.cancel', $queue) }}"
            class="cancel-queue-btn inline-flex items-center justify-center rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-medium text-red-700 transition hover:bg-red-50"
        >
            Cancel
        </button>
    @endif
</div>
