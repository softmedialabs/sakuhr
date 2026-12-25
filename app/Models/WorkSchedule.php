<?php

namespace App\Models;

use App\Support\Extensions\SakuHr;
use Database\Factories\WorkScheduleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** @phpstan-consistent-constructor */
class WorkSchedule extends Model
{
    /** @use HasFactory<WorkScheduleFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'work_days',
        'clock_in_time',
        'clock_out_time',
        'late_tolerance_minutes',
        'is_active',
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
            'work_days' => 'array',
            'late_tolerance_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
