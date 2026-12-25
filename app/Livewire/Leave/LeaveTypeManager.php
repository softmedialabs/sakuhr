<?php

namespace App\Livewire\Leave;

use App\Models\CompanySetting;
use App\Models\LeaveType;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Leave Types')]
class LeaveTypeManager extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $code = '';

    public string $annual_quota = '12';

    public bool $is_paid = true;

    public bool $requires_attachment = false;

    public string $statusMessage = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);
    }

    /**
     * Load a leave type into the form for editing.
     */
    public function edit(int $leaveTypeId): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $leaveType = LeaveType::query()->findOrFail($leaveTypeId);

        $this->resetValidation();
        $this->statusMessage = '';
        $this->errorMessage = '';
        $this->editingId = $leaveType->id;
        $this->name = (string) $leaveType->name;
        $this->code = (string) $leaveType->code;
        $this->annual_quota = (string) $leaveType->annual_quota;
        $this->is_paid = (bool) $leaveType->is_paid;
        $this->requires_attachment = (bool) $leaveType->requires_attachment;
    }

    /**
     * Reset the leave type form back to create mode.
     */
    public function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->code = '';
        $this->annual_quota = '12';
        $this->is_paid = true;
        $this->requires_attachment = false;
    }

    /**
     * Validate and save a leave type configuration.
     */
    public function save(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $this->statusMessage = '';
        $this->errorMessage = '';

        $data = validator([
            'name' => trim($this->name),
            'code' => strtoupper(trim($this->code)),
            'annual_quota' => trim($this->annual_quota),
            'is_paid' => $this->is_paid,
            'requires_attachment' => $this->requires_attachment,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:32',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('leave_types', 'code')->ignore($this->editingId),
            ],
            'annual_quota' => ['required', 'integer', 'min:0', 'max:366'],
            'is_paid' => ['boolean'],
            'requires_attachment' => ['boolean'],
        ])->validate();

        $leaveType = $this->editingId !== null
            ? LeaveType::query()->findOrFail($this->editingId)
            : new LeaveType;
        $leaveType->fill($data);
        $leaveType->save();

        $wasEditing = $this->editingId !== null;
        $this->resetForm();
        $this->statusMessage = $wasEditing ? 'Leave type updated.' : 'Leave type created.';
    }

    /**
     * Remove a leave type when no historical leave requests depend on it.
     */
    public function delete(int $leaveTypeId): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $this->statusMessage = '';
        $this->errorMessage = '';

        $leaveType = LeaveType::query()->findOrFail($leaveTypeId);

        if ($leaveType->leaveRequests()->exists() || $leaveType->leaveBalances()->exists()) {
            $this->errorMessage = 'Cannot delete a leave type that has existing leave requests or balances.';

            return;
        }

        $leaveType->delete();

        if ($this->editingId === $leaveTypeId) {
            $this->resetForm();
        }

        $this->statusMessage = 'Leave type deleted.';
    }

    public function render(): View
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $leaveTypes = LeaveType::query()
            ->withCount(['leaveRequests', 'leaveBalances'])
            ->orderBy('name')
            ->get();

        return view('livewire.leave.leave-type-manager', [
            'leaveTypes' => $leaveTypes,
        ]);
    }
}
