<?php

namespace App\Services;

use App\Contracts\PayrollCalculatorContract;
use App\Events\PayrollDrafted;
use App\Events\PayrollFinalized;
use App\Jobs\GeneratePayslipPdfJob;
use App\Models\Employee;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use App\Support\Money;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    public function __construct(protected PayrollCalculatorContract $calculator)
    {
        //
    }

    /**
     * Generate or regenerate draft payslips for all eligible employees in a period.
     */
    public function generateDraft(int $year, int $month): PayrollPeriod
    {
        Validator::make([
            'year' => $year,
            'month' => $month,
        ], [
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ])->validate();

        $start = CarbonImmutable::create($year, $month, 1);

        if (! $start instanceof CarbonImmutable) {
            throw ValidationException::withMessages(['month' => 'Invalid payroll period.']);
        }

        $startDate = $start->toDateString();
        $endDate = $start->endOfMonth()->toDateString();

        /** @var PayrollPeriod $period */
        $period = DB::transaction(function () use ($year, $month, $startDate, $endDate): PayrollPeriod {
            $lockedPeriod = PayrollPeriod::query()
                ->where('year', $year)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();

            if ($lockedPeriod !== null && $lockedPeriod->status === 'finalized') {
                throw new DomainException('Cannot regenerate a finalized payroll period.');
            }

            if ($lockedPeriod === null) {
                $lockedPeriod = PayrollPeriod::query()->create([
                    'year' => $year,
                    'month' => $month,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'status' => 'draft',
                ]);
            } else {
                $lockedPeriod->start_date = $startDate;
                $lockedPeriod->end_date = $endDate;
                $lockedPeriod->save();
            }

            $existingPayslips = Payslip::query()
                ->where('payroll_period_id', $lockedPeriod->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('employee_id');

            $employees = Employee::query()
                ->where('employment_status', '!=', 'resigned')
                ->whereDate('join_date', '<=', $endDate)
                ->orderBy('employee_code')
                ->get();

            $eligibleIds = [];

            foreach ($employees as $employee) {
                $eligibleIds[] = $employee->id;

                /** @var Payslip|null $existing */
                $existing = $existingPayslips->get($employee->id);
                $manualItems = $this->extractManualItems($existing);
                $calculated = $this->calculator->calculate($employee, $lockedPeriod, $manualItems);

                Payslip::query()->updateOrCreate(
                    [
                        'payroll_period_id' => $lockedPeriod->id,
                        'employee_id' => $employee->id,
                    ],
                    [
                        'basic_salary' => Money::fromCents(Money::toCents($calculated['basic_salary'] ?? 0)),
                        'earnings_total' => Money::fromCents(Money::toCents($calculated['earnings_total'] ?? 0)),
                        'deductions_total' => Money::fromCents(Money::toCents($calculated['deductions_total'] ?? 0)),
                        'net_salary' => Money::fromCents(Money::toCents($calculated['net_salary'] ?? 0)),
                        'line_items' => is_array($calculated['line_items'] ?? null) ? array_values($calculated['line_items']) : [],
                        'attendance_summary' => is_array($calculated['attendance_summary'] ?? null) ? $calculated['attendance_summary'] : [],
                        'pdf_path' => null,
                        'generated_at' => null,
                    ]
                );
            }

            $deleteQuery = Payslip::query()->where('payroll_period_id', $lockedPeriod->id);

            if ($eligibleIds !== []) {
                $deleteQuery->whereNotIn('employee_id', $eligibleIds);
            }

            $deleteQuery->delete();

            return $lockedPeriod;
        });

        PayrollDrafted::dispatch($period);

        return $period->fresh() ?? $period;
    }

    /**
     * Add a manual earning or deduction adjustment to a draft payslip.
     *
     * @param  array<string, mixed>  $item
     */
    public function addManualAdjustment(Payslip $payslip, array $item): Payslip
    {
        $data = Validator::make([
            'name' => trim((string) ($item['name'] ?? '')),
            'type' => (string) ($item['type'] ?? ''),
            'amount' => $item['amount'] ?? null,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', 'in:earning,deduction'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
        ])->validate();

        $amountCents = Money::toCents($data['amount']);

        if ($amountCents <= 0) {
            throw ValidationException::withMessages(['amount' => 'Adjustment amount must be greater than zero.']);
        }

        /** @var Payslip $updated */
        $updated = DB::transaction(function () use ($payslip, $data, $amountCents): Payslip {
            $period = PayrollPeriod::query()
                ->whereKey($payslip->payroll_period_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($period->status === 'finalized') {
                throw new DomainException('Cannot adjust a payslip in a finalized payroll period.');
            }

            $lockedPayslip = Payslip::query()
                ->whereKey($payslip->id)
                ->lockForUpdate()
                ->firstOrFail();

            $rawLineItems = $lockedPayslip->getAttribute('line_items');
            $lineItems = is_array($rawLineItems) ? $rawLineItems : [];
            $lineItems[] = [
                'id' => (string) Str::uuid(),
                'name' => (string) $data['name'],
                'type' => (string) $data['type'],
                'amount' => Money::fromCents($amountCents),
                'source' => 'manual',
            ];

            $this->recalculateSnapshot($lockedPayslip, $lineItems);

            return $lockedPayslip;
        });

        return $updated;
    }

    /**
     * Remove a manual adjustment item from a draft payslip.
     */
    public function removeManualAdjustment(Payslip $payslip, string $itemId): Payslip
    {
        /** @var Payslip $updated */
        $updated = DB::transaction(function () use ($payslip, $itemId): Payslip {
            $period = PayrollPeriod::query()
                ->whereKey($payslip->payroll_period_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($period->status === 'finalized') {
                throw new DomainException('Cannot modify a payslip in a finalized payroll period.');
            }

            $lockedPayslip = Payslip::query()
                ->whereKey($payslip->id)
                ->lockForUpdate()
                ->firstOrFail();

            $rawLineItems = $lockedPayslip->getAttribute('line_items');
            $lineItems = is_array($rawLineItems) ? $rawLineItems : [];
            $filtered = [];

            foreach ($lineItems as $lineItem) {
                if (
                    is_array($lineItem)
                    && ($lineItem['source'] ?? null) === 'manual'
                    && ($lineItem['id'] ?? null) === $itemId
                ) {
                    continue;
                }

                if (is_array($lineItem)) {
                    $filtered[] = $lineItem;
                }
            }

            $this->recalculateSnapshot($lockedPayslip, $filtered);

            return $lockedPayslip;
        });

        return $updated;
    }

    /**
     * Lock a draft payroll period permanently and queue PDF generation after commit.
     */
    public function finalize(PayrollPeriod $period): PayrollPeriod
    {
        /** @var array{period: PayrollPeriod, payslip_ids: list<int>} $result */
        $result = DB::transaction(function () use ($period): array {
            $lockedPeriod = PayrollPeriod::query()
                ->whereKey($period->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPeriod->status === 'finalized') {
                throw new DomainException('Payroll period is already finalized.');
            }

            /** @var list<int> $payslipIds */
            $payslipIds = Payslip::query()
                ->where('payroll_period_id', $lockedPeriod->id)
                ->orderBy('id')
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all();

            if ($payslipIds === []) {
                throw ValidationException::withMessages([
                    'period' => 'Cannot finalize a payroll period with no payslips.',
                ]);
            }

            $lockedPeriod->status = 'finalized';
            $lockedPeriod->save();

            return [
                'period' => $lockedPeriod,
                'payslip_ids' => $payslipIds,
            ];
        });

        PayrollFinalized::dispatch($result['period']);

        foreach ($result['payslip_ids'] as $payslipId) {
            GeneratePayslipPdfJob::dispatch($payslipId);
        }

        return $result['period'];
    }

    /**
     * Extract previously added manual adjustments so draft regeneration preserves them.
     *
     * @return list<array<string, mixed>>
     */
    protected function extractManualItems(?Payslip $payslip): array
    {
        if ($payslip === null) {
            return [];
        }

        $rawLineItems = $payslip->getAttribute('line_items');

        if (! is_array($rawLineItems)) {
            return [];
        }

        $manualItems = [];

        foreach ($rawLineItems as $item) {
            if (is_array($item) && ($item['source'] ?? null) === 'manual') {
                $manualItems[] = $item;
            }
        }

        return $manualItems;
    }

    /**
     * Recompute totals strictly from snapshot basic salary and line items in minor units.
     *
     * @param  array<int, array<string, mixed>>  $lineItems
     */
    protected function recalculateSnapshot(Payslip $payslip, array $lineItems): void
    {
        $basicCents = Money::toCents($payslip->basic_salary);
        $earningsCents = 0;
        $deductionsCents = 0;

        foreach ($lineItems as $item) {
            $type = (string) ($item['type'] ?? '');
            $amountCents = Money::toCents($item['amount'] ?? 0);

            if ($type === 'earning') {
                $earningsCents += $amountCents;
            } elseif ($type === 'deduction') {
                $deductionsCents += $amountCents;
            }
        }

        $netCents = $basicCents + $earningsCents - $deductionsCents;

        $payslip->fill([
            'line_items' => array_values($lineItems),
            'earnings_total' => Money::fromCents($earningsCents),
            'deductions_total' => Money::fromCents($deductionsCents),
            'net_salary' => Money::fromCents($netCents),
        ])->save();
    }
}
