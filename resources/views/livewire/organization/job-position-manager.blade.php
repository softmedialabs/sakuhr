<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">Job positions</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Define roles and levels assigned to employees in the directory.
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="alert border border-status-present/25 bg-status-present-bg text-sm font-medium text-status-present">
            {{ $statusMessage }}
        </div>
    @endif

    <form wire:submit="save" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 class="text-base font-semibold text-base-content">{{ $editingId !== null ? 'Edit job position' : 'Add job position' }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-3 sm:p-6">
            <div>
                <label for="position-name" class="block text-sm font-medium text-base-content">Position title</label>
                <input
                    id="position-name"
                    type="text"
                    wire:model="name"
                    required
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('name') input-error @enderror"
                    placeholder="Software Engineer"
                >
                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="position-code" class="block text-sm font-medium text-base-content">Code</label>
                <input
                    id="position-code"
                    type="text"
                    wire:model="code"
                    required
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('code') input-error @enderror"
                    placeholder="SWE-01"
                >
                @error('code')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="position-level" class="block text-sm font-medium text-base-content">Level</label>
                <input
                    id="position-level"
                    type="text"
                    wire:model="level"
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('level') input-error @enderror"
                    placeholder="Junior, Senior, Lead"
                >
                @error('level')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-base-300 bg-surface-subtle px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save,edit,delete" class="mr-auto text-xs font-medium text-primary">Updating positions...</span>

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
                {{ $editingId !== null ? 'Update position' : 'Add position' }}
            </button>
        </div>
    </form>

    <section aria-labelledby="positions-list-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 id="positions-list-heading" class="text-base font-semibold text-base-content">Position list</h2>
        </div>

        @if ($positions->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-base-content">No job positions created yet.</p>
                <p class="mt-1 text-xs text-ink-muted">Add a job position above before assigning employees.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table min-w-[36rem]">
                    <thead>
                        <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                            <th scope="col" class="px-5 py-3">Position</th>
                            <th scope="col" class="px-5 py-3">Code</th>
                            <th scope="col" class="px-5 py-3">Level</th>
                            <th scope="col" class="px-5 py-3 text-right">Employees</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($positions as $position)
                            <tr class="hover:bg-base-200/50">
                                <td class="px-5 py-3 font-medium text-base-content">{{ $position->name }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $position->code }}</td>
                                <td class="px-5 py-3 text-ink-muted">{{ $position->level ?? '-' }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink-muted">{{ $position->employees_count }}</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="edit({{ $position->id }})"
                                            class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="delete({{ $position->id }})"
                                            wire:confirm="Delete this job position?"
                                            class="btn btn-sm btn-outline min-h-9 border-status-absent/30 text-status-absent hover:border-status-absent hover:bg-status-absent-bg"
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
