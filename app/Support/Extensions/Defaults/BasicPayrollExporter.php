<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\PayrollExporterContract;
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Options as CsvOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BasicPayrollExporter implements PayrollExporterContract
{
    /**
     * Stream an attendance summary CSV covering the requested inclusive date range.
     */
    public function exportAttendanceSummary(CarbonInterface $start, CarbonInterface $end): StreamedResponse
    {
        return $this->exportAttendanceSummaryAs($start, $end, 'csv');
    }

    /**
     * Stream an attendance summary report in CSV or XLSX format with formula-injection neutralization.
     */
    public function exportAttendanceSummaryAs(
        CarbonInterface $start,
        CarbonInterface $end,
        string $format = 'csv',
    ): StreamedResponse {
        $normalizedFormat = strtolower($format);

        if (! in_array($normalizedFormat, ['csv', 'xlsx'], true)) {
            throw new InvalidArgumentException("Unsupported export format [{$format}].");
        }

        $configuredTimezone = CompanySetting::query()->value('timezone');
        $timezone = is_string($configuredTimezone) && $configuredTimezone !== ''
            ? $configuredTimezone
            : 'Asia/Jakarta';

        $startDate = $start->toDateString();
        $endDate = $end->toDateString();
        $filename = "attendance-summary-{$startDate}-to-{$endDate}.{$normalizedFormat}";
        $contentType = $normalizedFormat === 'xlsx'
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'text/csv; charset=UTF-8';

        return new StreamedResponse(
            function () use ($normalizedFormat, $startDate, $endDate, $timezone): void {
                if ($normalizedFormat === 'xlsx') {
                    $writer = new XlsxWriter;
                } else {
                    $options = new CsvOptions;
                    $options->SHOULD_ADD_BOM = false;
                    $writer = new CsvWriter($options);
                }

                $writer->openToFile('php://output');

                try {
                    $writer->addRow(Row::fromValues([
                        'date',
                        'employee_code',
                        'employee_name',
                        'status',
                        'clock_in_at',
                        'clock_out_at',
                        'is_flagged_location',
                        'notes',
                    ]));

                    $query = Attendance::query()
                        ->with('employee:id,employee_code,full_name')
                        ->whereDate('date', '>=', $startDate)
                        ->whereDate('date', '<=', $endDate)
                        ->orderBy('date')
                        ->orderBy('id');

                    foreach ($query->lazy(500) as $attendance) {
                        $employee = $attendance->employee;
                        $employeeCode = $employee instanceof Employee ? (string) $employee->employee_code : '';
                        $employeeName = $employee instanceof Employee ? (string) $employee->full_name : '';
                        $clockIn = $this->formatDateTime($attendance->clock_in_at, $timezone);
                        $clockOut = $this->formatDateTime($attendance->clock_out_at, $timezone);

                        $writer->addRow(Row::fromValues([
                            $this->formatDate($attendance->date),
                            $this->sanitizeCell($employeeCode),
                            $this->sanitizeCell($employeeName),
                            $this->sanitizeCell((string) $attendance->status),
                            $clockIn,
                            $clockOut,
                            $attendance->is_flagged_location ? 'yes' : 'no',
                            $this->sanitizeCell((string) ($attendance->notes ?? '')),
                        ]));
                    }
                } finally {
                    $writer->close();
                }
            },
            200,
            [
                'Content-Type' => $contentType,
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    /**
     * Format a date attribute as Y-m-d, reusing Carbon instances when available.
     */
    protected function formatDate(mixed $value): string
    {
        if ($value instanceof CarbonInterface) {
            return CarbonImmutable::instance($value)->format('Y-m-d');
        }

        return CarbonImmutable::parse((string) $value)->format('Y-m-d');
    }

    /**
     * Format a nullable timestamp attribute in the target company timezone.
     */
    protected function formatDateTime(mixed $value, string $timezone): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $instant = $value instanceof CarbonInterface
            ? CarbonImmutable::instance($value)
            : CarbonImmutable::parse((string) $value);

        return $instant->setTimezone($timezone)->format('Y-m-d H:i:s');
    }

    /**
     * Prefix potentially dangerous spreadsheet formula prefixes with an apostrophe.
     */
    protected function sanitizeCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
