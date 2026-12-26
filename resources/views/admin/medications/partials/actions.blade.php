<div class="flex items-center gap-2 whitespace-nowrap">
    <a
        href="{{ route('admin.medications.adjust-stock', $medication) }}"
        class="inline-flex items-center rounded-lg border border-sky-200 bg-white px-3 py-2 text-xs font-medium text-sky-700 transition hover:bg-sky-50"
    >
        Stock
    </a>

    <a
        href="{{ route('admin.medications.stock-history', $medication) }}"
        class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-50"
    >
        History
    </a>

    <a
        href="{{ route('admin.medications.edit', $medication) }}"
        class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-50"
    >
        Edit
    </a>

    <button
        type="button"
        data-url="{{ route('admin.medications.destroy', $medication) }}"
        class="toggle-medication-btn inline-flex items-center rounded-lg border bg-white px-3 py-2 text-xs font-medium transition {{ $medication->is_active ? 'border-red-200 text-red-600 hover:bg-red-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}"
    >
        {{ $medication->is_active ? 'Deactivate' : 'Activate' }}
    </button>
</div>
