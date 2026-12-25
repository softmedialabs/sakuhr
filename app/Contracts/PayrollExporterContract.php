<?php

namespace App\Contracts;

use Carbon\CarbonInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface PayrollExporterContract
{
    public function exportAttendanceSummary(CarbonInterface $start, CarbonInterface $end): StreamedResponse;
}
