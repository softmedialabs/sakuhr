<?php

namespace App\Livewire\Employees;

use App\Events\EmployeeCreated;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\JobPosition;
use App\Support\BlindIndex;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class EmployeeForm extends Component
{
    public ?int $employeeId = null;

    public string $employee_code = '';

    public string $full_name = '';

    public string $email = '';

    public string $phone = '';

    public string $nik = '';

    public string $department_id = '';

    public string $job_position_id = '';

    public string $manager_id = '';

    public string $join_date = '';

    public string $employment_status = 'active';

    public string $resigned_at = '';

    public string $basic_salary = '0';

    public string $bank_name = '';

    public string $bank_account_number = '';

    public string $bank_account_holder = '';

    /**
     * Authorize HR admin access and load existing values when editing.
     */
    public function mount(?Employee $employee = null): void
    {
        if ($employee !== null && $employee->exists) {
            Gate::authorize('update', $employee);

            $this->employeeId = $employee->id;
            $this->employee_code = (string) $employee->employee_code;
            $this->full_name = (string) $employee->full_name;
            $this->email = (string) ($employee->email ?? '');
            $this->phone = (string) ($employee->phone ?? '');
            $this->nik = (string) ($employee->nik ?? '');
            $this->department_id = $employee->department_id !== null ? (string) $employee->department_id : '';
            $this->job_position_id = $employee->job_position_id !== null ? (string) $employee->job_position_id : '';
            $this->manager_id = $employee->manager_id !== null ? (string) $employee->manager_id : '';
            $this->join_date = Carbon::parse($employee->join_date)->format('Y-m-d');
            $this->employment_status = (string) $employee->employment_status;
            $this->resigned_at = $employee->resigned_at !== null
                ? Carbon::parse($employee->resigned_at)->format('Y-m-d')
                : '';
            $this->basic_salary = (string) $employee->basic_salary;
            $this->bank_name = (string) ($employee->bank_name ?? '');
            $this->bank_account_number = (string) ($employee->bank_account_number ?? '');
            $this->bank_account_holder = (string) ($employee->bank_account_holder ?? '');

            return;
        }

        Gate::authorize('create', Employee::class);
        $timezone = CompanySetting::query()->value('timezone') ?: (string) config('app.timezone', 'UTC');
        $this->join_date = now((string) $timezone)->toDateString();
    }

    /**
     * Validate normalized fields, persist the employee, and dispatch EmployeeCreated on create.
     */
    public function save(): mixed
    {
        $isEditing = $this->employeeId !== null;
        $employee = $isEditing
            ? Employee::query()->findOrFail($this->employeeId)
            : new Employee;

        if ($isEditing) {
            Gate::authorize('update', $employee);
        } else {
            Gate::authorize('create', Employee::class);
        }

        $email = $this->nullableTrim($this->email);
        $phone = $this->nullableTrim($this->phone);
        $nik = $this->nullableTrim($this->nik);
        $departmentId = $this->nullableTrim($this->department_id);
        $jobPositionId = $this->nullableTrim($this->job_position_id);
        $managerId = $this->nullableTrim($this->manager_id);
        $resignedAt = $this->nullableTrim($this->resigned_at);
        $bankName = $this->nullableTrim($this->bank_name);
        $bankAccountNumber = $this->nullableTrim($this->bank_account_number);
        $bankAccountHolder = $this->nullableTrim($this->bank_account_holder);

        $data = validator([
            'employee_code' => trim($this->employee_code),
            'full_name' => trim($this->full_name),
            'email' => $email,
            'phone' => $phone,
            'nik' => $nik,
            'department_id' => $departmentId !== null ? (int) $departmentId : null,
            'job_position_id' => $jobPositionId !== null ? (int) $jobPositionId : null,
            'manager_id' => $managerId !== null ? (int) $managerId : null,
            'join_date' => trim($this->join_date),
            'employment_status' => $this->employment_status,
            'resigned_at' => $resignedAt,
            'basic_salary' => trim($this->basic_salary),
            'bank_name' => $bankName,
            'bank_account_number' => $bankAccountNumber,
            'bank_account_holder' => $bankAccountHolder,
        ], [
            'employee_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('employees', 'employee_code')->ignore($this->employeeId),
            ],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('employees', 'email')->ignore($this->employeeId),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'nik' => [
                'nullable',
                'string',
                'max:50',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || $value === '') {
                        return;
                    }

                    $hash = BlindIndex::hash($value);

                    if ($hash === null) {
                        return;
                    }

                    $exists = Employee::query()
                        ->where('nik_hash', $hash)
                        ->when($this->employeeId !== null, fn (Builder $query) => $query->whereKeyNot($this->employeeId))
                        ->exists();

                    if ($exists) {
                        $fail('This NIK is already registered to another employee.');
                    }
                },
            ],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'job_position_id' => ['nullable', 'integer', Rule::exists('job_positions', 'id')],
            'manager_id' => [
                'nullable',
                'integer',
                Rule::exists('employees', 'id'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($this->employeeId !== null && $value !== null && (int) $value === $this->employeeId) {
                        $fail('An employee cannot be assigned as their own manager.');
                    }
                },
            ],
            'join_date' => ['required', 'date_format:Y-m-d'],
            'employment_status' => ['required', 'string', 'in:active,probation,resigned'],
            'resigned_at' => ['nullable', 'date_format:Y-m-d'],
            'basic_salary' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:100'],
            'bank_account_holder' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $employee->fill($data);
        $employee->save();

        if (! $isEditing) {
            EmployeeCreated::dispatch($employee);
            session()->flash('status', 'Employee created.');

            return $this->redirectRoute('employees.index', navigate: true);
        }

        session()->flash('status', 'Employee updated.');

        return $this->redirectRoute('employees.show', ['employee' => $employee], navigate: true);
    }

    public function render(): View
    {
        $employee = $this->employeeId !== null
            ? Employee::query()->findOrFail($this->employeeId)
            : null;

        if ($employee !== null) {
            Gate::authorize('update', $employee);
        } else {
            Gate::authorize('create', Employee::class);
        }

        $departments = Department::query()->select(['id', 'name'])->orderBy('name')->get();
        $positions = JobPosition::query()->select(['id', 'name'])->orderBy('name')->get();
        $managers = Employee::query()
            ->select(['id', 'full_name', 'employee_code'])
            ->when($this->employeeId !== null, fn (Builder $query) => $query->whereKeyNot($this->employeeId))
            ->orderBy('full_name')
            ->get();

        return view('livewire.employees.employee-form', [
            'employee' => $employee,
            'isEditing' => $employee !== null,
            'departments' => $departments,
            'positions' => $positions,
            'managers' => $managers,
        ])->title($employee !== null ? 'Edit employee' : 'Add employee');
    }

    /**
     * Normalize an empty or whitespace-only string to null.
     */
    protected function nullableTrim(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
