<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Leave Types</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Configure leave categories, default annual quotas, paid status, and supporting document requirements.
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="rounded-lg border border-teal-primary/30 bg-teal-soft px-4 py-3 text-sm font-medium text-teal-hover">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage !== '')
        <div role="alert" class="rounded-lg border border-status-absent/30 bg-surface px-4 py-3 text-sm font-medium text-status-absent">
            {{ $errorMessage }}
        </div>
    @endif

    <form wire:submit="save" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 class="text-base font-semibold text-ink">{{ $editingId !== null ? 'Edit leave type' : 'Add leave type' }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-3 sm:p-6">
            <div>
                <label for="leave-type-name" class="block text-sm font-medium text-ink">Name</label>
                <input
                    id="leave-type-name"
                    type="text"
                    wire:model="name"
                    required
                    placeholder="Annual Leave"
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                >
                @error('name')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="leave-type-code" class="block text-sm font-medium text-ink">Code</label>
                <input
                    id="leave-type-code"
                    type="text"
                    wire:model="code"
                    required
                    placeholder="ANNUAL"
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm uppercase tabular-nums text-ink focus:border-teal-primary"
                >
                @error('code')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="leave-type-quota" class="block text-sm font-medium text-ink">Default annual quota (days)</label>
                <input
                    id="leave-type-quota"
                    type="number"
                    min="0"
                    max="366"
                    wire:model="annual_quota"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                >
                @error('annual_quota')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center gap-6 sm:col-span-3">
                <label for="leave-type-paid" class="inline-flex min-h-11 items-center gap-2.5 text-sm font-medium text-ink">
                    <input
                        id="leave-type-paid"
                        type="checkbox"
                        wire:model="is_paid"
                        class="h-4 w-4 rounded border-border-subtle text-teal-primary"
                    >
                    <span>Paid leave</span>
                </label>

                <label for="leave-type-attachment" class="inline-flex min-h-11 items-center gap-2.5 text-sm font-medium text-ink">
                    <input
                        id="leave-type-attachment"
                        type="checkbox"
                        wire:model="requires_attachment"
                        class="h-4 w-4 rounded border-border-subtle text-teal-primary"
                    >
                    <span>Requires supporting attachment</span>
                </label>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-subtle bg-canvas px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save,edit,delete" class="mr-auto text-xs font-medium text-teal-primary">Saving leave types...</span>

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
                {{ $editingId !== null ? 'Update leave type' : 'Add leave type' }}
            </button>
        </div>
    </form>

    <section aria-labelledby="leave-types-list-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 id="leave-types-list-heading" class="text-base font-semibold text-ink">Configured leave types</h2>
        </div>

        @if ($leaveTypes->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-ink">No leave types configured yet.</p>
                <p class="mt-1 text-xs text-ink-muted">Add your first leave category using the form above.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[40rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                            <th scope="col" class="px-5 py-3">Name</th>
                            <th scope="col" class="px-5 py-3">Code</th>
                            <th scope="col" class="px-5 py-3">Annual quota</th>
                            <th scope="col" class="px-5 py-3">Pay type</th>
                            <th scope="col" class="px-5 py-3">Attachment</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($leaveTypes as $leaveType)
                            <tr wire:key="leave-type-{{ $leaveType->id }}">
                                <td class="px-5 py-3 font-medium text-ink">{{ $leaveType->name }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $leaveType->code }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink">{{ (int) $leaveType->annual_quota }} day(s)</td>
                                <td class="px-5 py-3 text-xs font-semibold {{ $leaveType->is_paid ? 'text-status-present' : 'text-ink-muted' }}">
                                    {{ $leaveType->is_paid ? 'Paid' : 'Unpaid' }}
                                </td>
                                <td class="px-5 py-3 text-xs font-medium {{ $leaveType->requires_attachment ? 'text-amber-text' : 'text-ink-muted' }}">
                                    {{ $leaveType->requires_attachment ? 'Required' : 'Optional' }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="edit({{ $leaveType->id }})"
                                            class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-ink hover:border-teal-primary hover:text-teal-primary"
                                        >
                                            Edit
                                        </button>
                                        @if ($leaveType->leave_requests_count === 0 && $leaveType->leave_balances_count === 0)
                                            <button
                                                type="button"
                                                wire:click="delete({{ $leaveType->id }})"
                                                wire:confirm="Delete this leave type?"
                                                class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-status-absent hover:border-status-absent"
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
