<?php

namespace App\Livewire\Settings;

use App\Models\CompanySetting;
use App\Models\Holiday;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Holidays')]
class HolidayManager extends Component
{
    public ?int $editingId = null;

    public string $date = '';

    public string $name = '';

    public bool $is_national = true;

    public string $statusMessage = '';

    public function mount(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);
    }

    /**
     * Load a holiday into the form for editing.
     */
    public function edit(int $holidayId): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $holiday = Holiday::query()->findOrFail($holidayId);

        $this->resetValidation();
        $this->statusMessage = '';
        $this->editingId = $holiday->id;
        $this->date = Carbon::parse($holiday->date)->format('Y-m-d');
        $this->name = (string) $holiday->name;
        $this->is_national = (bool) $holiday->is_national;
    }

    /**
     * Reset the holiday form back to create mode.
     */
    public function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->date = '';
        $this->name = '';
        $this->is_national = true;
    }

    /**
     * Validate and save a holiday with a unique calendar date.
     */
    public function save(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $this->statusMessage = '';

        $data = validator([
            'date' => trim($this->date),
            'name' => trim($this->name),
            'is_national' => $this->is_national,
        ], [
            'date' => [
                'required',
                'date_format:Y-m-d',
                // Use whereDate so uniqueness works identically when SQLite stores midnight timestamps.
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || $value === '') {
                        return;
                    }

                    $exists = Holiday::query()
                        ->whereDate('date', $value)
                        ->when($this->editingId !== null, fn (Builder $query) => $query->whereKeyNot($this->editingId))
                        ->exists();

                    if ($exists) {
                        $fail('A holiday is already registered on this date.');
                    }
                },
            ],
            'name' => ['required', 'string', 'max:255'],
            'is_national' => ['boolean'],
        ])->validate();

        $holiday = $this->editingId !== null
            ? Holiday::query()->findOrFail($this->editingId)
            : new Holiday;
        $holiday->fill($data);
        $holiday->save();

        $wasEditing = $this->editingId !== null;
        $this->resetForm();
        $this->statusMessage = $wasEditing ? 'Holiday updated.' : 'Holiday created.';
    }

    /**
     * Remove a holiday entry.
     */
    public function delete(int $holidayId): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $holiday = Holiday::query()->findOrFail($holidayId);
        $holiday->delete();

        if ($this->editingId === $holidayId) {
            $this->resetForm();
        }

        $this->statusMessage = 'Holiday deleted.';
    }

    public function render(): View
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $holidays = Holiday::query()
            ->orderBy('date')
            ->get();

        return view('livewire.settings.holiday-manager', [
            'holidays' => $holidays,
        ]);
    }
}
