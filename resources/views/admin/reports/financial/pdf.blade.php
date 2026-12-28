<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Financial Report</title>

    <style>
        body {
            font-family: sans-serif;
            font-size: 11px;
        }

        h2 {
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #000;
            padding: 7px;
        }

        th {
            background: #eee;
        }

        .summary {
            margin-top: 20px;
            line-height: 1.8;
        }

        .right {
            text-align: right;
        }
    </style>
</head>

<body>
    <h2>MediFlow Financial Report</h2>

    <p>
        Period:
        {{ $startDate ?? 'Beginning' }}
        -
        {{ $endDate ?? 'Present' }}
    </p>

    <div class="summary">
        <p>
            Gross Receipts:
            <strong>Rp {{ number_format($grossReceipts, 0, ',', '.') }}</strong>
        </p>

        <p>
            Total Refunds:
            <strong>Rp {{ number_format($totalRefunds, 0, ',', '.') }}</strong>
        </p>

        <p>
            Net Revenue:
            <strong>Rp {{ number_format($netRevenue, 0, ',', '.') }}</strong>
        </p>

        <p>
            Successful Transactions: {{ $totalTransactions }}
        </p>

        <p>
            Refund Transactions: {{ $totalRefundTransactions }}
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Payment No</th>
                <th>Patient</th>
                <th>Type</th>
                <th>Method</th>
                <th>Amount</th>
                <th>Date</th>
                <th>Shift</th>
            </tr>
        </thead>

        <tbody>
            @forelse($events as $event)
                @php
                    $payment = $event['payment'];
                @endphp

                <tr>
                    <td>{{ $payment->payment_number }}</td>
                    <td>
                        {{ $payment->invoice?->registration?->patient?->name ?? '-' }}
                    </td>
                    <td>{{ strtoupper($event['type']) }}</td>
                    <td>{{ strtoupper($payment->payment_method) }}</td>
                    <td class="right">
                        {{ $event['type'] === 'refund' ? '-' : '+' }}
                        Rp {{ number_format($event['amount'], 0, ',', '.') }}
                    </td>
                    <td>
                        {{ $event['event_at']?->format('d-m-Y H:i') ?? '-' }}
                    </td>
                    <td>{{ $payment->cashier_shift_id ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center;">
                        No data available.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
