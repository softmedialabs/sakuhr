<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Salary Components</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Define flat monthly earning and deduction components that can be assigned to employees.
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
            <h2 class="text-base font-semibold text-ink">{{ $editingId !== null ? 'Edit salary component' : 'Add salary component' }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-4 sm:p-6">
            <div>
                <label for="component-name" class="block text-sm font-medium text-ink">Name</label>
                <input
                    id="component-name"
                    type="text"
                    wire:model="name"
                    required
                    placeholder="Transport Allowance"
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                >
                @error('name')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="component-code" class="block text-sm font-medium text-ink">Code</label>
                <input
                    id="component-code"
                    type="text"
                    wire:model="code"
                    required
                    placeholder="TRANSPORT"
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm uppercase tabular-nums text-ink focus:border-teal-primary"
                >
                @error('code')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="component-type" class="block text-sm font-medium text-ink">Type</label>
                <select
                    id="component-type"
                    wire:model="type"
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                >
                    <option value="earning">Earning</option>
                    <option value="deduction">Deduction</option>
                </select>
                @error('type')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="component-default-amount" class="block text-sm font-medium text-ink">Default amount</label>
                <input
                    id="component-default-amount"
                    type="number"
                    min="0"
                    step="0.01"
                    wire:model="default_amount"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                >
                @error('default_amount')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-4">
                <label for="component-active" class="inline-flex min-h-11 items-center gap-2.5 text-sm font-medium text-ink">
                    <input
                        id="component-active"
                        type="checkbox"
                        wire:model="is_active"
                        class="h-4 w-4 rounded border-border-subtle text-teal-primary"
                    >
                    <span>Active in payroll runs</span>
                </label>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-subtle bg-canvas px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save,edit,delete,toggleActive" class="mr-auto text-xs font-medium text-teal-primary">Saving changes...</span>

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
                {{ $editingId !== null ? 'Update component' : 'Add component' }}
            </button>
        </div>
    </form>

    <section aria-labelledby="components-list-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 id="components-list-heading" class="text-base font-semibold text-ink">Configured components</h2>
        </div>

        @if ($components->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-ink">No salary components configured yet.</p>
                <p class="mt-1 text-xs text-ink-muted">Add flat earning or deduction items above before generating payroll.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[44rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                            <th scope="col" class="px-5 py-3">Name</th>
                            <th scope="col" class="px-5 py-3">Code</th>
                            <th scope="col" class="px-5 py-3">Type</th>
                            <th scope="col" class="px-5 py-3 text-right">Default amount</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Assigned</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($components as $component)
                            <tr wire:key="salary-component-{{ $component->id }}">
                                <td class="px-5 py-3 font-medium text-ink">{{ $component->name }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $component->code }}</td>
                                <td class="px-5 py-3 text-xs font-semibold {{ $component->type === 'earning' ? 'text-status-present' : 'text-amber-text' }}">
                                    {{ ucfirst((string) $component->type) }}
                                </td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink">{{ \App\Support\Money::format($component->default_amount) }}</td>
                                <td class="px-5 py-3 text-xs font-semibold {{ $component->is_active ? 'text-status-present' : 'text-ink-muted' }}">
                                    {{ $component->is_active ? 'Active' : 'Inactive' }}
                                </td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink-muted">{{ (int) $component->employee_salary_components_count }}</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="edit({{ $component->id }})"
                                            class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-ink hover:border-teal-primary hover:text-teal-primary"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="toggleActive({{ $component->id }})"
                                            wire:loading.attr="disabled"
                                            class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-ink hover:border-teal-primary hover:text-teal-primary disabled:opacity-60"
                                        >
                                            {{ $component->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                        @if ($component->employee_salary_components_count === 0)
                                            <button
                                                type="button"
                                                wire:click="delete({{ $component->id }})"
                                                wire:confirm="Delete this salary component?"
                                                wire:loading.attr="disabled"
                                                class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-status-absent hover:border-status-absent disabled:opacity-60"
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
