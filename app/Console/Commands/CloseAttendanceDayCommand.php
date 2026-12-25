<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\WorkSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;

class CloseAttendanceDayCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:close-day {--date= : Date to close in Y-m-d format}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Close daily attendance by marking missing employees as leave or absent';

    /**
     * Execute the console command idempotently for the target working day.
     */
    public function handle(): int
    {
        $configuredTimezone = CompanySetting::query()->value('timezone');
        $timezone = is_string($configuredTimezone) && $configuredTimezone !== ''
            ? $configuredTimezone
            : 'Asia/Jakarta';

        $date = $this->resolveDate($timezone);

        if (! $date instanceof CarbonImmutable) {
            return self::FAILURE;
        }

        $dateString = $date->toDateString();
        $schedule = WorkSchedule::query()->where('is_active', true)->first();

        if (! $schedule instanceof WorkSchedule) {
            $this->info("Skipped {$dateString}: no active work schedule configured.");

            return self::SUCCESS;
        }

        $rawWorkDays = $schedule->getAttribute('work_days');
        $workDays = is_array($rawWorkDays)
            ? array_map('intval', $rawWorkDays)
            : [];

        if (! in_array($date->dayOfWeekIso, $workDays, true)) {
            $this->info("Skipped {$dateString}: non-working day.");

            return self::SUCCESS;
        }

        $isHoliday = Holiday::query()->whereDate('date', $dateString)->exists();

        if ($isHoliday) {
            $this->info("Skipped {$dateString}: holiday.");

            return self::SUCCESS;
        }

        $existingEmployeeIds = Attendance::query()
            ->whereDate('date', $dateString)
            ->pluck('employee_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->flip();

        $approvedLeaveEmployeeIds = LeaveRequest::query()
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $dateString)
            ->whereDate('end_date', '>=', $dateString)
            ->pluck('employee_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->flip();

        $employees = Employee::query()
            ->select(['id', 'join_date', 'employment_status'])
            ->where('employment_status', '!=', 'resigned')
            ->whereDate('join_date', '<=', $dateString)
            ->get();

        $createdCount = 0;

        foreach ($employees as $employee) {
            if ($existingEmployeeIds->has($employee->id)) {
                continue;
            }

            $status = $approvedLeaveEmployeeIds->has($employee->id) ? 'leave' : 'absent';

            try {
                Attendance::query()->create([
                    'employee_id' => $employee->id,
                    'date' => $dateString,
                    'status' => $status,
                    'is_flagged_location' => false,
                ]);
            } catch (UniqueConstraintViolationException) {
                continue;
            }

            $createdCount++;
        }

        $this->info("Closed attendance for {$dateString}: {$createdCount} record(s) created.");

        return self::SUCCESS;
    }

    /**
     * Resolve and validate the optional --date flag in the company timezone.
     */
    protected function resolveDate(string $timezone): ?CarbonImmutable
    {
        $rawDate = $this->option('date');

        if ($rawDate === null || $rawDate === '') {
            return CarbonImmutable::now($timezone)->startOfDay();
        }

        $validator = Validator::make(['date' => $rawDate], [
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        if ($validator->fails()) {
            $this->error('Invalid --date value. Expected format: Y-m-d.');

            return null;
        }

        $parsed = CarbonImmutable::createFromFormat('Y-m-d', $rawDate, $timezone);

        if (! $parsed instanceof CarbonImmutable) {
            $this->error('Invalid --date value. Expected format: Y-m-d.');

            return null;
        }

        return $parsed->startOfDay();
    }
}
