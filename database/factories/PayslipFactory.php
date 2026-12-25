<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payslip>
 */
class PayslipFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $basicSalary = 8000000;
        $earningsTotal = 500000;
        $deductionsTotal = 250000;

        return [
            'payroll_period_id' => PayrollPeriod::factory(),
            'employee_id' => Employee::factory(),
            'basic_salary' => $basicSalary,
            'earnings_total' => $earningsTotal,
            'deductions_total' => $deductionsTotal,
            'net_salary' => $basicSalary + $earningsTotal - $deductionsTotal,
            'line_items' => [
                ['code' => 'TRANSPORT', 'name' => 'Transport Allowance', 'type' => 'earning', 'amount' => 500000],
                ['code' => 'BPJS_KES', 'name' => 'BPJS Kesehatan', 'type' => 'deduction', 'amount' => 250000],
            ],
            'attendance_summary' => [
                'present' => 20,
                'late' => 1,
                'leave' => 1,
                'absent' => 0,
            ],
            'pdf_path' => null,
            'generated_at' => null,
        ];
    }
}
