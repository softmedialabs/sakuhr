<?php

namespace App\Jobs;

use App\Models\CompanySetting;
use App\Models\Payslip;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class GeneratePayslipPdfJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $payslipId)
    {
        //
    }

    /**
     * Render and store an immutable payslip PDF strictly from snapshot data.
     */
    public function handle(): void
    {
        $payslip = Payslip::query()
            ->with([
                'payrollPeriod:id,year,month,start_date,end_date,status',
                'employee:id,employee_code,full_name,department_id,job_position_id',
                'employee.department:id,name',
                'employee.jobPosition:id,name',
            ])
            ->find($this->payslipId);

        if ($payslip === null || $payslip->payrollPeriod === null) {
            return;
        }

        $disk = (string) config('filesystems.default', 'local');
        $storage = Storage::disk($disk);

        if ($payslip->pdf_path !== null && $payslip->pdf_path !== '' && $storage->exists($payslip->pdf_path)) {
            return;
        }

        $company = CompanySetting::query()->select(['name', 'address', 'timezone'])->first();
        $timezone = $company?->timezone ?: (string) config('app.timezone', 'UTC');
        $appTimezone = (string) config('app.timezone', 'UTC');
        $generatedAt = CarbonImmutable::now($appTimezone);
        $period = $payslip->payrollPeriod;
        $periodLabel = CarbonImmutable::create((int) $period->year, (int) $period->month, 1)?->format('F Y')
            ?? sprintf('%04d-%02d', (int) $period->year, (int) $period->month);

        $rawLineItems = $payslip->getAttribute('line_items');
        $lineItems = is_array($rawLineItems) ? $rawLineItems : [];
        $earnings = [];
        $deductions = [];

        foreach ($lineItems as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (($item['type'] ?? null) === 'earning') {
                $earnings[] = $item;
            } elseif (($item['type'] ?? null) === 'deduction') {
                $deductions[] = $item;
            }
        }

        $rawAttendanceSummary = $payslip->getAttribute('attendance_summary');
        $attendanceSummary = is_array($rawAttendanceSummary) ? $rawAttendanceSummary : [];

        $pdf = Pdf::loadView('pdf.payslip', [
            'payslip' => $payslip,
            'period' => $period,
            'periodLabel' => $periodLabel,
            'employee' => $payslip->employee,
            'companyName' => $company !== null && $company->name !== '' ? $company->name : 'SakuHR',
            'companyAddress' => $company !== null ? (string) ($company->address ?? '') : '',
            'earnings' => $earnings,
            'deductions' => $deductions,
            'attendanceSummary' => $attendanceSummary,
            'timezone' => $timezone,
            'formattedGeneratedAt' => $generatedAt->setTimezone($timezone)->format('Y-m-d H:i'),
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isPhpEnabled', false)
            ->setOption('isJavascriptEnabled', false);

        $path = sprintf('payslips/%04d-%02d/%s.pdf', (int) $period->year, (int) $period->month, Str::uuid()->toString());
        $binary = $pdf->output();

        if (! $storage->put($path, $binary)) {
            throw new RuntimeException('Failed to write payslip PDF to private storage.');
        }

        try {
            $payslip->pdf_path = $path;
            $payslip->generated_at = $generatedAt;
            $payslip->save();
        } catch (Throwable $exception) {
            try {
                if ($storage->exists($path)) {
                    $storage->delete($path);
                }
            } catch (Throwable) {
                // Keep the original persistence exception unmasked.
            }

            throw $exception;
        }
    }
}
