<?php

namespace App\Livewire\Leave;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Leave Balances')]
class LeaveBalanceManager extends Component
{
    use WithPagination;

    public ?int $editingId = null;

    public string $yearFilter = '';

    public string $leaveTypeFilter = '';

    public string $employee_id = '';

    public string $leave_type_id = '';

    public string $year = '';

    public string $quota = '12';

    public string $statusMessage = '';

    public function mount(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $currentYear = (string) CarbonImmutable::now($this->resolveTimezone())->year;
        $this->yearFilter = $currentYear;
        $this->year = $currentYear;
    }

    public function updatedYearFilter(): void
    {
        $this->resetPage();
    }

    public function updatedLeaveTypeFilter(): void
    {
        $this->resetPage();
    }

    /**
     * Load an existing leave balance row into the form for editing.
     */
    public function edit(int $balanceId): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $balance = LeaveBalance::query()->findOrFail($balanceId);

        $this->resetValidation();
        $this->statusMessage = '';
        $this->editingId = $balance->id;
        $this->employee_id = (string) $balance->employee_id;
        $this->leave_type_id = (string) $balance->leave_type_id;
        $this->year = (string) $balance->year;
        $this->quota = (string) $balance->quota;
    }

    /**
     * Reset the balance form back to create mode.
     */
    public function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->employee_id = '';
        $this->leave_type_id = '';
        $this->year = $this->validYear($this->yearFilter)
            ? $this->yearFilter
            : (string) CarbonImmutable::now($this->resolveTimezone())->year;
        $this->quota = '12';
    }

    /**
     * Validate and create or update a leave balance quota for an employee, type, and year.
     */
    public function save(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $this->statusMessage = '';

        $data = validator([
            'employee_id' => trim($this->employee_id),
            'leave_type_id' => trim($this->leave_type_id),
            'year' => trim($this->year),
            'quota' => trim($this->quota),
        ], [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'quota' => ['required', 'integer', 'min:0', 'max:366'],
        ])->validate();

        $balance = $this->editingId !== null
            ? LeaveBalance::query()->findOrFail($this->editingId)
            : LeaveBalance::query()->firstOrNew([
                'employee_id' => (int) $data['employee_id'],
                'leave_type_id' => (int) $data['leave_type_id'],
                'year' => (int) $data['year'],
            ]);

        $conflict = LeaveBalance::query()
            ->where('employee_id', (int) $data['employee_id'])
            ->where('leave_type_id', (int) $data['leave_type_id'])
            ->where('year', (int) $data['year'])
            ->when($balance->exists, fn ($query) => $query->whereKeyNot($balance->id))
            ->exists();

        if ($conflict) {
            $this->addError('year', 'A leave balance already exists for this employee, type, and year.');

            return;
        }

        $wasExisting = $balance->exists;

        $balance->fill([
            'employee_id' => (int) $data['employee_id'],
            'leave_type_id' => (int) $data['leave_type_id'],
            'year' => (int) $data['year'],
            'quota' => (int) $data['quota'],
        ]);

        if (! $wasExisting) {
            $balance->used = 0;
        }

        $balance->save();

        $this->yearFilter = (string) $balance->year;
        $this->resetForm();
        $this->statusMessage = $wasExisting ? 'Leave balance updated.' : 'Leave balance created.';
    }

    public function render(): View
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $validYear = $this->validYear($this->yearFilter) ? (int) $this->yearFilter : null;
        $validTypeId = ctype_digit($this->leaveTypeFilter) ? (int) $this->leaveTypeFilter : null;

        $query = LeaveBalance::query()
            ->with([
                'employee:id,employee_code,full_name',
                'leaveType:id,name,code',
            ]);

        if ($validYear !== null) {
            $query->where('year', $validYear);
        }

        if ($validTypeId !== null) {
            $query->where('leave_type_id', $validTypeId);
        }

        $balances = $query
            ->orderByDesc('year')
            ->orderBy('employee_id')
            ->orderBy('leave_type_id')
            ->paginate(15);

        $employees = Employee::query()
            ->orderBy('full_name')
            ->get(['id', 'employee_code', 'full_name']);

        $leaveTypes = LeaveType::query()
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'annual_quota']);

        return view('livewire.leave.leave-balance-manager', [
            'balances' => $balances,
            'employees' => $employees,
            'leaveTypes' => $leaveTypes,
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
     * Verify a live-bound year filter is a four-digit year inside supported bounds.
     */
    protected function validYear(string $value): bool
    {
        if (! preg_match('/^\d{4}$/', $value)) {
            return false;
        }

        $year = (int) $value;

        return $year >= 2000 && $year <= 2100;
    }
}
