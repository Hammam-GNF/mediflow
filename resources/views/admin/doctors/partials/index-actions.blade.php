<div class="flex items-center gap-2 whitespace-nowrap">
    @can('sync', $doctor)
        <form
            method="POST"
            action="{{ route('admin.doctors.sync-satusehat', $doctor) }}"
        >
            @csrf

            <button
                type="submit"
                class="inline-flex items-center justify-center rounded-lg border border-violet-300 bg-white px-3 py-2 text-xs font-medium text-violet-700 transition hover:bg-violet-50"
            >
                Sync
            </button>
        </form>
    @endcan

    @can('update', $doctor)
        <a
            href="{{ route('admin.doctors.edit', $doctor) }}"
            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
        >
            Edit
        </a>
    @endcan

    @can('delete', $doctor)
        <button
            type="button"
            data-url="{{ route('admin.doctors.destroy', $doctor) }}"
            class="delete-doctor-btn inline-flex items-center justify-center rounded-lg border border-red-300 bg-white px-3 py-2 text-xs font-medium text-red-700 transition hover:bg-red-50"
        >
            Delete
        </button>
    @endcan
</div>
