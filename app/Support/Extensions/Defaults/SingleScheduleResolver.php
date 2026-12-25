<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\AttendanceScheduleResolverContract;
use App\Models\CompanySetting;
use App\Models\WorkSchedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class SingleScheduleResolver implements AttendanceScheduleResolverContract
{
    /**
     * Evaluate whether a clock-in timestamp is on time or late against the active work schedule.
     */
    public function evaluateClockIn(Model $employee, CarbonInterface $at): string
    {
        $configuredTimezone = CompanySetting::query()->value('timezone');
        $timezone = is_string($configuredTimezone) && $configuredTimezone !== ''
            ? $configuredTimezone
            : 'Asia/Jakarta';

        $schedule = WorkSchedule::query()
            ->where('is_active', true)
            ->first();

        if (! $schedule instanceof WorkSchedule) {
            return 'present';
        }

        $localAt = CarbonImmutable::instance($at)->setTimezone($timezone);
        $scheduledStart = CarbonImmutable::parse(
            $localAt->format('Y-m-d').' '.$schedule->clock_in_time,
            $timezone
        );
        $deadline = $scheduledStart->addMinutes((int) $schedule->late_tolerance_minutes);

        return $localAt->greaterThan($deadline) ? 'late' : 'present';
    }
}
