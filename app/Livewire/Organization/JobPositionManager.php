<?php

namespace App\Livewire\Organization;

use App\Models\CompanySetting;
use App\Models\JobPosition;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Job positions')]
class JobPositionManager extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $code = '';

    public string $level = '';

    public string $statusMessage = '';

    public function mount(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);
    }

    /**
     * Load an existing job position into the form for editing.
     */
    public function edit(int $positionId): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $position = JobPosition::query()->findOrFail($positionId);

        $this->resetValidation();
        $this->statusMessage = '';
        $this->editingId = $position->id;
        $this->name = (string) $position->name;
        $this->code = (string) $position->code;
        $this->level = (string) ($position->level ?? '');
    }

    /**
     * Reset the job position form back to create mode.
     */
    public function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->code = '';
        $this->level = '';
    }

    /**
     * Validate and save a job position record.
     */
    public function save(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $this->statusMessage = '';

        $level = trim($this->level);

        $data = validator([
            'name' => trim($this->name),
            'code' => trim($this->code),
            'level' => $level !== '' ? $level : null,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('job_positions', 'code')->ignore($this->editingId),
            ],
            'level' => ['nullable', 'string', 'max:50'],
        ])->validate();

        $position = $this->editingId !== null
            ? JobPosition::query()->findOrFail($this->editingId)
            : new JobPosition;
        $position->fill($data);
        $position->save();

        $wasEditing = $this->editingId !== null;
        $this->resetForm();
        $this->statusMessage = $wasEditing ? 'Job position updated.' : 'Job position created.';
    }

    /**
     * Delete a job position record.
     */
    public function delete(int $positionId): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $position = JobPosition::query()->findOrFail($positionId);
        $position->delete();

        if ($this->editingId === $positionId) {
            $this->resetForm();
        }

        $this->statusMessage = 'Job position deleted.';
    }

    public function render(): View
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $positions = JobPosition::query()
            ->withCount('employees')
            ->orderBy('name')
            ->get();

        return view('livewire.organization.job-position-manager', [
            'positions' => $positions,
        ]);
    }
}
