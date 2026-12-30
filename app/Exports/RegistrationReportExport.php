<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class RegistrationReportExport implements
    FromCollection,
    WithHeadings,
    ShouldAutoSize
{
    public function __construct(
        private readonly Collection $registrations
    ) {}

    public function collection(): Collection
    {
        return $this->registrations->map(function ($registration) {
            return [
                'registration_number' => $registration->registration_number,
                'patient' => $registration->patient?->name ?? '-',
                'doctor' => $registration->doctor?->user?->name ?? '-',
                'polyclinic' => $registration->polyclinic?->name ?? '-',
                'registration_date' => $registration->registration_date
                    ?->format('d-m-Y H:i') ?? '-',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Registration No',
            'Patient',
            'Doctor',
            'Polyclinic',
            'Registration Date',
        ];
    }
}
