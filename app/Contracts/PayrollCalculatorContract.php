<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Model;

interface PayrollCalculatorContract
{
    /**
     * Calculate a payroll summary for the given employee and period.
     *
     * @param  array<int|string, mixed>  $manualItems
     * @return array<string, mixed>
     */
    public function calculate(Model $employee, Model $period, array $manualItems = []): array;
}
