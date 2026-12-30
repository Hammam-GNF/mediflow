<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold text-slate-800">
                Medical Record Detail
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                View patient examination details and medical history.
            </p>
        </div>
    </x-slot>

    <div class="bg-slate-50 py-6">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">

            @php
                $primaryDiagnosis = $medicalRecord->icd10Codes
                    ->firstWhere('pivot.diagnosis_type', 'primary');

                $secondaryDiagnoses = $medicalRecord->icd10Codes
                    ->where('pivot.diagnosis_type', 'secondary');
            @endphp

            {{-- Patient Information --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-base font-semibold text-slate-800">
                    Patient Information
                </h3>

                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Patient Name</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ $medicalRecord->registration->patient->name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-slate-500">Medical Record Number</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ $medicalRecord->registration->patient->medical_record_number }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Visit Information --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-base font-semibold text-slate-800">
                    Visit Information
                </h3>

                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Doctor</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ $medicalRecord->registration->doctor->name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-slate-500">Examination Date</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ $medicalRecord->examined_at?->format('d M Y H:i') ?? '-' }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Vital Signs --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-base font-semibold text-slate-800">
                    Vital Signs
                </h3>

                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Height</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ $medicalRecord->height !== null ? $medicalRecord->height . ' cm' : '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-slate-500">Weight</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ $medicalRecord->weight !== null ? $medicalRecord->weight . ' kg' : '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-slate-500">Blood Pressure</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ $medicalRecord->blood_pressure ?: '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-slate-500">Heart Rate</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ $medicalRecord->heart_rate !== null ? $medicalRecord->heart_rate : '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-slate-500">Temperature</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ $medicalRecord->body_temperature !== null ? $medicalRecord->body_temperature . ' °C' : '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-slate-500">Respiratory Rate</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ $medicalRecord->respiratory_rate !== null ? $medicalRecord->respiratory_rate : '-' }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Diagnosis --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-base font-semibold text-slate-800">
                    Diagnosis
                </h3>

                <div class="mt-4 space-y-5">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Chief Complaint</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-800">
                            {{ $medicalRecord->chief_complaint ?: '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-slate-500">Clinical Diagnosis</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-800">
                            {{ $medicalRecord->diagnosis ?: '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-slate-500">Primary ICD-10</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            @if($primaryDiagnosis)
                                {{ $primaryDiagnosis->code }} - {{ $primaryDiagnosis->name }}
                            @else
                                -
                            @endif
                        </p>
                    </div>

                    @if($secondaryDiagnoses->isNotEmpty())
                        <div>
                            <p class="text-sm font-medium text-slate-500">Secondary ICD-10</p>
                            <ul class="mt-2 space-y-2">
                                @foreach($secondaryDiagnoses as $diagnosis)
                                    <li class="text-sm text-slate-800">
                                        {{ $diagnosis->code }} - {{ $diagnosis->name }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Prescription --}}
            @if($medicalRecord->prescription)
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-base font-semibold text-slate-800">
                        Prescription
                    </h3>

                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-[750px] w-full text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Medication</th>
                                    <th class="px-4 py-3 text-center font-semibold">Qty</th>
                                    <th class="px-4 py-3 font-semibold">Dosage</th>
                                    <th class="px-4 py-3 font-semibold">Frequency</th>
                                    <th class="px-4 py-3 font-semibold">Duration</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @forelse($medicalRecord->prescription->items as $item)
                                    <tr class="text-slate-700">
                                        <td class="px-4 py-3 font-medium">
                                            {{ $item->medication->name }}
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            {{ $item->quantity }}
                                        </td>
                                        <td class="px-4 py-3">
                                            {{ $item->dosage }}
                                        </td>
                                        <td class="px-4 py-3">
                                            {{ $item->frequency }}
                                        </td>
                                        <td class="px-4 py-3">
                                            {{ $item->duration }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">
                                            No prescription items available.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            {{-- Examination Notes --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-base font-semibold text-slate-800">
                    Examination Notes
                </h3>

                <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-700">
                    {{ $medicalRecord->examination_notes ?: '-' }}
                </p>
            </section>

            <div>
                <a
                    href="{{ route('doctor.medical-records.index') }}"
                    class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                    Back to Medical Records
                </a>
            </div>

        </div>
    </div>
</x-app-layout>
