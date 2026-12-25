<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">Holidays</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Maintain national and company holiday dates excluded from working day calculations.
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="alert border border-status-present/25 bg-status-present-bg text-sm font-medium text-status-present">
            {{ $statusMessage }}
        </div>
    @endif

    <form wire:submit="save" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 class="text-base font-semibold text-base-content">{{ $editingId !== null ? 'Edit holiday' : 'Add holiday' }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-3 sm:p-6">
            <div>
                <label for="holiday-date" class="block text-sm font-medium text-base-content">Date</label>
                <input
                    id="holiday-date"
                    type="date"
                    wire:model="date"
                    required
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('date') input-error @enderror"
                >
                @error('date')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="holiday-name" class="block text-sm font-medium text-base-content">Holiday name</label>
                <input
                    id="holiday-name"
                    type="text"
                    wire:model="name"
                    required
                    class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('name') input-error @enderror"
                    placeholder="Independence Day"
                >
                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-end pb-1">
                <label for="holiday-national" class="inline-flex min-h-11 items-center gap-2.5 text-sm font-medium text-base-content">
                    <input
                        id="holiday-national"
                        type="checkbox"
                        wire:model="is_national"
                        class="checkbox checkbox-primary checkbox-sm"
                    >
                    <span>National holiday</span>
                </label>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-base-300 bg-surface-subtle px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save,edit,delete" class="mr-auto text-xs font-medium text-primary">Updating holidays...</span>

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
                {{ $editingId !== null ? 'Update holiday' : 'Add holiday' }}
            </button>
        </div>
    </form>

    <section aria-labelledby="holidays-list-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 id="holidays-list-heading" class="text-base font-semibold text-base-content">Holiday calendar</h2>
        </div>

        @if ($holidays->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-base-content">No holidays recorded.</p>
                <p class="mt-1 text-xs text-ink-muted">Add upcoming national or company holidays using the form above.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table min-w-[32rem]">
                    <thead>
                        <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                            <th scope="col" class="px-5 py-3">Date</th>
                            <th scope="col" class="px-5 py-3">Name</th>
                            <th scope="col" class="px-5 py-3">Type</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($holidays as $holiday)
                            <tr class="hover:bg-base-200/50">
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $holiday->date->format('Y-m-d') }}</td>
                                <td class="px-5 py-3 font-medium text-base-content">{{ $holiday->name }}</td>
                                <td class="px-5 py-3">
                                    <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $holiday->is_national ? 'bg-status-leave-bg text-status-leave' : 'bg-surface-subtle text-ink-muted' }}">
                                        {{ $holiday->is_national ? 'National' : 'Company' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="edit({{ $holiday->id }})"
                                            class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="delete({{ $holiday->id }})"
                                            wire:confirm="Delete this holiday?"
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
