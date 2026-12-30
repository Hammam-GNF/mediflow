<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class FinancialReportExport implements
    FromCollection,
    WithHeadings,
    ShouldAutoSize
{
    public function __construct(
        private readonly Collection $events
    ) {}

    public function collection(): Collection
    {
        return $this->events->map(function ($event) {
            $payment = $event['payment'];
            $isRefund = $event['type'] === 'refund';

            return [
                'payment_number' => $payment->payment_number,
                'patient' => $payment->invoice?->registration?->patient?->name ?? '-',
                'type' => strtoupper($event['type']),
                'method' => strtoupper($payment->payment_method),
                'amount' => $isRefund
                    ? -abs($event['amount'])
                    : abs($event['amount']),
                'date' => $event['event_at']?->format('d-m-Y H:i'),
                'shift' => $payment->cashier_shift_id ?? '-',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Payment No',
            'Patient',
            'Type',
            'Method',
            'Amount (IDR)',
            'Date',
            'Shift',
        ];
    }
}
