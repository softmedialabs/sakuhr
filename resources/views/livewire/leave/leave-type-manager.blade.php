<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">Leave Types</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Configure leave categories, default annual quotas, paid status, and supporting document requirements.
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="alert border border-status-present/25 bg-status-present-bg text-sm font-medium text-status-present">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage !== '')
        <div role="alert" class="alert border border-status-absent/25 bg-status-absent-bg text-sm font-medium text-status-absent">
            {{ $errorMessage }}
        </div>
    @endif

    <form wire:submit="save" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 class="text-base font-semibold text-base-content">{{ $editingId !== null ? 'Edit leave type' : 'Add leave type' }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-3 sm:p-6">
            <div>
                <label for="leave-type-name" class="block text-sm font-medium text-base-content">Name</label>
                <input
                    id="leave-type-name"
                    type="text"
                    wire:model="name"
                    required
                    placeholder="Annual Leave"
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('name') input-error @enderror"
                >
                @error('name')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="leave-type-code" class="block text-sm font-medium text-base-content">Code</label>
                <input
                    id="leave-type-code"
                    type="text"
                    wire:model="code"
                    required
                    placeholder="ANNUAL"
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle uppercase tabular-nums @error('code') input-error @enderror"
                >
                @error('code')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="leave-type-quota" class="block text-sm font-medium text-base-content">Default annual quota (days)</label>
                <input
                    id="leave-type-quota"
                    type="number"
                    min="0"
                    max="366"
                    wire:model="annual_quota"
                    required
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('annual_quota') input-error @enderror"
                >
                @error('annual_quota')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center gap-6 sm:col-span-3">
                <label for="leave-type-paid" class="inline-flex min-h-11 items-center gap-2.5 text-sm font-medium text-base-content">
                    <input
                        id="leave-type-paid"
                        type="checkbox"
                        wire:model="is_paid"
                        class="checkbox checkbox-primary checkbox-sm"
                    >
                    <span>Paid leave</span>
                </label>

                <label for="leave-type-attachment" class="inline-flex min-h-11 items-center gap-2.5 text-sm font-medium text-base-content">
                    <input
                        id="leave-type-attachment"
                        type="checkbox"
                        wire:model="requires_attachment"
                        class="checkbox checkbox-primary checkbox-sm"
                    >
                    <span>Requires supporting attachment</span>
                </label>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-base-300 bg-surface-subtle px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save,edit,delete" class="mr-auto text-xs font-medium text-primary">Saving leave types...</span>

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
                {{ $editingId !== null ? 'Update leave type' : 'Add leave type' }}
            </button>
        </div>
    </form>

    <section aria-labelledby="leave-types-list-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 id="leave-types-list-heading" class="text-base font-semibold text-base-content">Configured leave types</h2>
        </div>

        @if ($leaveTypes->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-base-content">No leave types configured yet.</p>
                <p class="mt-1 text-xs text-ink-muted">Add your first leave category using the form above.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table min-w-[40rem]">
                    <thead>
                        <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                            <th scope="col" class="px-5 py-3">Name</th>
                            <th scope="col" class="px-5 py-3">Code</th>
                            <th scope="col" class="px-5 py-3">Annual quota</th>
                            <th scope="col" class="px-5 py-3">Pay type</th>
                            <th scope="col" class="px-5 py-3">Attachment</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($leaveTypes as $leaveType)
                            <tr wire:key="leave-type-{{ $leaveType->id }}" class="hover:bg-base-200/50">
                                <td class="px-5 py-3 font-medium text-base-content">{{ $leaveType->name }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $leaveType->code }}</td>
                                <td class="px-5 py-3 tabular-nums text-base-content">{{ (int) $leaveType->annual_quota }} day(s)</td>
                                <td class="px-5 py-3">
                                    <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $leaveType->is_paid ? 'bg-status-present-bg text-status-present' : 'bg-surface-subtle text-ink-muted' }}">
                                        {{ $leaveType->is_paid ? 'Paid' : 'Unpaid' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $leaveType->requires_attachment ? 'bg-status-pending-bg text-status-pending' : 'bg-surface-subtle text-ink-muted' }}">
                                        {{ $leaveType->requires_attachment ? 'Required' : 'Optional' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="edit({{ $leaveType->id }})"
                                            class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                                        >
                                            Edit
                                        </button>
                                        @if ($leaveType->leave_requests_count === 0 && $leaveType->leave_balances_count === 0)
                                            <button
                                                type="button"
                                                wire:click="delete({{ $leaveType->id }})"
                                                wire:confirm="Delete this leave type?"
                                                class="btn btn-sm btn-outline min-h-9 border-status-absent/30 text-status-absent hover:border-status-absent hover:bg-status-absent-bg"
                                            >
                                                Delete
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
