<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">Leave Balances</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Assign and update annual leave quotas per employee and leave type.
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="alert border border-status-present/25 bg-status-present-bg text-sm font-medium text-status-present">
            {{ $statusMessage }}
        </div>
    @endif

    <form wire:submit="save" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 class="text-base font-semibold text-base-content">{{ $editingId !== null ? 'Edit leave balance' : 'Assign leave balance' }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-4 sm:p-6">
            <div>
                <label for="balance-employee" class="block text-sm font-medium text-base-content">Employee</label>
                <select
                    id="balance-employee"
                    wire:model="employee_id"
                    required
                    class="select select-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('employee_id') select-error @enderror"
                >
                    <option value="">Select employee</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->full_name }} ({{ $employee->employee_code }})</option>
                    @endforeach
                </select>
                @error('employee_id')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="balance-type" class="block text-sm font-medium text-base-content">Leave type</label>
                <select
                    id="balance-type"
                    wire:model="leave_type_id"
                    required
                    class="select select-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('leave_type_id') select-error @enderror"
                >
                    <option value="">Select leave type</option>
                    @foreach ($leaveTypes as $leaveType)
                        <option value="{{ $leaveType->id }}">{{ $leaveType->name }} ({{ $leaveType->code }})</option>
                    @endforeach
                </select>
                @error('leave_type_id')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="balance-year" class="block text-sm font-medium text-base-content">Year</label>
                <input
                    id="balance-year"
                    type="number"
                    min="2000"
                    max="2100"
                    wire:model="year"
                    required
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('year') input-error @enderror"
                >
                @error('year')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="balance-quota" class="block text-sm font-medium text-base-content">Quota (days)</label>
                <input
                    id="balance-quota"
                    type="number"
                    min="0"
                    max="366"
                    wire:model="quota"
                    required
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('quota') input-error @enderror"
                >
                @error('quota')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-base-300 bg-surface-subtle px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save,edit" class="mr-auto text-xs font-medium text-primary">Saving balance...</span>

            @if ($editingId !== null)
                <button
                    type="button"
                    wire:click="resetForm"
                    class="btn btn-outline min-h-11 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                >
                    Cancel
                </button>
            @endif

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="btn btn-primary min-h-11"
            >
                {{ $editingId !== null ? 'Update balance' : 'Save balance' }}
            </button>
        </div>
    </form>

    <section aria-labelledby="balances-list-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="flex flex-col gap-4 border-b border-base-300 p-5 sm:flex-row sm:items-end sm:justify-between">
            <h2 id="balances-list-heading" class="text-base font-semibold text-base-content">Employee balances</h2>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="balance-filter-year" class="block text-xs font-medium text-ink-muted">Filter year</label>
                    <input
                        id="balance-filter-year"
                        type="number"
                        min="2000"
                        max="2100"
                        wire:model.live="yearFilter"
                        class="input input-bordered mt-1 min-h-10 w-full bg-surface-subtle tabular-nums"
                    >
                </div>

                <div>
                    <label for="balance-filter-type" class="block text-xs font-medium text-ink-muted">Filter leave type</label>
                    <select
                        id="balance-filter-type"
                        wire:model.live="leaveTypeFilter"
                        class="select select-bordered mt-1 min-h-10 w-full bg-surface-subtle"
                    >
                        <option value="">All types</option>
                        @foreach ($leaveTypes as $leaveType)
                            <option value="{{ $leaveType->id }}">{{ $leaveType->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div wire:loading role="status" class="border-b border-base-300 bg-surface-subtle px-5 py-2.5 text-xs font-medium text-primary">
            Loading balances...
        </div>

        @if ($balances->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-base-content">No leave balances found for this filter.</p>
                <p class="mt-1 text-xs text-ink-muted">Assign a balance above or change the selected year.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table min-w-[40rem]">
                    <thead>
                        <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                            <th scope="col" class="px-5 py-3">Employee</th>
                            <th scope="col" class="px-5 py-3">Leave type</th>
                            <th scope="col" class="px-5 py-3">Year</th>
                            <th scope="col" class="px-5 py-3 text-right">Quota</th>
                            <th scope="col" class="px-5 py-3 text-right">Used</th>
                            <th scope="col" class="px-5 py-3 text-right">Remaining</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($balances as $balance)
                            @php
                                $remaining = max(0, (int) $balance->quota - (int) $balance->used);
                            @endphp
                            <tr wire:key="leave-balance-{{ $balance->id }}" class="hover:bg-base-200/50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-base-content">{{ $balance->employee?->full_name ?? '-' }}</p>
                                    <p class="text-xs tabular-nums text-ink-muted">{{ $balance->employee?->employee_code ?? '' }}</p>
                                </td>
                                <td class="px-5 py-3 text-base-content">{{ $balance->leaveType?->name ?? '-' }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ (int) $balance->year }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-base-content">{{ (int) $balance->quota }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink-muted">{{ (int) $balance->used }}</td>
                                <td class="px-5 py-3 text-right">
                                    <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold tabular-nums {{ $remaining > 0 ? 'bg-status-present-bg text-status-present' : 'bg-status-pending-bg text-status-pending' }}">
                                        {{ $remaining }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <button
                                        type="button"
                                        wire:click="edit({{ $balance->id }})"
                                        class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                                    >
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($balances->hasPages())
                <div class="border-t border-base-300 px-5 py-4">
                    {{ $balances->links() }}
                </div>
            @endif
        @endif
    </section>
</div>
