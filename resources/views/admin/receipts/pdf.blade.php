<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">

    <title>Payment Receipt - {{ $payment->payment_number }}</title>

    <style>
        body {
            font-family: sans-serif;
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th,
        table td {
            border: 1px solid #000;
            padding: 8px;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .mb {
            margin-bottom: 20px;
        }

        .refund {
            border: 1px solid #d97706;
            padding: 10px;
            margin-top: 15px;
        }
    </style>
</head>

<body>

    <h2 class="text-center">
        MediFlow Clinic
    </h2>

    <h3 class="text-center">
        Payment Receipt
    </h3>

    <hr>

    <div class="mb">
        <p>
            Receipt Number :
            {{ $payment->payment_number }}
        </p>

        <p>
            Invoice Number :
            {{ $invoice->invoice_number }}
        </p>

        <p>
            Shift :
            {{ $payment->cashierShift?->opened_at?->format('d-m-Y H:i') ?? '-' }}
        </p>

        <p>
            Cashier :
            {{ $payment->cashier?->name ?? '-' }}
        </p>

        <p>
            Paid At :
            {{ $payment->paid_at?->format('d-m-Y H:i') ?? '-' }}
        </p>
    </div>

    <div class="mb">
        <p>
            Patient :
            {{ $invoice->registration->patient->name }}
        </p>

        <p>
            MRN :
            {{ $invoice->registration->patient->medical_record_number }}
        </p>

        <p>
            Registration :
            {{ $invoice->registration->registration_number }}
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Subtotal</th>
            </tr>
        </thead>

        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $item->item_name }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>Rp {{ number_format($item->unit_price) }}</td>
                    <td>Rp {{ number_format($item->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <br>

    <div class="text-right">
        <p>
            Subtotal :
            Rp {{ number_format($invoice->subtotal_amount) }}
        </p>

        <p>
            Discount :
            Rp {{ number_format($invoice->discount_amount) }}
        </p>

        <p>
            Tax :
            Rp {{ number_format($invoice->tax_amount) }}
        </p>
    </div>

    <h3 class="text-right">
        Grand Total :
        Rp {{ number_format($invoice->total_amount) }}
    </h3>

    <hr>

    <p>
        Payment Number :
        {{ $payment->payment_number }}
    </p>

    <p>
        Payment Amount :
        Rp {{ number_format($payment->amount) }}
    </p>

    <p>
        Payment Method :
        {{ strtoupper($payment->payment_method) }}
    </p>

    <p>
        Payment Status :
        <strong>
            {{ $payment->isRefunded() ? 'Refunded' : ucfirst($payment->status) }}
        </strong>
    </p>

    @if($payment->payment_reference)
        <p>
            Payment Reference :
            {{ $payment->payment_reference }}
        </p>
    @endif

    @if($payment->confirmer)
        <p>
            Confirmed By :
            {{ $payment->confirmer->name }}
        </p>

        <p>
            Confirmed At :
            {{ $payment->confirmed_at?->format('d-m-Y H:i') }}
        </p>
    @endif

    @if($payment->isRefunded())
        <div class="refund">
            <h3>REFUNDED</h3>

            <p>
                Refunded At :
                {{ $payment->refunded_at?->format('d-m-Y H:i') }}
            </p>

            <p>
                Refunded By :
                {{ $payment->refunder?->name ?? '-' }}
            </p>

            <p>
                Refund Amount :
                Rp {{ number_format($payment->refunded_amount ?? $payment->amount) }}
            </p>

            <p>
                Reason :
                {{ $payment->refund_reason ?? '-' }}
            </p>
        </div>
    @endif

    @if($payment->notes)
        <p>
            Notes :
            {{ $payment->notes }}
        </p>
    @endif

</body>
</html>
