<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\PayrollCalculatorContract;
use Illuminate\Database\Eloquent\Model;

class FlatPayrollCalculator implements PayrollCalculatorContract
{
    public function calculate(Model $employee, Model $period, array $manualItems = []): array
    {
        return [
            'basic_salary' => 0,
            'earnings_total' => 0,
            'deductions_total' => 0,
            'net_salary' => 0,
            'line_items' => [],
            'attendance_summary' => [],
        ];
    }
}
