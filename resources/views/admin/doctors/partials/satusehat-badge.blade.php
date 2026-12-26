@if ($doctor->satusehat_practitioner_id)
    <span class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">
        Synced
    </span>
@else
    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
        Not Synced
    </span>
@endif
