<?php

namespace App\Livewire\Leave;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\LeaveService;
use App\Support\LeaveDayCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Request Leave')]
class LeaveRequestForm extends Component
{
    use WithFileUploads;

    public string $leave_type_id = '';

    public string $start_date = '';

    public string $end_date = '';

    public string $reason = '';

    public mixed $attachment = null;

    public function mount(): void
    {
        Gate::authorize('create', LeaveRequest::class);

        $firstLeaveTypeId = LeaveType::query()
            ->orderBy('name')
            ->value('id');

        if ($firstLeaveTypeId !== null) {
            $this->leave_type_id = (string) $firstLeaveTypeId;
        }
    }

    /**
     * Clear the currently staged attachment upload.
     */
    public function clearAttachment(): void
    {
        $this->attachment = null;
        $this->resetValidation('attachment');
    }

    /**
     * Submit the leave request via LeaveService and redirect to the request list.
     */
    public function submit(LeaveService $leaveService): void
    {
        Gate::authorize('create', LeaveRequest::class);

        $user = Auth::user();
        abort_unless($user instanceof User && $user->employee_id !== null, 403);

        $employee = Employee::query()->findOrFail($user->employee_id);

        $leaveService->submit($employee, [
            'leave_type_id' => $this->leave_type_id,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'reason' => $this->reason,
            'attachment' => $this->attachment,
        ]);

        session()->flash('leave_status', 'Leave request submitted and pending approval.');

        $this->redirectRoute('leave.index', navigate: true);
    }

    public function render(LeaveService $leaveService): View
    {
        Gate::authorize('create', LeaveRequest::class);

        $user = Auth::user();
        abort_unless($user instanceof User && $user->employee_id !== null, 403);

        $employeeId = $user->employee_id;
        $timezone = $this->resolveTimezone();
        $currentYear = CarbonImmutable::now($timezone)->year;
        $schedule = WorkSchedule::query()->where('is_active', true)->first();
        $leaveTypes = LeaveType::query()->orderBy('name')->get();
        $selectedLeaveType = ctype_digit($this->leave_type_id)
            ? $leaveTypes->firstWhere('id', (int) $this->leave_type_id)
            : null;

        $balances = LeaveBalance::query()
            ->with('leaveType:id,name,code,is_paid')
            ->where('employee_id', $employeeId)
            ->where('year', $currentYear)
            ->orderBy('leave_type_id')
            ->get()
            ->map(function (LeaveBalance $balance) use ($leaveService, $schedule, $employeeId, $currentYear): array {
                $pendingDays = $schedule instanceof WorkSchedule
                    ? ($leaveService->pendingDaysByYear($employeeId, $balance->leave_type_id, $schedule, [$currentYear])[$currentYear] ?? 0)
                    : 0;
                $available = max(0, (int) $balance->quota - (int) $balance->used - $pendingDays);

                return [
                    'leave_type' => $balance->leaveType->name ?? 'Unknown',
                    'code' => $balance->leaveType->code ?? '',
                    'quota' => (int) $balance->quota,
                    'used' => (int) $balance->used,
                    'pending' => $pendingDays,
                    'available' => $available,
                ];
            });

        $preview = $this->calculatePreview($schedule);

        return view('livewire.leave.leave-request-form', [
            'currentYear' => $currentYear,
            'leaveTypes' => $leaveTypes,
            'selectedLeaveType' => $selectedLeaveType,
            'balances' => $balances,
            'preview' => $preview,
            'hasActiveSchedule' => $schedule instanceof WorkSchedule,
        ]);
    }

    /**
     * Compute a live working-day preview broken down by calendar year.
     *
     * @return array{total: int, byYear: array<int, int>, error: string}
     */
    protected function calculatePreview(?WorkSchedule $schedule): array
    {
        if (! $schedule instanceof WorkSchedule) {
            return ['total' => 0, 'byYear' => [], 'error' => 'No active work schedule configured.'];
        }

        if (! $this->isValidDate($this->start_date) || ! $this->isValidDate($this->end_date)) {
            return ['total' => 0, 'byYear' => [], 'error' => ''];
        }

        if ($this->end_date < $this->start_date) {
            return ['total' => 0, 'byYear' => [], 'error' => 'End date must be on or after the start date.'];
        }

        $holidays = Holiday::query()
            ->whereDate('date', '>=', $this->start_date)
            ->whereDate('date', '<=', $this->end_date)
            ->get(['date'])
            ->map(fn (Holiday $holiday): string => Carbon::parse($holiday->date)->format('Y-m-d'))
            ->values()
            ->all();

        $byYear = LeaveDayCalculator::splitByYear(
            CarbonImmutable::parse($this->start_date),
            CarbonImmutable::parse($this->end_date),
            $schedule,
            $holidays,
        );

        return [
            'total' => array_sum($byYear),
            'byYear' => $byYear,
            'error' => '',
        ];
    }

    /**
     * Resolve the configured company timezone with a safe Jakarta fallback.
     */
    protected function resolveTimezone(): string
    {
        $configuredTimezone = CompanySetting::query()->value('timezone');

        return is_string($configuredTimezone) && $configuredTimezone !== ''
            ? $configuredTimezone
            : 'Asia/Jakarta';
    }

    /**
     * Verify a live-bound date string strictly matches the Y-m-d calendar format.
     */
    protected function isValidDate(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        return $parsed instanceof CarbonImmutable && $parsed->format('Y-m-d') === $value;
    }
}
