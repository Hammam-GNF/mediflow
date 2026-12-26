<div class="flex items-center gap-2 whitespace-nowrap">
    <a
        href="{{ route('admin.users.edit', $user) }}"
        class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
    >
        Edit
    </a>

    <a
        href="{{ route('admin.users.change-password', $user) }}"
        class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
    >
        Password
    </a>

    @if (auth()->id() !== $user->id)
        <button
            type="button"
            data-url="{{ route('admin.users.destroy', $user) }}"
            class="delete-user-btn inline-flex items-center rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-medium text-red-600 transition hover:bg-red-50"
        >
            Delete
        </button>
    @endif
</div>
