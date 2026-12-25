<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Job positions</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Define roles and levels assigned to employees in the directory.
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="rounded-lg border border-teal-primary/30 bg-teal-soft px-4 py-3 text-sm font-medium text-teal-hover">
            {{ $statusMessage }}
        </div>
    @endif

    <form wire:submit="save" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 class="text-base font-semibold text-ink">{{ $editingId !== null ? 'Edit job position' : 'Add job position' }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-3 sm:p-6">
            <div>
                <label for="position-name" class="block text-sm font-medium text-ink">Position title</label>
                <input
                    id="position-name"
                    type="text"
                    wire:model="name"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                    placeholder="Software Engineer"
                >
                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="position-code" class="block text-sm font-medium text-ink">Code</label>
                <input
                    id="position-code"
                    type="text"
                    wire:model="code"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                    placeholder="SWE-01"
                >
                @error('code')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="position-level" class="block text-sm font-medium text-ink">Level</label>
                <input
                    id="position-level"
                    type="text"
                    wire:model="level"
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                    placeholder="Junior, Senior, Lead"
                >
                @error('level')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-subtle bg-canvas px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save,edit,delete" class="mr-auto text-xs font-medium text-teal-primary">Updating positions...</span>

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
                {{ $editingId !== null ? 'Update position' : 'Add position' }}
            </button>
        </div>
    </form>

    <section aria-labelledby="positions-list-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 id="positions-list-heading" class="text-base font-semibold text-ink">Position list</h2>
        </div>

        @if ($positions->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-ink">No job positions created yet.</p>
                <p class="mt-1 text-xs text-ink-muted">Add a job position above before assigning employees.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[36rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                            <th scope="col" class="px-5 py-3">Position</th>
                            <th scope="col" class="px-5 py-3">Code</th>
                            <th scope="col" class="px-5 py-3">Level</th>
                            <th scope="col" class="px-5 py-3 text-right">Employees</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($positions as $position)
                            <tr>
                                <td class="px-5 py-3 font-medium text-ink">{{ $position->name }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $position->code }}</td>
                                <td class="px-5 py-3 text-ink-muted">{{ $position->level ?? '-' }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink-muted">{{ $position->employees_count }}</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="edit({{ $position->id }})"
                                            class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-ink hover:border-teal-primary hover:text-teal-primary"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="delete({{ $position->id }})"
                                            wire:confirm="Delete this job position?"
                                            class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-status-absent hover:border-status-absent"
                                        >
                                            Delete
                                        </button>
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
