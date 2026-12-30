<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">
                Doctor Dashboard
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Overview of your clinical activities.
            </p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Summary --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ([
                    ['label' => 'Waiting Queue', 'value' => $totalWaitingQueue],
                    ['label' => 'In Progress', 'value' => $totalInProgress],
                    ['label' => 'Medical Records', 'value' => $totalMedicalRecords],
                    ['label' => 'Patients Handled', 'value' => $totalPatientsHandled],
                ] as $stat)
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">
                            {{ $stat['label'] }}
                        </p>
                        <p class="mt-3 text-3xl font-bold tracking-tight text-slate-800">
                            {{ $stat['value'] }}
                        </p>
                    </div>
                @endforeach
            </div>

            {{-- Main Content --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

                {{-- Recent Medical Records --}}
                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                    <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="font-semibold text-slate-800">
                                Recent Medical Records
                            </h3>
                            <p class="mt-1 text-sm text-slate-500">
                                Your latest completed examinations.
                            </p>
                        </div>

                        <a
                            href="{{ route('doctor.medical-records.index') }}"
                            class="text-sm font-medium text-blue-600 hover:text-blue-700"
                        >
                            View All
                        </a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[600px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3 font-semibold">MRN</th>
                                    <th class="px-5 py-3 font-semibold">Patient</th>
                                    <th class="px-5 py-3 font-semibold">Examined At</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse ($recentMedicalRecords as $record)
                                    <tr class="hover:bg-slate-50">
                                        <td class="whitespace-nowrap px-5 py-4">
                                            {{ $record->registration->patient->medical_record_number }}
                                        </td>
                                        <td class="px-5 py-4 font-medium text-slate-800">
                                            {{ $record->registration->patient->name }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-slate-500">
                                            {{ $record->examined_at->format('d-m-Y H:i') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-5 py-10 text-center text-slate-500">
                                            No medical records yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- Quick Actions --}}
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-5">
                        <h3 class="font-semibold text-slate-800">
                            Quick Actions
                        </h3>
                        <p class="mt-1 text-sm text-slate-500">
                            Access your main clinical activities.
                        </p>
                    </div>

                    <div class="space-y-3">
                        <a
                            href="{{ route('doctor.examinations.index') }}"
                            class="flex items-center justify-between rounded-lg bg-blue-600 px-4 py-3 text-sm font-medium text-white transition hover:bg-blue-700"
                        >
                            Examination Queue
                            <span aria-hidden="true">&rarr;</span>
                        </a>

                        <a
                            href="{{ route('doctor.medical-records.index') }}"
                            class="flex items-center justify-between rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Medical Record History
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
