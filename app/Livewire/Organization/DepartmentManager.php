<?php

namespace App\Livewire\Organization;

use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Departments')]
class DepartmentManager extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $code = '';

    public string $parent_id = '';

    public string $manager_id = '';

    public string $statusMessage = '';

    public function mount(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);
    }

    /**
     * Load an existing department into the form for editing.
     */
    public function edit(int $departmentId): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $department = Department::query()->findOrFail($departmentId);

        $this->resetValidation();
        $this->statusMessage = '';
        $this->editingId = $department->id;
        $this->name = (string) $department->name;
        $this->code = (string) $department->code;
        $this->parent_id = $department->parent_id !== null ? (string) $department->parent_id : '';
        $this->manager_id = $department->manager_id !== null ? (string) $department->manager_id : '';
    }

    /**
     * Reset the department form to create mode.
     */
    public function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->code = '';
        $this->parent_id = '';
        $this->manager_id = '';
    }

    /**
     * Validate and persist a department while rejecting parent cycles.
     */
    public function save(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $this->statusMessage = '';

        $parentId = trim($this->parent_id);
        $managerId = trim($this->manager_id);

        $data = validator([
            'name' => trim($this->name),
            'code' => trim($this->code),
            'parent_id' => $parentId !== '' ? (int) $parentId : null,
            'manager_id' => $managerId !== '' ? (int) $managerId : null,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('departments', 'code')->ignore($this->editingId),
            ],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('departments', 'id'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($this->editingId === null || $value === null) {
                        return;
                    }

                    $candidateId = (int) $value;

                    if ($this->wouldCreateCycle($this->editingId, $candidateId)) {
                        $fail('A department cannot be assigned to itself or one of its descendants.');
                    }
                },
            ],
            'manager_id' => ['nullable', 'integer', Rule::exists('employees', 'id')],
        ])->validate();

        $department = $this->editingId !== null
            ? Department::query()->findOrFail($this->editingId)
            : new Department;
        $department->fill($data);
        $department->save();

        $wasEditing = $this->editingId !== null;
        $this->resetForm();
        $this->statusMessage = $wasEditing ? 'Department updated.' : 'Department created.';
    }

    /**
     * Delete a department record.
     */
    public function delete(int $departmentId): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $department = Department::query()->findOrFail($departmentId);
        $department->delete();

        if ($this->editingId === $departmentId) {
            $this->resetForm();
        }

        $this->statusMessage = 'Department deleted.';
    }

    public function render(): View
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $departments = Department::query()
            ->with(['parent:id,name', 'manager:id,full_name'])
            ->withCount('employees')
            ->orderBy('name')
            ->get();

        $employees = Employee::query()
            ->select(['id', 'full_name', 'employee_code'])
            ->orderBy('full_name')
            ->get();

        return view('livewire.organization.department-manager', [
            'departments' => $departments,
            'employees' => $employees,
        ]);
    }

    /**
     * Detect whether assigning candidateParentId as parent of departmentId introduces a cycle.
     */
    protected function wouldCreateCycle(int $departmentId, int $candidateParentId): bool
    {
        $visited = [];
        $currentId = $candidateParentId;

        while ($currentId !== null) {
            if ($currentId === $departmentId || in_array($currentId, $visited, true)) {
                return true;
            }

            $visited[] = $currentId;
            $parentId = Department::query()->whereKey($currentId)->value('parent_id');
            $currentId = $parentId !== null ? (int) $parentId : null;
        }

        return false;
    }
}
