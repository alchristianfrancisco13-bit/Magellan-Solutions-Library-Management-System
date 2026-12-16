<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fine Payment Receipt {{ $borrowing->fine_receipt_number }}</title>
    <style>
        @page {
            margin: 32px;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #0f172a;
            margin: 0;
        }
        .card {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 24px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #0b1b33;
            margin-bottom: 18px;
        }
        .header-table td {
            padding-bottom: 12px;
            vertical-align: middle;
        }
        .logo {
            height: 36px;
            width: auto;
        }
        .title {
            font-size: 18px;
            font-weight: bold;
            color: #0b1b33;
            text-align: right;
        }
        .subtitle {
            font-size: 10px;
            color: #475569;
            text-align: right;
            margin-top: 3px;
        }
        .badge {
            display: inline-block;
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: bold;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }
        .details-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        .label {
            width: 34%;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
        }
        .value {
            color: #0f172a;
        }
        .amount-box {
            margin-top: 18px;
            padding: 14px 16px;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }
        .amount-table {
            width: 100%;
            border-collapse: collapse;
        }
        .amount-value {
            text-align: right;
            font-size: 20px;
            font-weight: bold;
            color: #0b1b33;
        }
        .footer {
            margin-top: 24px;
            padding-top: 12px;
            border-top: 1px dashed #cbd5e1;
            font-size: 9px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="card">
        <table class="header-table">
            <tr>
                <td>
                    @if ($logoDataUri)
                        <img src="{{ $logoDataUri }}" alt="Magellan Solutions" class="logo">
                    @else
                        <strong style="font-size: 15px; color: #0b1b33;">Magellan Solutions</strong>
                    @endif
                    <div style="font-size: 9px; color: #0284c7; font-weight: bold; margin-top: 4px;">
                        LIBRARY MANAGEMENT SYSTEM
                    </div>
                </td>
                <td>
                    <div class="title">OFFICIAL FINE RECEIPT</div>
                    <div class="subtitle">Receipt #{{ $borrowing->fine_receipt_number }}</div>
                    <div style="text-align: right; margin-top: 6px;">
                        <span class="badge">PAID</span>
                    </div>
                </td>
            </tr>
        </table>

        <table class="details-table">
            <tr>
                <td class="label">Member Name</td>
                <td class="value"><strong>{{ $borrowing->member?->name ?? $borrowing->member_name }}</strong> ({{ $borrowing->member?->member_code }})</td>
            </tr>
            <tr>
                <td class="label">Book Title</td>
                <td class="value">{{ $borrowing->book?->title ?? $borrowing->book_title }}</td>
            </tr>
            <tr>
                <td class="label">ISBN</td>
                <td class="value">{{ $borrowing->book?->isbn ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Borrowed / Due Dates</td>
                <td class="value">{{ $borrowing->borrowed_at->toDateString() }} &rarr; {{ $borrowing->due_at->toDateString() }}</td>
            </tr>
            <tr>
                <td class="label">Returned Date</td>
                <td class="value">{{ $borrowing->returned_at?->toDateString() ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Payment Method</td>
                <td class="value">{{ $borrowing->fine_payment_method ?? 'Cash' }}</td>
            </tr>
            @if ($borrowing->fine_payment_reference)
                <tr>
                    <td class="label">Payment Reference</td>
                    <td class="value">{{ $borrowing->fine_payment_reference }}</td>
                </tr>
            @endif
            <tr>
                <td class="label">Paid Timestamp</td>
                <td class="value">{{ $borrowing->fine_paid_at?->format('M d, Y h:i A') }}</td>
            </tr>
            <tr>
                <td class="label">Recorded By</td>
                <td class="value">{{ $borrowing->fineRecordedBy?->name ?? 'Library Administrator' }}</td>
            </tr>
        </table>

        <div class="amount-box">
            <table class="amount-table">
                <tr>
                    <td style="font-size: 11px; font-weight: bold; text-transform: uppercase; color: #475569;">
                        Total Fine Settled
                    </td>
                    <td class="amount-value">
                        {{ $currencySymbol }}{{ number_format((float) $borrowing->fine_amount, 2) }}
                    </td>
                </tr>
            </table>
        </div>

        <div class="footer">
            This receipt confirms full settlement of the library overdue penalty for the referenced borrowing record.<br>
            Magellan Solutions Library Management System · Generated {{ now()->format('M d, Y h:i A') }}
        </div>
    </div>
</body>
</html>
