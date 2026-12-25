<?php

namespace App\Livewire\Attendance;

use App\Contracts\VisibilityScopeContract;
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Attendance')]
class AttendanceIndex extends Component
{
    use WithPagination;

    /**
     * @var list<string>
     */
    private const ALLOWED_STATUSES = ['present', 'late', 'absent', 'leave'];

    public string $startDate = '';

    public string $endDate = '';

    public string $statusFilter = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Attendance::class);

        [$defaultStart, $defaultEnd] = $this->defaultDateRange($this->resolveTimezone());
        $this->startDate = $defaultStart;
        $this->endDate = $defaultEnd;
    }

    public function updatedStartDate(): void
    {
        $this->resetPage();
    }

    public function updatedEndDate(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        [$defaultStart, $defaultEnd] = $this->defaultDateRange($this->resolveTimezone());
        $this->startDate = $defaultStart;
        $this->endDate = $defaultEnd;
        $this->statusFilter = '';
        $this->resetPage();
    }

    public function render(VisibilityScopeContract $scope): View
    {
        Gate::authorize('viewAny', Attendance::class);

        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $timezone = $this->resolveTimezone();
        [$defaultStart, $defaultEnd] = $this->defaultDateRange($timezone);

        $validStart = $this->isValidDate($this->startDate) ? $this->startDate : null;
        $validEnd = $this->isValidDate($this->endDate) ? $this->endDate : null;
        $validStatus = in_array($this->statusFilter, self::ALLOWED_STATUSES, true)
            ? $this->statusFilter
            : null;

        /** @var Builder<Model> $baseQuery */
        $baseQuery = Attendance::query()->select([
            'id',
            'employee_id',
            'date',
            'clock_in_at',
            'clock_out_at',
            'clock_in_photo_path',
            'clock_out_photo_path',
            'status',
            'is_flagged_location',
            'notes',
        ]);

        $query = $scope->apply($baseQuery, $user, 'attendances')
            ->with([
                'employee:id,employee_code,full_name,department_id',
                'employee.department:id,name',
            ]);

        if ($validStart !== null) {
            $query->whereDate('date', '>=', $validStart);
        }

        if ($validEnd !== null) {
            $query->whereDate('date', '<=', $validEnd);
        }

        if ($validStatus !== null) {
            $query->where('status', $validStatus);
        }

        $attendances = $query
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15);

        $hasFilters = $validStatus !== null
            || ($validStart !== null && $validStart !== $defaultStart)
            || ($validEnd !== null && $validEnd !== $defaultEnd);

        $canExport = Gate::allows('export', Attendance::class);

        return view('livewire.attendance.attendance-index', [
            'attendances' => $attendances,
            'timezone' => $timezone,
            'canExport' => $canExport,
            'hasFilters' => $hasFilters,
            'exportParams' => [
                'start' => $validStart ?? $defaultStart,
                'end' => $validEnd ?? $defaultEnd,
            ],
        ]);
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
     * Compute the default current-month date range in the company timezone.
     *
     * @return array{0: string, 1: string}
     */
    protected function defaultDateRange(string $timezone): array
    {
        $today = CarbonImmutable::now($timezone)->startOfDay();

        return [$today->startOfMonth()->toDateString(), $today->toDateString()];
    }

    /**
     * Verify a live-bound date filter strictly matches the Y-m-d calendar format.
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
