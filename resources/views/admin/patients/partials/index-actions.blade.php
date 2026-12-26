<div class="flex items-center gap-2 whitespace-nowrap">
    @can('syncSatusehat', $patient)
        <form
            method="POST"
            action="{{ route('admin.patients.sync-satusehat', $patient) }}"
        >
            @csrf

            <button
                type="submit"
                class="inline-flex items-center justify-center rounded-lg bg-violet-50 px-3 py-2 text-xs font-medium text-violet-700 transition hover:bg-violet-100"
            >
                Sync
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
