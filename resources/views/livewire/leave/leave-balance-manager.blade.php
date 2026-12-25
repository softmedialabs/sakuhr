<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Leave Balances</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Assign and update annual leave quotas per employee and leave type.
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="rounded-lg border border-teal-primary/30 bg-teal-soft px-4 py-3 text-sm font-medium text-teal-hover">
            {{ $statusMessage }}
        </div>
    @endif

    <form wire:submit="save" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 class="text-base font-semibold text-ink">{{ $editingId !== null ? 'Edit leave balance' : 'Assign leave balance' }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-4 sm:p-6">
            <div>
                <label for="balance-employee" class="block text-sm font-medium text-ink">Employee</label>
                <select
                    id="balance-employee"
                    wire:model="employee_id"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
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
                <label for="balance-type" class="block text-sm font-medium text-ink">Leave type</label>
                <select
                    id="balance-type"
                    wire:model="leave_type_id"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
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
                <label for="balance-year" class="block text-sm font-medium text-ink">Year</label>
                <input
                    id="balance-year"
                    type="number"
                    min="2000"
                    max="2100"
                    wire:model="year"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                >
                @error('year')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="balance-quota" class="block text-sm font-medium text-ink">Quota (days)</label>
                <input
                    id="balance-quota"
                    type="number"
                    min="0"
                    max="366"
                    wire:model="quota"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                >
                @error('quota')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-subtle bg-canvas px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save,edit" class="mr-auto text-xs font-medium text-teal-primary">Saving balance...</span>

            @if ($editingId !== null)
                <button
                    type="button"
                    wire:click="resetForm"
                    class="inline-flex min-h-11 items-center justify-center rounded-md border border-border-subtle bg-surface px-4 py-2 text-sm font-medium text-ink hover:border-teal-primary hover:text-teal-primary"
                >
                    Cancel
                </button>
            @endif

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="inline-flex min-h-11 items-center justify-center rounded-md bg-teal-primary px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-teal-hover disabled:opacity-60"
            >
                {{ $editingId !== null ? 'Update balance' : 'Save balance' }}
            </button>
        </div>
    </form>

    <section aria-labelledby="balances-list-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="flex flex-col gap-4 border-b border-border-subtle p-5 sm:flex-row sm:items-end sm:justify-between">
            <h2 id="balances-list-heading" class="text-base font-semibold text-ink">Employee balances</h2>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="balance-filter-year" class="block text-xs font-medium text-ink-muted">Filter year</label>
                    <input
                        id="balance-filter-year"
                        type="number"
                        min="2000"
                        max="2100"
                        wire:model.live="yearFilter"
                        class="mt-1 block min-h-10 w-full rounded-md border border-border-subtle bg-surface px-3 py-1.5 text-sm tabular-nums text-ink focus:border-teal-primary"
                    >
                </div>

                <div>
                    <label for="balance-filter-type" class="block text-xs font-medium text-ink-muted">Filter leave type</label>
                    <select
                        id="balance-filter-type"
                        wire:model.live="leaveTypeFilter"
                        class="mt-1 block min-h-10 w-full rounded-md border border-border-subtle bg-surface px-3 py-1.5 text-sm text-ink focus:border-teal-primary"
                    >
                        <option value="">All types</option>
                        @foreach ($leaveTypes as $leaveType)
                            <option value="{{ $leaveType->id }}">{{ $leaveType->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div wire:loading role="status" class="border-b border-border-subtle bg-canvas px-5 py-2.5 text-xs font-medium text-teal-primary">
            Loading balances...
        </div>

        @if ($balances->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-ink">No leave balances found for this filter.</p>
                <p class="mt-1 text-xs text-ink-muted">Assign a balance above or change the selected year.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[40rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                            <th scope="col" class="px-5 py-3">Employee</th>
                            <th scope="col" class="px-5 py-3">Leave type</th>
                            <th scope="col" class="px-5 py-3">Year</th>
                            <th scope="col" class="px-5 py-3 text-right">Quota</th>
                            <th scope="col" class="px-5 py-3 text-right">Used</th>
                            <th scope="col" class="px-5 py-3 text-right">Remaining</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($balances as $balance)
                            @php
                                $remaining = max(0, (int) $balance->quota - (int) $balance->used);
                            @endphp
                            <tr wire:key="leave-balance-{{ $balance->id }}">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-ink">{{ $balance->employee?->full_name ?? '-' }}</p>
                                    <p class="text-xs tabular-nums text-ink-muted">{{ $balance->employee?->employee_code ?? '' }}</p>
                                </td>
                                <td class="px-5 py-3 text-ink">{{ $balance->leaveType?->name ?? '-' }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ (int) $balance->year }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink">{{ (int) $balance->quota }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink-muted">{{ (int) $balance->used }}</td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums {{ $remaining > 0 ? 'text-status-present' : 'text-amber-text' }}">
                                    {{ $remaining }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <button
                                        type="button"
                                        wire:click="edit({{ $balance->id }})"
                                        class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-ink hover:border-teal-primary hover:text-teal-primary"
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
                <div class="border-t border-border-subtle px-5 py-4">
                    {{ $balances->links() }}
                </div>
            @endif
        @endif
    </section>
</div>
