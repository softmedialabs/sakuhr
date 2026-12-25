<?php

namespace App\Livewire\Attendance;

use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Clock In / Out')]
class ClockInOut extends Component
{
    use WithFileUploads;

    private const MAX_ATTEMPTS_PER_MINUTE = 10;

    public ?string $lat = null;

    public ?string $lng = null;

    public string $notes = '';

    /** @var TemporaryUploadedFile|null */
    public mixed $photo = null;

    public string $statusMessage = '';

    /**
     * Authorize access to the daily clock-in/out screen.
     */
    public function mount(): void
    {
        Gate::authorize('record', Attendance::class);
    }

    /**
     * Clear the selected selfie file before submitting.
     */
    public function clearPhoto(): void
    {
        $this->photo = null;
        $this->resetValidation('photo');
    }

    /**
     * Submit a clock-in request with rate limiting and service validation.
     */
    public function clockIn(AttendanceService $service): void
    {
        Gate::authorize('record', Attendance::class);

        $this->statusMessage = '';

        if (! $this->consumeRateLimit()) {
            return;
        }

        $employee = $this->resolveCurrentEmployee();

        if (! $employee instanceof Employee) {
            $this->addError('attendance', 'Your account is not linked to an employee profile.');

            return;
        }

        $service->clockIn($employee, [
            'lat' => $this->lat,
            'lng' => $this->lng,
            'photo' => $this->photo instanceof TemporaryUploadedFile ? $this->photo : null,
            'notes' => $this->notes,
        ]);

        $this->photo = null;
        $this->notes = '';
        $this->statusMessage = 'Clock-in recorded.';
    }

    /**
     * Submit a clock-out request with rate limiting and service validation.
     */
    public function clockOut(AttendanceService $service): void
    {
        Gate::authorize('record', Attendance::class);

        $this->statusMessage = '';

        if (! $this->consumeRateLimit()) {
            return;
        }

        $employee = $this->resolveCurrentEmployee();

        if (! $employee instanceof Employee) {
            $this->addError('attendance', 'Your account is not linked to an employee profile.');

            return;
        }

        $service->clockOut($employee, [
            'lat' => $this->lat,
            'lng' => $this->lng,
            'photo' => $this->photo instanceof TemporaryUploadedFile ? $this->photo : null,
            'notes' => $this->notes,
        ]);

        $this->photo = null;
        $this->notes = '';
        $this->statusMessage = 'Clock-out recorded.';
    }

    public function render(): View
    {
        Gate::authorize('record', Attendance::class);

        $settings = CompanySetting::query()->first();
        $configuredTimezone = $settings?->timezone;
        $timezone = is_string($configuredTimezone) && $configuredTimezone !== ''
            ? $configuredTimezone
            : 'Asia/Jakarta';

        $today = CarbonImmutable::now($timezone)->toDateString();
        $employee = $this->resolveCurrentEmployee();
        $todayAttendance = null;

        if ($employee instanceof Employee) {
            $todayAttendance = Attendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('date', $today)
                ->first();
        }

        $schedule = WorkSchedule::query()->where('is_active', true)->first();
        $policy = $settings?->attendance_location_policy === 'strict' ? 'strict' : 'flag';

        return view('livewire.attendance.clock-in-out', [
            'today' => $today,
            'timezone' => $timezone,
            'policy' => $policy,
            'officeRadius' => $settings?->office_radius_meters,
            'hasOfficeCoords' => $settings !== null
                && $settings->office_lat !== null
                && $settings->office_lng !== null
                && $settings->office_radius_meters !== null,
            'schedule' => $schedule,
            'todayAttendance' => $todayAttendance,
            'employeeName' => $employee?->full_name,
        ]);
    }

    /**
     * Enforce a per-user 10 attempts/minute rate limit on clock actions.
     */
    protected function consumeRateLimit(): bool
    {
        $userId = Auth::id();
        $key = 'attendance-clock:'.(string) $userId;

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS_PER_MINUTE)) {
            $seconds = RateLimiter::availableIn($key);
            $this->addError('attendance', "Too many clock attempts. Try again in {$seconds} second(s).");

            return false;
        }

        RateLimiter::hit($key, 60);

        return true;
    }

    /**
     * Resolve the non-sensitive employee summary linked to the authenticated user.
     */
    protected function resolveCurrentEmployee(): ?Employee
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->employee_id === null) {
            return null;
        }

        return Employee::query()
            ->select(['id', 'employee_code', 'full_name'])
            ->find($user->employee_id);
    }
}
