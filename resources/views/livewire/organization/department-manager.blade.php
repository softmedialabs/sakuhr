<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Departments</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Organize teams into reporting structures and assign department managers for approval visibility.
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="rounded-lg border border-teal-primary/30 bg-teal-soft px-4 py-3 text-sm font-medium text-teal-hover">
            {{ $statusMessage }}
        </div>
    @endif

    <form wire:submit="save" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 class="text-base font-semibold text-ink">{{ $editingId !== null ? 'Edit department' : 'Add department' }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <div>
                <label for="department-name" class="block text-sm font-medium text-ink">Department name</label>
                <input
                    id="department-name"
                    type="text"
                    wire:model="name"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                    placeholder="Engineering"
                >
                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="department-code" class="block text-sm font-medium text-ink">Code</label>
                <input
                    id="department-code"
                    type="text"
                    wire:model="code"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                    placeholder="ENG"
                >
                @error('code')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="department-parent" class="block text-sm font-medium text-ink">Parent department</label>
                <select
                    id="department-parent"
                    wire:model="parent_id"
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                >
                    <option value="">None (top level)</option>
                    @foreach ($departments as $option)
                        @if ($editingId !== $option->id)
                            <option value="{{ $option->id }}">{{ $option->name }} ({{ $option->code }})</option>
                        @endif
                    @endforeach
                </select>
                @error('parent_id')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="department-manager" class="block text-sm font-medium text-ink">Department manager</label>
                <select
                    id="department-manager"
                    wire:model="manager_id"
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                >
                    <option value="">Unassigned</option>
                    @foreach ($employees as $person)
                        <option value="{{ $person->id }}">{{ $person->full_name }} ({{ $person->employee_code }})</option>
                    @endforeach
                </select>
                @error('manager_id')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-subtle bg-canvas px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save,edit,delete" class="mr-auto text-xs font-medium text-teal-primary">Updating departments...</span>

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
                {{ $editingId !== null ? 'Update department' : 'Add department' }}
            </button>
        </div>
    </form>

    <section aria-labelledby="departments-list-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 id="departments-list-heading" class="text-base font-semibold text-ink">Department list</h2>
        </div>

        @if ($departments->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-ink">No departments created yet.</p>
                <p class="mt-1 text-xs text-ink-muted">Add your first department above to organize employee records.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[40rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                            <th scope="col" class="px-5 py-3">Department</th>
                            <th scope="col" class="px-5 py-3">Code</th>
                            <th scope="col" class="px-5 py-3">Parent</th>
                            <th scope="col" class="px-5 py-3">Manager</th>
                            <th scope="col" class="px-5 py-3 text-right">Members</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($departments as $department)
                            <tr>
                                <td class="px-5 py-3 font-medium text-ink">{{ $department->name }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $department->code }}</td>
                                <td class="px-5 py-3 text-ink-muted">{{ $department->parent?->name ?? '-' }}</td>
                                <td class="px-5 py-3 text-ink-muted">{{ $department->manager?->full_name ?? '-' }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink-muted">{{ $department->employees_count }}</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="edit({{ $department->id }})"
                                            class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-ink hover:border-teal-primary hover:text-teal-primary"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="delete({{ $department->id }})"
                                            wire:confirm="Delete this department?"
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
