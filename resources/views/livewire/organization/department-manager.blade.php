<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">Departments</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Organize teams into reporting structures and assign department managers for approval visibility.
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="alert border border-status-present/25 bg-status-present-bg text-sm font-medium text-status-present">
            {{ $statusMessage }}
        </div>
    @endif

    <form wire:submit="save" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 class="text-base font-semibold text-base-content">{{ $editingId !== null ? 'Edit department' : 'Add department' }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <div>
                <label for="department-name" class="block text-sm font-medium text-base-content">Department name</label>
                <input
                    id="department-name"
                    type="text"
                    wire:model="name"
                    required
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('name') input-error @enderror"
                    placeholder="Engineering"
                >
                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="department-code" class="block text-sm font-medium text-base-content">Code</label>
                <input
                    id="department-code"
                    type="text"
                    wire:model="code"
                    required
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('code') input-error @enderror"
                    placeholder="ENG"
                >
                @error('code')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="department-parent" class="block text-sm font-medium text-base-content">Parent department</label>
                <select
                    id="department-parent"
                    wire:model="parent_id"
                    class="select select-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('parent_id') select-error @enderror"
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
                <label for="department-manager" class="block text-sm font-medium text-base-content">Department manager</label>
                <select
                    id="department-manager"
                    wire:model="manager_id"
                    class="select select-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('manager_id') select-error @enderror"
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

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-base-300 bg-surface-subtle px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save,edit,delete" class="mr-auto text-xs font-medium text-primary">Updating departments...</span>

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
                {{ $editingId !== null ? 'Update department' : 'Add department' }}
            </button>
        </div>
    </form>

    <section aria-labelledby="departments-list-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 id="departments-list-heading" class="text-base font-semibold text-base-content">Department list</h2>
        </div>

        @if ($departments->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-base-content">No departments created yet.</p>
                <p class="mt-1 text-xs text-ink-muted">Add your first department above to organize employee records.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table min-w-[40rem]">
                    <thead>
                        <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                            <th scope="col" class="px-5 py-3">Department</th>
                            <th scope="col" class="px-5 py-3">Code</th>
                            <th scope="col" class="px-5 py-3">Parent</th>
                            <th scope="col" class="px-5 py-3">Manager</th>
                            <th scope="col" class="px-5 py-3 text-right">Members</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($departments as $department)
                            <tr class="hover:bg-base-200/50">
                                <td class="px-5 py-3 font-medium text-base-content">{{ $department->name }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $department->code }}</td>
                                <td class="px-5 py-3 text-ink-muted">{{ $department->parent?->name ?? '-' }}</td>
                                <td class="px-5 py-3 text-ink-muted">{{ $department->manager?->full_name ?? '-' }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink-muted">{{ $department->employees_count }}</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="edit({{ $department->id }})"
                                            class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="delete({{ $department->id }})"
                                            wire:confirm="Delete this department?"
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
