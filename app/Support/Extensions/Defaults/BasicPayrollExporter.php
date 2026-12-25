<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\PayrollExporterContract;
use Carbon\CarbonInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BasicPayrollExporter implements PayrollExporterContract
{
    public function exportAttendanceSummary(CarbonInterface $start, CarbonInterface $end): StreamedResponse
    {
        return new StreamedResponse(
            function (): void {
                echo "date,employee_code,status\n";
            },
            200,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="attendance-summary.csv"',
            ]
        );
    }
}
