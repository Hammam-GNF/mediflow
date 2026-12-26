<div class="flex items-center gap-2 whitespace-nowrap">
    <a
        href="{{ route('admin.polyclinics.edit', $polyclinic) }}"
        class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
    >
        Edit
    </a>

    <button
        type="button"
        data-url="{{ route('admin.polyclinics.destroy', $polyclinic) }}"
        class="delete-polyclinic-btn inline-flex items-center rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-medium text-red-600 transition hover:bg-red-50"
    >
        Delete
    </button>
</div>
