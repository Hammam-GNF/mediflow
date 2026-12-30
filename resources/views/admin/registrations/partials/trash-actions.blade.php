<div class="flex items-center gap-2 whitespace-nowrap">
    <button
        type="button"
        class="restore-registration-btn inline-flex items-center justify-center rounded-lg border border-emerald-200 bg-white px-3 py-2 text-xs font-medium text-emerald-700 transition hover:bg-emerald-50"
        data-url="{{ route('admin.registrations.restore', $registration) }}"
    >
        Restore
    </button>

    <button
        type="button"
        class="force-delete-btn inline-flex items-center justify-center rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-medium text-red-700 transition hover:bg-red-50"
        data-url="{{ route('admin.registrations.force-delete', $registration) }}"
    >
        Force Delete
    </button>
</div>
