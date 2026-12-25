<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-base-content">Attendance</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Review daily clock-in records, late flags, and location notes within your access scope ({{ $timezone }}).
            </p>
        </div>

        @if ($canExport)
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('attendance.export', array_merge($exportParams, ['format' => 'csv'])) }}"
                    class="btn btn-outline min-h-11 border-base-300 bg-base-100 text-base-content no-underline hover:border-primary hover:bg-base-100 hover:text-primary"
                >
                    Export CSV
                </a>
                <a
                    href="{{ route('attendance.export', array_merge($exportParams, ['format' => 'xlsx'])) }}"
                    class="btn btn-primary min-h-11 no-underline"
                >
                    Export XLSX
                </a>
            </div>
        @endif
    </div>

    <section aria-label="Attendance records" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="grid grid-cols-1 gap-4 border-b border-base-300 p-5 sm:grid-cols-3">
            <div>
                <label for="attendance-start-date" class="block text-xs font-medium text-ink-muted">Start date</label>
                <input
                    id="attendance-start-date"
                    type="date"
                    wire:model.live="startDate"
                    class="input input-bordered mt-1 min-h-11 w-full bg-surface-subtle tabular-nums"
                >
            </div>

            <div>
                <label for="attendance-end-date" class="block text-xs font-medium text-ink-muted">End date</label>
                <input
                    id="attendance-end-date"
                    type="date"
                    wire:model.live="endDate"
                    class="input input-bordered mt-1 min-h-11 w-full bg-surface-subtle tabular-nums"
                >
            </div>

            <div>
                <label for="attendance-status-filter" class="block text-xs font-medium text-ink-muted">Status</label>
                <select
                    id="attendance-status-filter"
                    wire:model.live="statusFilter"
                    class="select select-bordered mt-1 min-h-11 w-full bg-surface-subtle"
                >
                    <option value="">All statuses</option>
                    <option value="present">Present</option>
                    <option value="late">Late</option>
                    <option value="absent">Absent</option>
                    <option value="leave">Leave</option>
                </select>
            </div>
        </div>

        <div wire:loading role="status" class="border-b border-base-300 bg-surface-subtle px-5 py-2.5 text-xs font-medium text-primary">
            Loading attendance records...
        </div>

        @if ($hasFilters)
            <div class="flex items-center justify-between gap-3 border-b border-base-300 bg-surface-subtle px-5 py-2.5 text-xs text-ink-muted">
                <span>Showing <span class="font-semibold tabular-nums text-base-content">{{ $attendances->total() }}</span> matching record(s).</span>
                <button
                    type="button"
                    wire:click="clearFilters"
                    class="btn btn-ghost btn-xs min-h-8 text-primary hover:bg-teal-soft"
                >
                    Reset filters
                </button>
            </div>
        @endif

        @if ($attendances->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-sm font-medium text-base-content">
                    {{ $hasFilters ? 'No attendance records match the current filters.' : 'No attendance records found for this period.' }}
                </p>
                <p class="mt-1 text-xs text-ink-muted">
                    Adjust the date range or status filter to check earlier records.
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table min-w-[48rem]">
                    <thead>
                        <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                            <th scope="col" class="px-5 py-3">Date</th>
                            <th scope="col" class="px-5 py-3">Employee</th>
                            <th scope="col" class="px-5 py-3">Department</th>
                            <th scope="col" class="px-5 py-3">Clock in</th>
                            <th scope="col" class="px-5 py-3">Clock out</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3">Photos</th>
                            <th scope="col" class="px-5 py-3">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attendances as $attendance)
                            @php
                                $statusClasses = match ((string) $attendance->status) {
                                    'present' => 'bg-status-present-bg text-status-present',
                                    'late' => 'bg-status-pending-bg text-status-pending',
                                    'absent' => 'bg-status-absent-bg text-status-absent',
                                    'leave' => 'bg-status-leave-bg text-status-leave',
                                    default => 'bg-surface-subtle text-ink-muted',
                                };
                            @endphp
                            <tr class="hover:bg-base-200/50">
                                <td class="px-5 py-3 tabular-nums text-base-content">{{ $attendance->date->format('Y-m-d') }}</td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-base-content">{{ $attendance->employee?->full_name ?? '-' }}</p>
                                    <p class="text-xs tabular-nums text-ink-muted">{{ $attendance->employee?->employee_code ?? '' }}</p>
                                </td>
                                <td class="px-5 py-3 text-ink-muted">{{ $attendance->employee?->department?->name ?? '-' }}</td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">
                                    {{ $attendance->clock_in_at?->setTimezone($timezone)->format('H:i:s') ?? '-' }}
                                </td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">
                                    {{ $attendance->clock_out_at?->setTimezone($timezone)->format('H:i:s') ?? '-' }}
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $statusClasses }}">
                                            {{ ucfirst((string) $attendance->status) }}
                                        </span>
                                        @if ($attendance->is_flagged_location)
                                            <span class="badge border-0 bg-status-pending-bg px-2.5 py-2.5 text-xs font-semibold text-status-pending">
                                                Flagged
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2 text-xs">
                                        @if ($attendance->clock_in_photo_path)
                                            <a
                                                href="{{ route('attendance.photo', ['attendance' => $attendance, 'type' => 'in']) }}"
                                                target="_blank"
                                                rel="noopener"
                                                aria-label="View check-in selfie for {{ $attendance->employee?->full_name ?? 'employee' }} on {{ $attendance->date->format('Y-m-d') }}"
                                                class="font-medium text-primary hover:text-secondary"
                                            >
                                                In
                                            </a>
                                        @endif
                                        @if ($attendance->clock_out_photo_path)
                                            <a
                                                href="{{ route('attendance.photo', ['attendance' => $attendance, 'type' => 'out']) }}"
                                                target="_blank"
                                                rel="noopener"
                                                aria-label="View check-out selfie for {{ $attendance->employee?->full_name ?? 'employee' }} on {{ $attendance->date->format('Y-m-d') }}"
                                                class="font-medium text-primary hover:text-secondary"
                                            >
                                                Out
                                            </a>
                                        @endif
                                        @if (! $attendance->clock_in_photo_path && ! $attendance->clock_out_photo_path)
                                            <span class="text-ink-muted">-</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="max-w-xs truncate px-5 py-3 text-xs text-ink-muted" title="{{ $attendance->notes ?? '' }}">
                                    {{ $attendance->notes ?? '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($attendances->hasPages())
                <div class="border-t border-base-300 px-5 py-4">
                    {{ $attendances->links() }}
                </div>
            @endif
        @endif
    </section>
</div>
