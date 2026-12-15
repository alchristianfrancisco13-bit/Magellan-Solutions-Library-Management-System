<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $report['title'] }}</title>
    <style>
        @page {
            margin: 24px 28px 34px 28px;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #0f172a;
            margin: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #0b1b33;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table td {
            vertical-align: middle;
            padding-bottom: 10px;
        }
        .logo {
            height: 34px;
            width: auto;
        }
        .brand-subtitle {
            font-size: 9px;
            color: #0284c7;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-top: 3px;
        }
        .report-title {
            font-size: 17px;
            font-weight: bold;
            color: #0b1b33;
            text-align: right;
            margin: 0;
        }
        .report-meta {
            font-size: 9px;
            color: #475569;
            text-align: right;
            margin-top: 3px;
        }
        .filter-bar {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 10px;
            margin-bottom: 12px;
            font-size: 9px;
            color: #334155;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 14px -8px;
        }
        .kpi-card {
            width: 25%;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 8px 10px;
        }
        .kpi-label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #64748b;
            font-weight: bold;
        }
        .kpi-value {
            font-size: 15px;
            font-weight: bold;
            color: #0b1b33;
            margin-top: 3px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table thead {
            display: table-header-group;
        }
        .data-table th {
            background-color: #0b1b33;
            color: #ffffff;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-align: left;
            padding: 7px 8px;
            border: 1px solid #0b1b33;
        }
        .data-table td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            font-size: 9px;
            color: #1e293b;
            vertical-align: top;
        }
        .data-table tr {
            page-break-inside: avoid;
        }
        .data-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .empty-row {
            text-align: center;
            color: #64748b;
            padding: 18px 8px !important;
        }
        .footer {
            margin-top: 14px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 8px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="Magellan Solutions" class="logo">
                @else
                    <strong style="font-size: 14px; color: #0b1b33;">Magellan Solutions</strong>
                @endif
                <div class="brand-subtitle">Library Management System · Official Admin Report</div>
            </td>
            <td>
                <div class="report-title">{{ $report['title'] }}</div>
                <div class="report-meta">
                    Generated {{ $generatedAt }} by {{ $generatedBy }}
                </div>
            </td>
        </tr>
    </table>

    <div class="filter-bar">
        <strong>Filters:</strong>
        Type: {{ ucfirst($report['type']) }}
        &nbsp;|&nbsp;
        Status: {{ $report['filters']['status'] !== '' ? ucfirst(str_replace('_', ' ', $report['filters']['status'])) : 'All' }}
        @if ($report['filters']['from_date'] !== '' || $report['filters']['to_date'] !== '')
            &nbsp;|&nbsp;
            Date Range: {{ $report['filters']['from_date'] ?: 'Any' }} to {{ $report['filters']['to_date'] ?: 'Any' }}
        @endif
    </div>

    <table class="kpi-table">
        <tr>
            @foreach ($report['metrics'] as $metric)
                <td class="kpi-card">
                    <div class="kpi-label">{{ $metric['label'] }}</div>
                    <div class="kpi-value">{{ $metric['value'] }}</div>
                </td>
            @endforeach
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                @foreach ($report['columns'] as $column)
                    <th>{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    @foreach ($row['cells'] as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($report['columns']) }}" class="empty-row">
                        No records matched the selected report filters.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Magellan Solutions Library Management System · {{ $report['subtitle'] }}
    </div>
</body>
</html>
