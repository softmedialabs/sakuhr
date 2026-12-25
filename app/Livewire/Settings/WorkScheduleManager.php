<?php

namespace App\Livewire\Settings;

use App\Models\CompanySetting;
use App\Models\WorkSchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Work schedules')]
class WorkScheduleManager extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    /** @var array<int, int|string> */
    public array $work_days = [1, 2, 3, 4, 5];

    public string $clock_in_time = '08:00';

    public string $clock_out_time = '17:00';

    public string $late_tolerance_minutes = '0';

    public bool $is_active = true;

    public string $statusMessage = '';

    public function mount(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);
    }

    /**
     * Load an existing work schedule into the form for editing.
     */
    public function edit(int $scheduleId): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $schedule = WorkSchedule::query()->findOrFail($scheduleId);

        $this->resetValidation();
        $this->statusMessage = '';
        $this->editingId = $schedule->id;
        $this->name = (string) $schedule->name;
        $rawWorkDays = $schedule->getAttribute('work_days');
        $this->work_days = is_array($rawWorkDays)
            ? array_values(array_map('intval', $rawWorkDays))
            : [];
        $this->clock_in_time = substr((string) $schedule->clock_in_time, 0, 5);
        $this->clock_out_time = substr((string) $schedule->clock_out_time, 0, 5);
        $this->late_tolerance_minutes = (string) $schedule->late_tolerance_minutes;
        $this->is_active = (bool) $schedule->is_active;
    }

    /**
     * Reset the schedule form to create mode.
     */
    public function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->work_days = [1, 2, 3, 4, 5];
        $this->clock_in_time = '08:00';
        $this->clock_out_time = '17:00';
        $this->late_tolerance_minutes = '0';
        $this->is_active = true;
    }

    /**
     * Validate and save a work schedule, enforcing a single active default schedule.
     */
    public function save(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $this->statusMessage = '';

        $normalizedDays = array_values(array_unique(array_map('intval', $this->work_days)));
        sort($normalizedDays);

        $data = validator([
            'name' => trim($this->name),
            'work_days' => $normalizedDays,
            'clock_in_time' => trim($this->clock_in_time),
            'clock_out_time' => trim($this->clock_out_time),
            'late_tolerance_minutes' => trim($this->late_tolerance_minutes),
            'is_active' => $this->is_active,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['integer', 'between:1,7'],
            'clock_in_time' => ['required', 'date_format:H:i'],
            'clock_out_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ])->validate();

        DB::transaction(function () use ($data): void {
            $schedule = $this->editingId !== null
                ? WorkSchedule::query()->findOrFail($this->editingId)
                : new WorkSchedule;

            // Only one default work schedule may be active at a time.
            if ($data['is_active']) {
                WorkSchedule::query()
                    ->where('is_active', true)
                    ->when($schedule->exists, fn ($query) => $query->whereKeyNot($schedule->id))
                    ->update(['is_active' => false]);
            }

            $schedule->fill($data);
            $schedule->save();
        });

        $wasEditing = $this->editingId !== null;
        $this->resetForm();
        $this->statusMessage = $wasEditing ? 'Work schedule updated.' : 'Work schedule created.';
    }

    /**
     * Delete a work schedule record.
     */
    public function delete(int $scheduleId): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $schedule = WorkSchedule::query()->findOrFail($scheduleId);
        $schedule->delete();

        if ($this->editingId === $scheduleId) {
            $this->resetForm();
        }

        $this->statusMessage = 'Work schedule deleted.';
    }

    public function render(): View
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $schedules = WorkSchedule::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('livewire.settings.work-schedule-manager', [
            'schedules' => $schedules,
            'dayOptions' => $this->dayOptions(),
        ]);
    }

    /**
     * Return ISO-8601 weekday labels indexed 1 through 7.
     *
     * @return array<int, string>
     */
    protected function dayOptions(): array
    {
        return [
            1 => 'Mon',
            2 => 'Tue',
            3 => 'Wed',
            4 => 'Thu',
            5 => 'Fri',
            6 => 'Sat',
            7 => 'Sun',
        ];
    }
}
