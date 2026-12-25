<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\PayrollCalculatorContract;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeSalaryComponent;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\PayrollPeriod;
use App\Models\SalaryComponent;
use App\Models\WorkSchedule;
use App\Support\LeaveDayCalculator;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class FlatPayrollCalculator implements PayrollCalculatorContract
{
    /**
     * Calculate flat monthly payroll with zero automatic proration or attendance deductions.
     *
     * @param  array<int|string, mixed>  $manualItems
     * @return array<string, mixed>
     */
    public function calculate(Model $employee, Model $period, array $manualItems = []): array
    {
        if (! $employee instanceof Employee || ! $period instanceof PayrollPeriod) {
            return [
                'basic_salary' => 0,
                'earnings_total' => 0,
                'deductions_total' => 0,
                'net_salary' => 0,
                'line_items' => [],
                'attendance_summary' => [],
            ];
        }

        $basicCents = Money::toCents($employee->basic_salary);
        $earningsCents = 0;
        $deductionsCents = 0;
        $lineItems = [];

        $assignments = EmployeeSalaryComponent::query()
            ->where('employee_id', $employee->id)
            ->whereHas('salaryComponent', function (Builder $query): void {
                $query->where('is_active', true);
            })
            ->with('salaryComponent:id,name,type,is_active')
            ->get()
            ->sortBy(function (EmployeeSalaryComponent $assignment): string {
                $component = $assignment->salaryComponent;
                $typeOrder = $component?->type === 'earning' ? '0' : '1';
                $name = $component !== null ? strtolower((string) $component->name) : '';

                return $typeOrder.'|'.$name.'|'.str_pad((string) $assignment->salary_component_id, 10, '0', STR_PAD_LEFT);
            });

        foreach ($assignments as $assignment) {
            $component = $assignment->salaryComponent;

            if (! $component instanceof SalaryComponent) {
                continue;
            }

            $type = (string) $component->type;

            if (! in_array($type, ['earning', 'deduction'], true)) {
                continue;
            }

            $amountCents = Money::toCents($assignment->amount);

            if ($type === 'earning') {
                $earningsCents += $amountCents;
            } else {
                $deductionsCents += $amountCents;
            }

            $lineItems[] = [
                'id' => 'component-'.$assignment->salary_component_id,
                'name' => (string) $component->name,
                'type' => $type,
                'amount' => Money::fromCents($amountCents),
                'source' => 'component',
            ];
        }

        foreach ($manualItems as $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = trim((string) ($item['name'] ?? ''));
            $type = (string) ($item['type'] ?? '');
            $amountCents = Money::toCents($item['amount'] ?? 0);

            if ($name === '' || ! in_array($type, ['earning', 'deduction'], true) || $amountCents <= 0) {
                continue;
            }

            $id = is_string($item['id'] ?? null) && trim($item['id']) !== ''
                ? trim($item['id'])
                : (string) Str::uuid();

            if ($type === 'earning') {
                $earningsCents += $amountCents;
            } else {
                $deductionsCents += $amountCents;
            }

            $lineItems[] = [
                'id' => $id,
                'name' => $name,
                'type' => $type,
                'amount' => Money::fromCents($amountCents),
                'source' => 'manual',
            ];
        }

        $netCents = $basicCents + $earningsCents - $deductionsCents;

        return [
            'basic_salary' => Money::fromCents($basicCents),
            'earnings_total' => Money::fromCents($earningsCents),
            'deductions_total' => Money::fromCents($deductionsCents),
            'net_salary' => Money::fromCents($netCents),
            'line_items' => $lineItems,
            'attendance_summary' => $this->buildAttendanceSummary($employee, $period),
        ];
    }

    /**
     * Collect informational attendance and unpaid leave counts for the period.
     *
     * @return array{present: int, late: int, leave: int, absent: int, unpaid_leave_days: int}
     */
    protected function buildAttendanceSummary(Employee $employee, PayrollPeriod $period): array
    {
        $startDate = $this->toDateString($period->getAttribute('start_date'));
        $endDate = $this->toDateString($period->getAttribute('end_date'));

        $counts = Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $periodStart = CarbonImmutable::parse($startDate, 'UTC')->startOfDay();
        $periodEnd = CarbonImmutable::parse($endDate, 'UTC')->startOfDay();
        $unpaidLeaveDays = 0;

        $unpaidLeaves = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereHas('leaveType', function (Builder $query): void {
                $query->where('is_paid', false);
            })
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->get(['start_date', 'end_date', 'total_days']);

        $schedule = null;
        $holidayDates = [];

        if ($unpaidLeaves->isNotEmpty()) {
            $schedule = WorkSchedule::query()->where('is_active', true)->first();

            if ($schedule instanceof WorkSchedule) {
                $holidayDates = Holiday::query()
                    ->whereDate('date', '>=', $startDate)
                    ->whereDate('date', '<=', $endDate)
                    ->pluck('date')
                    ->map(fn (mixed $date): string => $this->toDateString($date))
                    ->all();
            }
        }

        foreach ($unpaidLeaves as $leaveRequest) {
            $requestStart = CarbonImmutable::parse($this->toDateString($leaveRequest->getAttribute('start_date')), 'UTC')->startOfDay();
            $requestEnd = CarbonImmutable::parse($this->toDateString($leaveRequest->getAttribute('end_date')), 'UTC')->startOfDay();

            if ($requestStart->gte($periodStart) && $requestEnd->lte($periodEnd)) {
                $unpaidLeaveDays += (int) $leaveRequest->total_days;

                continue;
            }

            $overlapStart = $requestStart->gt($periodStart) ? $requestStart : $periodStart;
            $overlapEnd = $requestEnd->lt($periodEnd) ? $requestEnd : $periodEnd;

            if ($schedule instanceof WorkSchedule) {
                $overlapDays = array_sum(LeaveDayCalculator::splitByYear($overlapStart, $overlapEnd, $schedule, $holidayDates));
            } else {
                $overlapDays = (int) $overlapStart->diffInDays($overlapEnd) + 1;
            }

            $unpaidLeaveDays += min($overlapDays, (int) $leaveRequest->total_days);
        }

        return [
            'present' => (int) ($counts->get('present', 0)),
            'late' => (int) ($counts->get('late', 0)),
            'leave' => (int) ($counts->get('leave', 0)),
            'absent' => (int) ($counts->get('absent', 0)),
            'unpaid_leave_days' => $unpaidLeaveDays,
        ];
    }

    /**
     * Normalize a model date attribute into a Y-m-d string.
     */
    protected function toDateString(mixed $value): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        return substr(trim((string) $value), 0, 10);
    }
}
