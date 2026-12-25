<?php

namespace App\Livewire\Payroll;

use App\Models\CompanySetting;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use App\Services\PayrollService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Payroll Periods')]
class PayrollPeriodManager extends Component
{
    public int $year;

    public int $month;

    public ?int $selectedPeriodId = null;

    public string $statusMessage = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $timezone = CompanySetting::query()->value('timezone') ?: (string) config('app.timezone', 'UTC');
        $now = CarbonImmutable::now((string) $timezone);

        $this->year = $now->year;
        $this->month = $now->month;

        $latestPeriodId = PayrollPeriod::query()
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->value('id');

        $this->selectedPeriodId = $latestPeriodId !== null ? (int) $latestPeriodId : null;
    }

    /**
     * Generate or regenerate a draft payroll period for the selected year and month.
     */
    public function generateDraft(PayrollService $payrollService): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $this->statusMessage = '';
        $this->errorMessage = '';
        $this->resetValidation();

        try {
            $period = $payrollService->generateDraft($this->year, $this->month);
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->selectedPeriodId = $period->id;
        $this->statusMessage = 'Draft payroll generated for '.$this->formatPeriodLabel((int) $period->year, (int) $period->month).'.';
    }

    /**
     * Select a payroll period to inspect its payslip breakdown.
     */
    public function selectPeriod(int $periodId): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $this->statusMessage = '';
        $this->errorMessage = '';
        $this->selectedPeriodId = $periodId;
    }

    /**
     * Regenerate an existing draft period while preserving manual adjustments.
     */
    public function regeneratePeriod(int $periodId, PayrollService $payrollService): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $this->statusMessage = '';
        $this->errorMessage = '';

        $period = PayrollPeriod::query()->findOrFail($periodId);

        try {
            $updated = $payrollService->generateDraft((int) $period->year, (int) $period->month);
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->selectedPeriodId = $updated->id;
        $this->statusMessage = 'Draft payroll regenerated for '.$this->formatPeriodLabel((int) $updated->year, (int) $updated->month).'.';
    }

    /**
     * Permanently finalize a draft payroll period and queue PDF generation.
     */
    public function finalizePeriod(int $periodId, PayrollService $payrollService): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $this->statusMessage = '';
        $this->errorMessage = '';

        $period = PayrollPeriod::query()->findOrFail($periodId);

        try {
            $finalized = $payrollService->finalize($period);
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        } catch (ValidationException $exception) {
            $this->errorMessage = $exception->validator->errors()->first() ?: 'Cannot finalize this payroll period.';

            return;
        }

        $this->selectedPeriodId = $finalized->id;
        $this->statusMessage = 'Payroll period '.$this->formatPeriodLabel((int) $finalized->year, (int) $finalized->month).' finalized. Payslip PDFs are queued for generation.';
    }

    public function render(): View
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $periods = PayrollPeriod::query()
            ->withCount('payslips')
            ->withSum('payslips', 'net_salary')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        $selectedPeriod = $this->selectedPeriodId !== null
            ? $periods->firstWhere('id', $this->selectedPeriodId)
            : $periods->first();

        $payslips = collect();

        if ($selectedPeriod !== null) {
            $this->selectedPeriodId = $selectedPeriod->id;
            $payslips = Payslip::query()
                ->where('payroll_period_id', $selectedPeriod->id)
                ->with([
                    'employee:id,employee_code,full_name,department_id',
                    'employee.department:id,name',
                ])
                ->orderBy('id')
                ->get();
        }

        return view('livewire.payroll.payroll-period-manager', [
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'payslips' => $payslips,
            'months' => $this->monthOptions(),
        ]);
    }

    /**
     * Format a year and month pair into a readable period label.
     */
    protected function formatPeriodLabel(int $year, int $month): string
    {
        return CarbonImmutable::create($year, $month, 1)?->format('F Y') ?? sprintf('%04d-%02d', $year, $month);
    }

    /**
     * Return selectable month numbers and labels.
     *
     * @return array<int, string>
     */
    protected function monthOptions(): array
    {
        $options = [];

        for ($m = 1; $m <= 12; $m++) {
            $options[$m] = CarbonImmutable::create(2026, $m, 1)?->format('F') ?? (string) $m;
        }

        return $options;
    }
}
