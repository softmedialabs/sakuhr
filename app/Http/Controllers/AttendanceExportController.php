<?php

namespace App\Http\Controllers;

use App\Contracts\PayrollExporterContract;
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Support\Extensions\Defaults\BasicPayrollExporter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceExportController extends Controller
{
    /**
     * Stream an authorized CSV or XLSX attendance report.
     */
    public function download(Request $request, PayrollExporterContract $exporter): StreamedResponse
    {
        Gate::authorize('export', Attendance::class);

        $validated = $request->validate([
            'start' => ['nullable', 'date_format:Y-m-d'],
            'end' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when($request->filled('start'), ['after_or_equal:start']),
            ],
            'format' => ['nullable', 'string', 'in:csv,xlsx'],
        ]);

        $configuredTimezone = CompanySetting::query()->value('timezone');
        $timezone = is_string($configuredTimezone) && $configuredTimezone !== ''
            ? $configuredTimezone
            : 'Asia/Jakarta';

        $today = CarbonImmutable::now($timezone)->startOfDay();
        $start = isset($validated['start']) && is_string($validated['start'])
            ? CarbonImmutable::createFromFormat('Y-m-d', $validated['start'], $timezone)
            : $today->startOfMonth();
        $end = isset($validated['end']) && is_string($validated['end'])
            ? CarbonImmutable::createFromFormat('Y-m-d', $validated['end'], $timezone)
            : $today;

        if (! $start instanceof CarbonImmutable || ! $end instanceof CarbonImmutable) {
            abort(422, 'Invalid date range.');
        }

        if ($start->greaterThan($end)) {
            abort(422, 'The end date must be on or after the start date.');
        }

        $format = isset($validated['format']) && is_string($validated['format'])
            ? strtolower($validated['format'])
            : 'csv';

        if ($exporter instanceof BasicPayrollExporter) {
            return $exporter->exportAttendanceSummaryAs($start, $end, $format);
        }

        if ($format === 'csv') {
            return $exporter->exportAttendanceSummary($start, $end);
        }

        abort(422, 'XLSX export is not supported by the active payroll exporter.');
    }
}
