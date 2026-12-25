<?php

namespace App\Support;

use App\Models\WorkSchedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class LeaveDayCalculator
{
    /**
     * Split working leave days across calendar years, excluding non-working days and holidays.
     *
     * @param  array<int, string>  $holidayDates
     * @return array<int, int>
     */
    public static function splitByYear(
        CarbonInterface $start,
        CarbonInterface $end,
        WorkSchedule $schedule,
        array $holidayDates,
    ): array {
        $startDate = CarbonImmutable::createFromFormat('!Y-m-d', $start->toDateString());
        $endDate = CarbonImmutable::createFromFormat('!Y-m-d', $end->toDateString());

        if (! $startDate instanceof CarbonImmutable || ! $endDate instanceof CarbonImmutable) {
            throw new InvalidArgumentException('Invalid leave date range.');
        }

        if ($endDate->lt($startDate)) {
            throw new InvalidArgumentException('End date cannot be earlier than start date.');
        }

        $rawWorkDays = $schedule->getAttribute('work_days');
        $workDays = is_array($rawWorkDays)
            ? array_map('intval', $rawWorkDays)
            : [];

        $holidays = [];

        foreach ($holidayDates as $date) {
            $normalized = substr(trim($date), 0, 10);

            if ($normalized !== '') {
                $holidays[$normalized] = true;
            }
        }

        $daysByYear = [];
        $cursor = $startDate;

        while ($cursor->lte($endDate)) {
            $dateString = $cursor->toDateString();

            if (in_array($cursor->dayOfWeekIso, $workDays, true) && ! isset($holidays[$dateString])) {
                $year = $cursor->year;
                $daysByYear[$year] = ($daysByYear[$year] ?? 0) + 1;
            }

            $cursor = $cursor->addDay();
        }

        ksort($daysByYear);

        return $daysByYear;
    }
}
