<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Employees</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Browse employee profiles, departments, and employment status within your access scope.
            </p>
        </div>

        @if ($canCreate)
            <a
                href="{{ route('employees.create') }}"
                wire:navigate
                class="inline-flex min-h-11 items-center justify-center rounded-md bg-teal-primary px-4 py-2 text-sm font-medium text-white no-underline transition-colors hover:bg-teal-hover"
            >
                Add employee
            </a>
        @endif
    </div>

    @if (session('status'))
        <div role="status" class="rounded-lg border border-teal-primary/30 bg-teal-soft px-4 py-3 text-sm font-medium text-teal-hover">
            {{ session('status') }}
        </div>
    @endif

    <section aria-label="Employee directory" class="rounded-lg border border-border-subtle bg-surface">
        <div class="grid grid-cols-1 gap-4 border-b border-border-subtle p-5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <label for="employee-search" class="block text-xs font-medium text-ink-muted">Search</label>
                <input
                    id="employee-search"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Name, code, or email"
                    class="mt-1 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-teal-primary"
                >
            </div>

            <div>
                <label for="employee-department-filter" class="block text-xs font-medium text-ink-muted">Department</label>
                <select
                    id="employee-department-filter"
                    wire:model.live="departmentFilter"
                    class="mt-1 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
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
                    class="mt-1 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                >
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="probation">Probation</option>
                    <option value="resigned">Resigned</option>
                </select>
            </div>
        </div>

        <div wire:loading class="border-b border-border-subtle bg-canvas px-5 py-2.5 text-xs font-medium text-teal-primary">
            Filtering employees...
        </div>

        @if ($hasFilters)
            <div class="flex items-center justify-between gap-3 border-b border-border-subtle bg-canvas px-5 py-2.5 text-xs text-ink-muted">
                <span>Showing <span class="font-semibold tabular-nums text-ink">{{ $employees->total() }}</span> matching record(s).</span>
                <button
                    type="button"
                    wire:click="clearFilters"
                    class="min-h-8 rounded px-2 py-1 font-medium text-teal-primary hover:bg-teal-soft"
                >
                    Clear filters
                </button>
            </div>
        @endif

        @if ($employees->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-sm font-medium text-ink">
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
                <table class="w-full min-w-[44rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                            <th scope="col" class="px-5 py-3">Employee</th>
                            <th scope="col" class="px-5 py-3">Code</th>
                            <th scope="col" class="px-5 py-3">Department</th>
                            <th scope="col" class="px-5 py-3">Position</th>
                            <th scope="col" class="px-5 py-3">Join date</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($employees as $employee)
                            @php
                                $statusClasses = match ((string) $employee->employment_status) {
                                    'active' => 'text-status-present',
                                    'probation' => 'text-amber-text',
                                    'resigned' => 'text-status-absent',
                                    default => 'text-ink-muted',
                                };
                            @endphp
                            <tr>
                                <td class="px-5 py-3">
                                    <a
                                        href="{{ route('employees.show', $employee) }}"
                                        wire:navigate
                                        class="font-medium text-ink no-underline hover:text-teal-primary"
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
                                    <span class="text-xs font-semibold {{ $statusClasses }}">
                                        {{ ucfirst((string) $employee->employment_status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a
                                            href="{{ route('employees.show', $employee) }}"
                                            wire:navigate
                                            class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-ink no-underline hover:border-teal-primary hover:text-teal-primary"
                                        >
                                            View
                                        </a>
                                        @if ($canCreate)
                                            <a
                                                href="{{ route('employees.edit', $employee) }}"
                                                wire:navigate
                                                class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-ink no-underline hover:border-teal-primary hover:text-teal-primary"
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
                <div class="border-t border-border-subtle px-5 py-4">
                    {{ $employees->links() }}
                </div>
            @endif
        @endif
    </section>
</div>
