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

    public string $startDate = '';

    public string $endDate = '';

    public string $statusFilter = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Attendance::class);

        [$defaultStart, $defaultEnd] = $this->defaultDateRange();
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
        [$defaultStart, $defaultEnd] = $this->defaultDateRange();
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

        if ($this->startDate !== '') {
            $query->whereDate('date', '>=', $this->startDate);
        }

        if ($this->endDate !== '') {
            $query->whereDate('date', '<=', $this->endDate);
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        $attendances = $query
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15);

        [$defaultStart, $defaultEnd] = $this->defaultDateRange();
        $hasFilters = $this->statusFilter !== ''
            || $this->startDate !== $defaultStart
            || $this->endDate !== $defaultEnd;

        $canExport = Gate::allows('export', Attendance::class);

        return view('livewire.attendance.attendance-index', [
            'attendances' => $attendances,
            'timezone' => $timezone,
            'canExport' => $canExport,
            'hasFilters' => $hasFilters,
            'exportParams' => [
                'start' => $this->startDate !== '' ? $this->startDate : $defaultStart,
                'end' => $this->endDate !== '' ? $this->endDate : $defaultEnd,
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
    protected function defaultDateRange(): array
    {
        $today = CarbonImmutable::now($this->resolveTimezone())->startOfDay();

        return [$today->startOfMonth()->toDateString(), $today->toDateString()];
    }
}
