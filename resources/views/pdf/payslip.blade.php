<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payslip {{ $periodLabel }}</title>
    <style>
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #0F172A;
            margin: 0;
            padding: 24px;
            line-height: 1.4;
        }
        .header {
            border-bottom: 2px solid #0F766E;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #0F172A;
            margin: 0;
        }
        .company-address {
            font-size: 10px;
            color: #64748B;
            margin: 4px 0 0 0;
        }
        .doc-title {
            font-size: 16px;
            font-weight: bold;
            color: #0F766E;
            margin: 0;
            text-align: right;
            letter-spacing: 0.5px;
        }
        .doc-meta {
            font-size: 10px;
            color: #64748B;
            margin: 4px 0 0 0;
            text-align: right;
        }
        .status-finalized {
            color: #15803D;
            font-weight: bold;
        }
        .status-draft {
            color: #B45309;
            font-weight: bold;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            border: 1px solid #E2E8F0;
            background-color: #F8FAFC;
        }
        .info-table td {
            padding: 8px 10px;
            vertical-align: top;
            border-bottom: 1px solid #E2E8F0;
        }
        .label {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748B;
            letter-spacing: 0.4px;
            display: block;
            margin-bottom: 2px;
        }
        .value {
            font-size: 11px;
            font-weight: bold;
            color: #0F172A;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #0F172A;
            margin: 16px 0 6px 0;
            padding-bottom: 4px;
            border-bottom: 1px solid #E2E8F0;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .data-table th {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748B;
            text-align: left;
            padding: 6px 8px;
            background-color: #F8FAFC;
            border-top: 1px solid #E2E8F0;
            border-bottom: 1px solid #E2E8F0;
        }
        .data-table th.num,
        .data-table td.num {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        .data-table td {
            padding: 7px 8px;
            border-bottom: 1px solid #E2E8F0;
            color: #0F172A;
        }
        .data-table tr.total-row td {
            font-weight: bold;
            background-color: #F8FAFC;
            border-top: 1px solid #CBD5E1;
            border-bottom: 1px solid #CBD5E1;
        }
        .net-box {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            border: 1px solid #0F766E;
            background-color: #F0FDFA;
        }
        .net-box td {
            padding: 12px 14px;
        }
        .net-label {
            font-size: 11px;
            font-weight: bold;
            color: #0F766E;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .net-value {
            font-size: 16px;
            font-weight: bold;
            color: #0F172A;
            text-align: right;
        }
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #E2E8F0;
        }
        .attendance-table th {
            font-size: 9px;
            color: #64748B;
            background-color: #F8FAFC;
            padding: 6px 8px;
            border-bottom: 1px solid #E2E8F0;
            text-align: center;
        }
        .attendance-table td {
            font-size: 11px;
            font-weight: bold;
            color: #0F172A;
            padding: 7px 8px;
            text-align: center;
        }
        .note {
            font-size: 9px;
            color: #64748B;
            margin: 6px 0 0 0;
        }
        .footer {
            margin-top: 28px;
            padding-top: 10px;
            border-top: 1px solid #E2E8F0;
            font-size: 9px;
            color: #64748B;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        .muted {
            color: #64748B;
        }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 60%; vertical-align: top;">
                    <p class="company-name">{{ $companyName }}</p>
                    @if ($companyAddress !== '')
                        <p class="company-address">{{ $companyAddress }}</p>
                    @endif
                </td>
                <td style="width: 40%; vertical-align: top;">
                    <p class="doc-title">PAYSLIP</p>
                    <p class="doc-meta">
                        {{ $periodLabel }} |
                        <span class="{{ $period->status === 'finalized' ? 'status-finalized' : 'status-draft' }}">
                            {{ ucfirst((string) $period->status) }}
                        </span>
                    </p>
                </td>
            </tr>
        </table>
    </div>

    <table class="info-table">
        <tr>
            <td style="width: 50%;">
                <span class="label">Employee</span>
                <span class="value">{{ $employee?->full_name ?? '-' }}</span>
            </td>
            <td style="width: 25%;">
                <span class="label">Employee Code</span>
                <span class="value">{{ $employee?->employee_code ?? '-' }}</span>
            </td>
            <td style="width: 25%;">
                <span class="label">Pay Period</span>
                <span class="value">{{ $period->start_date->format('Y-m-d') }} to {{ $period->end_date->format('Y-m-d') }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="label">Department</span>
                <span class="value">{{ $employee?->department?->name ?? '-' }}</span>
            </td>
            <td colspan="2">
                <span class="label">Job Position</span>
                <span class="value">{{ $employee?->jobPosition?->name ?? '-' }}</span>
            </td>
        </tr>
    </table>

    <p class="section-title">Earnings</p>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 55%;">Description</th>
                <th style="width: 20%;">Source</th>
                <th class="num" style="width: 25%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Basic Salary</td>
                <td class="muted">Snapshot</td>
                <td class="num">{{ \App\Support\Money::format($payslip->basic_salary) }}</td>
            </tr>
            @foreach ($earnings as $item)
                <tr>
                    <td>{{ $item['name'] ?? '-' }}</td>
                    <td class="muted">{{ ($item['source'] ?? 'component') === 'manual' ? 'Manual' : 'Component' }}</td>
                    <td class="num">{{ \App\Support\Money::format($item['amount'] ?? 0) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="2">Total Additional Earnings</td>
                <td class="num">{{ \App\Support\Money::format($payslip->earnings_total) }}</td>
            </tr>
        </tbody>
    </table>

    <p class="section-title">Deductions</p>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 55%;">Description</th>
                <th style="width: 20%;">Source</th>
                <th class="num" style="width: 25%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @if ($deductions === [])
                <tr>
                    <td colspan="2" class="muted">No deductions recorded</td>
                    <td class="num">{{ \App\Support\Money::format(0) }}</td>
                </tr>
            @else
                @foreach ($deductions as $item)
                    <tr>
                        <td>{{ $item['name'] ?? '-' }}</td>
                        <td class="muted">{{ ($item['source'] ?? 'component') === 'manual' ? 'Manual' : 'Component' }}</td>
                        <td class="num">{{ \App\Support\Money::format($item['amount'] ?? 0) }}</td>
                    </tr>
                @endforeach
            @endif
            <tr class="total-row">
                <td colspan="2">Total Deductions</td>
                <td class="num">{{ \App\Support\Money::format($payslip->deductions_total) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="net-box">
        <tr>
            <td class="net-label">Net Salary</td>
            <td class="net-value">{{ \App\Support\Money::format($payslip->net_salary) }}</td>
        </tr>
    </table>

    <p class="section-title">Attendance Summary (Informational)</p>
    <table class="attendance-table">
        <thead>
            <tr>
                <th>Present</th>
                <th>Late</th>
                <th>Leave</th>
                <th>Absent</th>
                <th>Unpaid Leave Days</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ (int) ($attendanceSummary['present'] ?? 0) }}</td>
                <td>{{ (int) ($attendanceSummary['late'] ?? 0) }}</td>
                <td>{{ (int) ($attendanceSummary['leave'] ?? 0) }}</td>
                <td>{{ (int) ($attendanceSummary['absent'] ?? 0) }}</td>
                <td>{{ (int) ($attendanceSummary['unpaid_leave_days'] ?? 0) }}</td>
            </tr>
        </tbody>
    </table>
    <p class="note">Attendance and unpaid leave figures are provided for information only and do not automatically reduce flat monthly pay.</p>

    <div class="footer">
        <table class="footer-table">
            <tr>
                <td>Generated at {{ $formattedGeneratedAt }} ({{ $timezone }})</td>
                <td style="text-align: right;">Powered by Softmedia Labs</td>
            </tr>
        </table>
    </div>
</body>
</html>
