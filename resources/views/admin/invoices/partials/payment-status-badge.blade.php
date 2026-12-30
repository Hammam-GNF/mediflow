@if (! $invoice->payment)
    <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
        -
    </span>
@else
    @switch($invoice->payment->status)
        @case('pending')
            <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                Pending
            </span>
            @break

        @case('paid')
            <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                Paid
            </span>
            @break

        @case('failed')
            <span class="inline-flex items-center rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                Failed
            </span>
            @break

        @case('cancelled')
            <span class="inline-flex items-center rounded-full bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-700">
                Cancelled
            </span>
            @break

        @default
            <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                -
            </span>
    @endswitch
@endif
