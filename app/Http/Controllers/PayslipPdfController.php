<?php

namespace App\Http\Controllers;

use App\Models\Payslip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayslipPdfController extends Controller
{
    /**
     * Download a private payslip PDF after authorization and draft-visibility checks.
     */
    public function download(Request $request, Payslip $payslip): StreamedResponse
    {
        Gate::authorize('downloadPayslip', $payslip);

        $payslip->loadMissing(['payrollPeriod:id,year,month,status', 'employee:id,employee_code']);

        if (! $request->user()?->isAdmin() && $payslip->payrollPeriod?->status !== 'finalized') {
            abort(403);
        }

        $disk = (string) config('filesystems.default', 'local');
        $storage = Storage::disk($disk);

        if ($payslip->pdf_path === null || $payslip->pdf_path === '' || ! $storage->exists($payslip->pdf_path)) {
            abort(404);
        }

        $period = $payslip->payrollPeriod;
        $employee = $payslip->employee;
        $periodLabel = sprintf(
            '%04d-%02d',
            $period !== null ? (int) $period->year : 0,
            $period !== null ? (int) $period->month : 0
        );
        $rawCode = preg_replace('/[^A-Za-z0-9_-]/', '-', $employee !== null ? (string) $employee->employee_code : 'employee') ?? 'employee';
        $downloadName = basename(str_replace('\\', '/', 'payslip-'.$rawCode.'-'.$periodLabel.'.pdf'));

        return $storage->download(
            $payslip->pdf_path,
            $downloadName,
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }
}
