<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Holidays</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Maintain national and company holiday dates excluded from working day calculations.
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="rounded-lg border border-teal-primary/30 bg-teal-soft px-4 py-3 text-sm font-medium text-teal-hover">
            {{ $statusMessage }}
        </div>
    @endif

    <form wire:submit="save" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 class="text-base font-semibold text-ink">{{ $editingId !== null ? 'Edit holiday' : 'Add holiday' }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-3 sm:p-6">
            <div>
                <label for="holiday-date" class="block text-sm font-medium text-ink">Date</label>
                <input
                    id="holiday-date"
                    type="date"
                    wire:model="date"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                >
                @error('date')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="holiday-name" class="block text-sm font-medium text-ink">Holiday name</label>
                <input
                    id="holiday-name"
                    type="text"
                    wire:model="name"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                    placeholder="Independence Day"
                >
                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-end pb-1">
                <label for="holiday-national" class="inline-flex min-h-11 items-center gap-2.5 text-sm font-medium text-ink">
                    <input
                        id="holiday-national"
                        type="checkbox"
                        wire:model="is_national"
                        class="h-4 w-4 rounded border-border-subtle text-teal-primary"
                    >
                    <span>National holiday</span>
                </label>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-subtle bg-canvas px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save,edit,delete" class="mr-auto text-xs font-medium text-teal-primary">Updating holidays...</span>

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
                {{ $editingId !== null ? 'Update holiday' : 'Add holiday' }}
            </button>
        </div>
    </form>

    <section aria-labelledby="holidays-list-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 id="holidays-list-heading" class="text-base font-semibold text-ink">Holiday calendar</h2>
        </div>

        @if ($holidays->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-ink">No holidays recorded.</p>
                <p class="mt-1 text-xs text-ink-muted">Add upcoming national or company holidays using the form above.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[32rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                            <th scope="col" class="px-5 py-3">Date</th>
                            <th scope="col" class="px-5 py-3">Name</th>
                            <th scope="col" class="px-5 py-3">Type</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($holidays as $holiday)
                            <tr>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $holiday->date->format('Y-m-d') }}</td>
                                <td class="px-5 py-3 font-medium text-ink">{{ $holiday->name }}</td>
                                <td class="px-5 py-3 text-xs font-semibold {{ $holiday->is_national ? 'text-status-leave' : 'text-ink-muted' }}">
                                    {{ $holiday->is_national ? 'National' : 'Company' }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="edit({{ $holiday->id }})"
                                            class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 py-1.5 text-xs font-medium text-ink hover:border-teal-primary hover:text-teal-primary"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="delete({{ $holiday->id }})"
                                            wire:confirm="Delete this holiday?"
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
