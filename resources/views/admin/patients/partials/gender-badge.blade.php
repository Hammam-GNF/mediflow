@if ($patient->gender === 'male')
    <span class="inline-flex items-center rounded-full bg-sky-100 px-3 py-1 text-xs font-semibold text-sky-700">
        Male
    </span>
@elseif ($patient->gender === 'female')
    <span class="inline-flex items-center rounded-full bg-pink-100 px-3 py-1 text-xs font-semibold text-pink-700">
        Female
    </span>
@else
    <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">
        Unknown
    </span>
@endif
