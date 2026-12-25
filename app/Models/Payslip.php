<?php

namespace App\Models;

use App\Support\Extensions\SakuHr;
use Database\Factories\PayslipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @phpstan-consistent-constructor */
class Payslip extends Model
{
    /** @use HasFactory<PayslipFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'payroll_period_id',
        'employee_id',
        'basic_salary',
        'earnings_total',
        'deductions_total',
        'net_salary',
        'line_items',
        'attendance_summary',
        'pdf_path',
        'generated_at',
    ];

    /**
     * Register model lifecycle hooks.
     */
    protected static function booted(): void
    {
        SakuHr::applyModelHooks(new static);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2',
            'earnings_total' => 'decimal:2',
            'deductions_total' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'line_items' => 'array',
            'attendance_summary' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    /**
     * Get the payroll period this payslip belongs to.
     *
     * @return BelongsTo<PayrollPeriod, $this>
     */
    public function payrollPeriod(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class);
    }

    /**
     * Get the employee receiving this payslip.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
