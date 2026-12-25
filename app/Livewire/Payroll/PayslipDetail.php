<?php

namespace App\Livewire\Payroll;

use App\Models\CompanySetting;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use App\Services\PayrollService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class PayslipDetail extends Component
{
    public int $payslipId;

    public string $adjustmentName = '';

    public string $adjustmentType = 'earning';

    public string $adjustmentAmount = '';

    public string $statusMessage = '';

    public string $errorMessage = '';

    /**
     * Store only the payslip ID and enforce draft isolation for non-admins.
     */
    public function mount(Payslip $payslip): void
    {
        Gate::authorize('viewPayslip', $payslip);

        $payslip->loadMissing('payrollPeriod:id,status');

        if (! Auth::user()?->isAdmin() && $payslip->payrollPeriod?->status !== 'finalized') {
            abort(403);
        }

        $this->payslipId = $payslip->id;
    }

    /**
     * Add a manual adjustment line item to a draft payslip (admin only).
     */
    public function addAdjustment(PayrollService $payrollService): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $this->statusMessage = '';
        $this->errorMessage = '';

        $data = validator([
            'adjustmentName' => trim($this->adjustmentName),
            'adjustmentType' => trim($this->adjustmentType),
            'adjustmentAmount' => trim($this->adjustmentAmount),
        ], [
            'adjustmentName' => ['required', 'string', 'max:120'],
            'adjustmentType' => ['required', 'string', 'in:earning,deduction'],
            'adjustmentAmount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
        ])->validate();

        $payslip = Payslip::query()->findOrFail($this->payslipId);

        try {
            $payrollService->addManualAdjustment($payslip, [
                'name' => $data['adjustmentName'],
                'type' => $data['adjustmentType'],
                'amount' => $data['adjustmentAmount'],
            ]);
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $targetField = match ($field) {
                    'name' => 'adjustmentName',
                    'type' => 'adjustmentType',
                    'amount' => 'adjustmentAmount',
                    default => $field,
                };

                foreach ($messages as $message) {
                    $this->addError($targetField, $message);
                }
            }

            return;
        }

        $this->adjustmentName = '';
        $this->adjustmentType = 'earning';
        $this->adjustmentAmount = '';
        $this->statusMessage = 'Manual adjustment added.';
    }

    /**
     * Remove a manual adjustment line item from a draft payslip (admin only).
     */
    public function removeAdjustment(string $itemId, PayrollService $payrollService): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $this->statusMessage = '';
        $this->errorMessage = '';

        $payslip = Payslip::query()->findOrFail($this->payslipId);

        try {
            $payrollService->removeManualAdjustment($payslip, $itemId);
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->statusMessage = 'Manual adjustment removed.';
    }

    public function render(): View
    {
        // Select only identification fields on employee so live salary/PII never leaks into snapshots.
        $payslip = Payslip::query()
            ->with([
                'payrollPeriod:id,year,month,start_date,end_date,status',
                'employee:id,employee_code,full_name,department_id,job_position_id',
                'employee.department:id,name',
                'employee.jobPosition:id,name',
            ])
            ->findOrFail($this->payslipId);

        Gate::authorize('viewPayslip', $payslip);

        $isAdmin = (bool) Auth::user()?->isAdmin();
        $isDraft = $payslip->payrollPeriod?->status !== 'finalized';

        if (! $isAdmin && $isDraft) {
            abort(403);
        }

        $timezone = CompanySetting::query()->value('timezone') ?: (string) config('app.timezone', 'UTC');
        $period = $payslip->payrollPeriod;
        $periodLabel = $period !== null
            ? (CarbonImmutable::create((int) $period->year, (int) $period->month, 1)?->format('F Y') ?? sprintf('%04d-%02d', (int) $period->year, (int) $period->month))
            : 'Unknown period';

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
        $generatedAt = $payslip->getAttribute('generated_at');
        $formattedGeneratedAt = $generatedAt instanceof CarbonInterface
            ? CarbonImmutable::instance($generatedAt)->setTimezone((string) $timezone)->format('Y-m-d H:i')
            : null;

        return view('livewire.payroll.payslip-detail', [
            'payslip' => $payslip,
            'period' => $period,
            'periodLabel' => $periodLabel,
            'earnings' => $earnings,
            'deductions' => $deductions,
            'attendanceSummary' => $attendanceSummary,
            'isAdmin' => $isAdmin,
            'isDraft' => $isDraft,
            'timezone' => (string) $timezone,
            'formattedGeneratedAt' => $formattedGeneratedAt,
        ])->title('Payslip '.$periodLabel);
    }
}
