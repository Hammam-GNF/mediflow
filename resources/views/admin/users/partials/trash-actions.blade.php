<div class="flex items-center gap-2 whitespace-nowrap">
    <button
        type="button"
        data-url="{{ route('admin.users.restore', $user) }}"
        class="restore-user-btn inline-flex items-center
            rounded-lg border border-emerald-200 bg-white
            px-3 py-2 text-xs font-medium text-emerald-700
            transition hover:bg-emerald-50"
    >
        Restore
    </button>

    <button
        type="button"
        data-url="{{ route('admin.users.force-delete', $user) }}"
        class="force-delete-btn inline-flex items-center
            rounded-lg border border-red-200 bg-white
            px-3 py-2 text-xs font-medium text-red-600
            transition hover:bg-red-50"
    >
        Force Delete
    </button>
</div>
