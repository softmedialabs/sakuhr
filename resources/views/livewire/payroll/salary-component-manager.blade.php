<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">Salary Components</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Define flat monthly earning and deduction components that can be assigned to employees.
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
            <h2 class="text-base font-semibold text-base-content">{{ $editingId !== null ? 'Edit salary component' : 'Add salary component' }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-4 sm:p-6">
            <div>
                <label for="component-name" class="block text-sm font-medium text-base-content">Name</label>
                <input
                    id="component-name"
                    type="text"
                    wire:model="name"
                    required
                    placeholder="Transport Allowance"
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('name') input-error @enderror"
                >
                @error('name')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="component-code" class="block text-sm font-medium text-base-content">Code</label>
                <input
                    id="component-code"
                    type="text"
                    wire:model="code"
                    required
                    placeholder="TRANSPORT"
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle uppercase tabular-nums @error('code') input-error @enderror"
                >
                @error('code')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="component-type" class="block text-sm font-medium text-base-content">Type</label>
                <select
                    id="component-type"
                    wire:model="type"
                    class="select select-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('type') select-error @enderror"
                >
                    <option value="earning">Earning</option>
                    <option value="deduction">Deduction</option>
                </select>
                @error('type')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="component-default-amount" class="block text-sm font-medium text-base-content">Default amount</label>
                <input
                    id="component-default-amount"
                    type="number"
                    min="0"
                    step="0.01"
                    wire:model="default_amount"
                    required
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('default_amount') input-error @enderror"
                >
                @error('default_amount')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-4">
                <label for="component-active" class="inline-flex min-h-11 items-center gap-2.5 text-sm font-medium text-base-content">
                    <input
                        id="component-active"
                        type="checkbox"
                        wire:model="is_active"
                        class="checkbox checkbox-primary checkbox-sm"
                    >
                    <span>Active in payroll runs</span>
                </label>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-base-300 bg-surface-subtle px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save,edit,delete,toggleActive" class="mr-auto text-xs font-medium text-primary">Saving changes...</span>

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
                {{ $editingId !== null ? 'Update component' : 'Add component' }}
            </button>
        </div>
    </form>

    <section aria-labelledby="components-list-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 id="components-list-heading" class="text-base font-semibold text-base-content">Configured components</h2>
        </div>

        @if ($components->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-base-content">No salary components configured yet.</p>
                <p class="mt-1 text-xs text-ink-muted">Add flat earning or deduction items above before generating payroll.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table min-w-[44rem]">
                    <thead>
                        <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                            <th scope="col" class="px-5 py-3">Name</th>
                            <th scope="col" class="px-5 py-3">Code</th>
                            <th scope="col" class="px-5 py-3">Type</th>
                            <th scope="col" class="px-5 py-3 text-right">Default amount</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Assigned</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($components as $component)
                            <tr wire:key="salary-component-{{ $component->id }}" class="hover:bg-base-200/50">
                                <td class="px-5 py-3 font-medium text-base-content">{{ $component->name }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $component->code }}</td>
                                <td class="px-5 py-3">
                                    <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $component->type === 'earning' ? 'bg-status-present-bg text-status-present' : 'bg-status-pending-bg text-status-pending' }}">
                                        {{ ucfirst((string) $component->type) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right tabular-nums text-base-content">{{ \App\Support\Money::format($component->default_amount) }}</td>
                                <td class="px-5 py-3">
                                    <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $component->is_active ? 'bg-status-present-bg text-status-present' : 'bg-surface-subtle text-ink-muted' }}">
                                        {{ $component->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink-muted">{{ (int) $component->employee_salary_components_count }}</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="edit({{ $component->id }})"
                                            class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="toggleActive({{ $component->id }})"
                                            wire:loading.attr="disabled"
                                            class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                                        >
                                            {{ $component->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                        @if ($component->employee_salary_components_count === 0)
                                            <button
                                                type="button"
                                                wire:click="delete({{ $component->id }})"
                                                wire:confirm="Delete this salary component?"
                                                wire:loading.attr="disabled"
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
