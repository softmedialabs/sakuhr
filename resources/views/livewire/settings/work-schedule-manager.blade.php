<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">Work schedules</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Manage default working days, clock-in and clock-out times, and late tolerance. Only one schedule stays active at a time.
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="alert border border-status-present/25 bg-status-present-bg text-sm font-medium text-status-present">
            {{ $statusMessage }}
        </div>
    @endif

    <form wire:submit="save" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 class="text-base font-semibold text-base-content">{{ $editingId !== null ? 'Edit work schedule' : 'New work schedule' }}</h2>
        </div>

        <div class="space-y-5 p-5 sm:p-6">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2">
                    <label for="schedule-name" class="block text-sm font-medium text-base-content">Schedule name</label>
                    <input
                        id="schedule-name"
                        type="text"
                        wire:model="name"
                        required
                        class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('name') input-error @enderror"
                        placeholder="Regular Office Hours"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="clock-in-time" class="block text-sm font-medium text-base-content">Clock in</label>
                    <input
                        id="clock-in-time"
                        type="time"
                        wire:model="clock_in_time"
                        required
                        class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('clock_in_time') input-error @enderror"
                    >
                    @error('clock_in_time')
                        <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="clock-out-time" class="block text-sm font-medium text-base-content">Clock out</label>
                    <input
                        id="clock-out-time"
                        type="time"
                        wire:model="clock_out_time"
                        required
                        class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('clock_out_time') input-error @enderror"
                    >
                    @error('clock_out_time')
                        <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <fieldset>
                <legend class="text-sm font-medium text-base-content">Working days</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($dayOptions as $dayNumber => $dayLabel)
                        <label for="work-day-{{ $dayNumber }}" class="inline-flex min-h-11 items-center gap-2 rounded-field border border-base-300 bg-surface-subtle px-3 py-2 text-sm text-base-content hover:border-primary">
                            <input
                                id="work-day-{{ $dayNumber }}"
                                type="checkbox"
                                value="{{ $dayNumber }}"
                                wire:model="work_days"
                                class="checkbox checkbox-primary checkbox-sm"
                            >
                            <span>{{ $dayLabel }}</span>
                        </label>
                    @endforeach
                </div>
                @error('work_days')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
                @error('work_days.*')
                    <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </fieldset>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="late-tolerance" class="block text-sm font-medium text-base-content">Late tolerance (minutes)</label>
                    <input
                        id="late-tolerance"
                        type="number"
                        min="0"
                        step="1"
                        wire:model="late_tolerance_minutes"
                        required
                        class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('late_tolerance_minutes') input-error @enderror"
                    >
                    @error('late_tolerance_minutes')
                        <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-end pb-1">
                    <label for="schedule-active" class="inline-flex min-h-11 items-center gap-2.5 text-sm font-medium text-base-content">
                        <input
                            id="schedule-active"
                            type="checkbox"
                            wire:model="is_active"
                            class="checkbox checkbox-primary checkbox-sm"
                        >
                        <span>Set as active default schedule</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-base-300 bg-surface-subtle px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save,edit,delete" class="mr-auto text-xs font-medium text-primary">Updating schedules...</span>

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
                {{ $editingId !== null ? 'Update schedule' : 'Create schedule' }}
            </button>
        </div>
    </form>

    <section aria-labelledby="schedules-list-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 id="schedules-list-heading" class="text-base font-semibold text-base-content">Configured schedules</h2>
        </div>

        @if ($schedules->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-base-content">No work schedules yet.</p>
                <p class="mt-1 text-xs text-ink-muted">Create your first schedule above to establish default working hours.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table min-w-[40rem]">
                    <thead>
                        <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                            <th scope="col" class="px-5 py-3">Name</th>
                            <th scope="col" class="px-5 py-3">Days</th>
                            <th scope="col" class="px-5 py-3">Hours</th>
                            <th scope="col" class="px-5 py-3">Tolerance</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($schedules as $schedule)
                            @php
                                $days = collect(is_array($schedule->work_days) ? $schedule->work_days : [])
                                    ->map(fn ($day): string => $dayOptions[(int) $day] ?? '')
                                    ->filter()
                                    ->implode(', ');
                            @endphp
                            <tr class="hover:bg-base-200/50">
                                <td class="px-5 py-3 font-medium text-base-content">{{ $schedule->name }}</td>
                                <td class="px-5 py-3 text-ink-muted">{{ $days }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">
                                    {{ substr((string) $schedule->clock_in_time, 0, 5) }} - {{ substr((string) $schedule->clock_out_time, 0, 5) }}
                                </td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $schedule->late_tolerance_minutes }} min</td>
                                <td class="px-5 py-3">
                                    <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $schedule->is_active ? 'bg-status-present-bg text-status-present' : 'bg-surface-subtle text-ink-muted' }}">
                                        {{ $schedule->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="edit({{ $schedule->id }})"
                                            class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="delete({{ $schedule->id }})"
                                            wire:confirm="Delete this work schedule?"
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
