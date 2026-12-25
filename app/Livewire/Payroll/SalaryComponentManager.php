<?php

namespace App\Livewire\Payroll;

use App\Models\PayrollPeriod;
use App\Models\SalaryComponent;
use App\Support\Money;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Salary Components')]
class SalaryComponentManager extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $code = '';

    public string $type = 'earning';

    public string $default_amount = '0';

    public bool $is_active = true;

    public string $statusMessage = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);
    }

    /**
     * Load a salary component into the form for editing.
     */
    public function edit(int $componentId): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $component = SalaryComponent::query()->findOrFail($componentId);

        $this->resetValidation();
        $this->statusMessage = '';
        $this->errorMessage = '';
        $this->editingId = $component->id;
        $this->name = (string) $component->name;
        $this->code = (string) $component->code;
        $this->type = (string) $component->type;
        $this->default_amount = (string) $component->default_amount;
        $this->is_active = (bool) $component->is_active;
    }

    /**
     * Reset the form back to create mode.
     */
    public function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->code = '';
        $this->type = 'earning';
        $this->default_amount = '0';
        $this->is_active = true;
    }

    /**
     * Validate and save a salary component definition.
     */
    public function save(): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $this->statusMessage = '';
        $this->errorMessage = '';

        $data = validator([
            'name' => trim($this->name),
            'code' => strtoupper(trim($this->code)),
            'type' => trim($this->type),
            'default_amount' => trim($this->default_amount),
            'is_active' => $this->is_active,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'required',
                'string',
                'max:32',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('salary_components', 'code')->ignore($this->editingId),
            ],
            'type' => ['required', 'string', 'in:earning,deduction'],
            'default_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'is_active' => ['boolean'],
        ])->validate();

        $data['default_amount'] = Money::fromCents(Money::toCents($data['default_amount']));

        $component = $this->editingId !== null
            ? SalaryComponent::query()->findOrFail($this->editingId)
            : new SalaryComponent;
        $component->fill($data);
        $component->save();

        $wasEditing = $this->editingId !== null;
        $this->resetForm();
        $this->statusMessage = $wasEditing ? 'Salary component updated.' : 'Salary component created.';
    }

    /**
     * Toggle the active flag on a salary component.
     */
    public function toggleActive(int $componentId): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $this->statusMessage = '';
        $this->errorMessage = '';

        $component = SalaryComponent::query()->findOrFail($componentId);
        $component->is_active = ! $component->is_active;
        $component->save();

        $this->statusMessage = $component->is_active
            ? 'Salary component activated.'
            : 'Salary component deactivated.';
    }

    /**
     * Refuse deletion when any employee currently references this component.
     */
    public function delete(int $componentId): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $this->statusMessage = '';
        $this->errorMessage = '';

        $component = SalaryComponent::query()->findOrFail($componentId);

        if ($component->employeeSalaryComponents()->exists()) {
            $this->errorMessage = 'Cannot delete a salary component that is assigned to an employee.';

            return;
        }

        $component->delete();

        if ($this->editingId === $componentId) {
            $this->resetForm();
        }

        $this->statusMessage = 'Salary component deleted.';
    }

    public function render(): View
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $components = SalaryComponent::query()
            ->withCount('employeeSalaryComponents')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('livewire.payroll.salary-component-manager', [
            'components' => $components,
        ]);
    }
}
