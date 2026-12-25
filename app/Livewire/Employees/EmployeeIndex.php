<?php

namespace App\Livewire\Employees;

use App\Contracts\VisibilityScopeContract;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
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
#[Title('Employees')]
class EmployeeIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $departmentFilter = '';

    public string $statusFilter = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Employee::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDepartmentFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->departmentFilter = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    public function render(VisibilityScopeContract $scope): View
    {
        Gate::authorize('viewAny', Employee::class);

        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        // Select only non-sensitive directory columns so PII never leaves the query layer.
        /** @var Builder<Model> $baseQuery */
        $baseQuery = Employee::query()->select([
            'id',
            'employee_code',
            'full_name',
            'email',
            'phone',
            'department_id',
            'job_position_id',
            'manager_id',
            'join_date',
            'employment_status',
            'resigned_at',
        ]);

        $query = $scope->apply($baseQuery, $user, 'employees')
            ->with(['department:id,name', 'jobPosition:id,name']);

        $term = trim($this->search);

        if ($term !== '') {
            $likeTerm = '%'.$term.'%';

            $query->where(function (Builder $nested) use ($likeTerm): void {
                $nested->where('full_name', 'like', $likeTerm)
                    ->orWhere('employee_code', 'like', $likeTerm)
                    ->orWhere('email', 'like', $likeTerm);
            });
        }

        if ($this->departmentFilter !== '') {
            $query->where('department_id', (int) $this->departmentFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('employment_status', $this->statusFilter);
        }

        $employees = $query
            ->orderBy('full_name')
            ->paginate(15);

        $departments = Department::query()
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get();

        return view('livewire.employees.employee-index', [
            'employees' => $employees,
            'departments' => $departments,
            'canCreate' => Gate::allows('create', Employee::class),
            'hasFilters' => $term !== '' || $this->departmentFilter !== '' || $this->statusFilter !== '',
        ]);
    }
}
