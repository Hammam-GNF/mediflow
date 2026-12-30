<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-xl font-semibold text-slate-800">
                {{ $title }} - Excel Preview
            </h2>

            <p class="text-sm text-slate-500">
                Review report data before downloading the Excel file.
            </p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Actions --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-slate-800">
                            Export Report
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Download the report in Excel format after reviewing the data.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a
                            href="{{ $backUrl }}"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Back to {{ $title }}
                        </a>

                        <a
                            href="{{ $downloadUrl }}"
                            class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700"
                        >
                            Download Excel
                        </a>
                    </div>
                </div>
            </section>

            {{-- Summary --}}
            @if (!empty($summary))
                <section class="space-y-3">
                    <div>
                        <h3 class="text-base font-semibold text-slate-800">
                            Report Summary
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Overview of the report based on the selected filters.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($summary as $label => $value)
                            @php
                                $isCurrency = preg_match(
                                    '/revenue|receipt|refund|amount|balance|sales|cash|difference|payment/i',
                                    $label
                                );
                            @endphp

                            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                                <p class="text-sm font-medium text-slate-500">
                                    {{ $label }}
                                </p>

                                <p class="mt-2 text-xl font-semibold text-slate-800">
                                    @if ($isCurrency)
                                        Rp {{ number_format($value, 0, ',', '.') }}
                                    @else
                                        {{ number_format($value, 0, ',', '.') }}
                                    @endif
                                </p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Report Data --}}
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-slate-800">
                                {{ $title }}
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                Data included in the Excel export.
                            </p>
                        </div>

                        <span class="text-sm font-medium text-slate-600">
                            {{ number_format($rows->count(), 0, ',', '.') }} records
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                @foreach ($headings as $heading)
                                    <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        {{ $heading }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse ($rows as $row)
                                <tr class="transition hover:bg-slate-50">
                                    @foreach ($row as $value)
                                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                            {{ $value ?? '-' }}
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td
                                        colspan="{{ max(count($headings), 1) }}"
                                        class="px-4 py-10 text-center text-sm text-slate-500"
                                    >
                                        No records available for this report.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </div>
</x-app-layout>
