@switch($invoice->status)
    @case('unpaid')
        <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
            Unpaid
        </span>
        @break

    @case('paid')
        <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
            Paid
        </span>
        @break

    @case('cancelled')
        <span class="inline-flex items-center rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
            Cancelled
        </span>
        @break

    @case('refunded')
        <span class="inline-flex items-center rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold text-orange-700">
            Refunded
        </span>
        @break

    @default
        <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
            -
        </span>
@endswitch
