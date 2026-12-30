<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class CashierShiftReportExport implements
    FromCollection,
    WithHeadings,
    ShouldAutoSize
{
    public function __construct(
        private readonly Collection $shifts
    ) {}

    public function collection(): Collection
    {
        return $this->shifts->map(function ($shift) {
            return [
                'cashier' => $shift->cashier?->name,
                'opened_at' => $shift->opened_at?->format('d-m-Y H:i'),
                'closed_at' => $shift->closed_at?->format('d-m-Y H:i') ?? '-',
                'opening_balance' => $shift->opening_balance,
                'revenue' => $shift->revenue,
                'expected_closing_balance' => $shift->expected_closing_balance,
                'closing_balance' => $shift->status === 'open'
                    ? null
                    : $shift->closing_balance,
                'difference_amount' => $shift->status === 'open'
                    ? null
                    : $shift->difference_amount,
                'cash_payments' => $shift->cashPaymentCount,
                'transfer_payments' => $shift->transferPaymentCount,
                'qris_payments' => $shift->qrisPaymentCount,
                'total_transactions' => $shift->transaction_count,
                'status' => strtoupper($shift->status),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Cashier',
            'Opened At',
            'Closed At',
            'Opening Balance',
            'Revenue',
            'Expected Closing Balance',
            'Actual Closing Balance',
            'Difference',
            'Cash Payments',
            'Transfer Payments',
            'QRIS Payments',
            'Total Transactions',
            'Status',
        ];
    }
}
