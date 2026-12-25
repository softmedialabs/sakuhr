<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-base-content">Employees</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Browse employee profiles, departments, and employment status within your access scope.
            </p>
        </div>

        @if ($canCreate)
            <a
                href="{{ route('employees.create') }}"
                wire:navigate
                class="btn btn-primary min-h-11 no-underline"
            >
                Add employee
            </a>
        @endif
    </div>

    @if (session('status'))
        <div role="status" class="alert border border-status-present/25 bg-status-present-bg text-sm font-medium text-status-present">
            {{ session('status') }}
        </div>
    @endif

    <section aria-label="Employee directory" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="grid grid-cols-1 gap-4 border-b border-base-300 p-5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <label for="employee-search" class="block text-xs font-medium text-ink-muted">Search</label>
                <input
                    id="employee-search"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Name, code, or email"
                    class="input input-bordered mt-1 min-h-11 w-full bg-surface-subtle"
                >
            </div>

            <div>
                <label for="employee-department-filter" class="block text-xs font-medium text-ink-muted">Department</label>
                <select
                    id="employee-department-filter"
                    wire:model.live="departmentFilter"
                    class="select select-bordered mt-1 min-h-11 w-full bg-surface-subtle"
                >
                    <option value="">All departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="employee-status-filter" class="block text-xs font-medium text-ink-muted">Status</label>
                <select
                    id="employee-status-filter"
                    wire:model.live="statusFilter"
                    class="select select-bordered mt-1 min-h-11 w-full bg-surface-subtle"
                >
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="probation">Probation</option>
                    <option value="resigned">Resigned</option>
                </select>
            </div>
        </div>

        <div wire:loading class="border-b border-base-300 bg-surface-subtle px-5 py-2.5 text-xs font-medium text-primary">
            Filtering employees...
        </div>

        @if ($hasFilters)
            <div class="flex items-center justify-between gap-3 border-b border-base-300 bg-surface-subtle px-5 py-2.5 text-xs text-ink-muted">
                <span>Showing <span class="font-semibold tabular-nums text-base-content">{{ $employees->total() }}</span> matching record(s).</span>
                <button
                    type="button"
                    wire:click="clearFilters"
                    class="btn btn-ghost btn-xs min-h-8 text-primary hover:bg-teal-soft"
                >
                    Clear filters
                </button>
            </div>
        @endif

        @if ($employees->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-sm font-medium text-base-content">
                    {{ $hasFilters ? 'No employees match the current filters.' : 'No employees found in your access scope.' }}
                </p>
                <p class="mt-1 text-xs text-ink-muted">
                    @if ($hasFilters)
                        Adjust or clear the search and filter fields to see more records.
                    @elseif ($canCreate)
                        Add your first employee to populate the directory.
                    @else
                        Contact an HR administrator if team assignments need updating.
                    @endif
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table min-w-[44rem]">
                    <thead>
                        <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                            <th scope="col" class="px-5 py-3">Employee</th>
                            <th scope="col" class="px-5 py-3">Code</th>
                            <th scope="col" class="px-5 py-3">Department</th>
                            <th scope="col" class="px-5 py-3">Position</th>
                            <th scope="col" class="px-5 py-3">Join date</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            @php
                                $statusClasses = match ((string) $employee->employment_status) {
                                    'active' => 'bg-status-present-bg text-status-present',
                                    'probation' => 'bg-status-pending-bg text-status-pending',
                                    'resigned' => 'bg-status-absent-bg text-status-absent',
                                    default => 'bg-surface-subtle text-ink-muted',
                                };
                            @endphp
                            <tr class="hover:bg-base-200/50">
                                <td class="px-5 py-3">
                                    <a
                                        href="{{ route('employees.show', $employee) }}"
                                        wire:navigate
                                        class="font-medium text-base-content no-underline hover:text-primary"
                                    >
                                        {{ $employee->full_name }}
                                    </a>
                                    @if ($employee->email)
                                        <p class="text-xs text-ink-muted">{{ $employee->email }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $employee->employee_code }}</td>
                                <td class="px-5 py-3 text-ink-muted">{{ $employee->department?->name ?? '-' }}</td>
                                <td class="px-5 py-3 text-ink-muted">{{ $employee->jobPosition?->name ?? '-' }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $employee->join_date->format('Y-m-d') }}</td>
                                <td class="px-5 py-3">
                                    <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $statusClasses }}">
                                        {{ ucfirst((string) $employee->employment_status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a
                                            href="{{ route('employees.show', $employee) }}"
                                            wire:navigate
                                            class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content no-underline hover:border-primary hover:bg-base-100 hover:text-primary"
                                        >
                                            View
                                        </a>
                                        @if ($canCreate)
                                            <a
                                                href="{{ route('employees.edit', $employee) }}"
                                                wire:navigate
                                                class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content no-underline hover:border-primary hover:bg-base-100 hover:text-primary"
                                            >
                                                Edit
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($employees->hasPages())
                <div class="border-t border-base-300 px-5 py-4">
                    {{ $employees->links() }}
                </div>
            @endif
        @endif
    </section>
</div>
