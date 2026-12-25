<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Attendance</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Review daily clock-in records, late flags, and location notes within your access scope ({{ $timezone }}).
            </p>
        </div>

        @if ($canExport)
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('attendance.export', array_merge($exportParams, ['format' => 'csv'])) }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-md border border-border-subtle bg-surface px-4 py-2 text-sm font-medium text-ink no-underline transition-colors hover:border-teal-primary hover:text-teal-primary"
                >
                    Export CSV
                </a>
                <a
                    href="{{ route('attendance.export', array_merge($exportParams, ['format' => 'xlsx'])) }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-md bg-teal-primary px-4 py-2 text-sm font-medium text-white no-underline transition-colors hover:bg-teal-hover"
                >
                    Export XLSX
                </a>
            </div>
        @endif
    </div>

    <section aria-label="Attendance records" class="rounded-lg border border-border-subtle bg-surface">
        <div class="grid grid-cols-1 gap-4 border-b border-border-subtle p-5 sm:grid-cols-3">
            <div>
                <label for="attendance-start-date" class="block text-xs font-medium text-ink-muted">Start date</label>
                <input
                    id="attendance-start-date"
                    type="date"
                    wire:model.live="startDate"
                    class="mt-1 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                >
            </div>

            <div>
                <label for="attendance-end-date" class="block text-xs font-medium text-ink-muted">End date</label>
                <input
                    id="attendance-end-date"
                    type="date"
                    wire:model.live="endDate"
                    class="mt-1 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                >
            </div>

            <div>
                <label for="attendance-status-filter" class="block text-xs font-medium text-ink-muted">Status</label>
                <select
                    id="attendance-status-filter"
                    wire:model.live="statusFilter"
                    class="mt-1 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                >
                    <option value="">All statuses</option>
                    <option value="present">Present</option>
                    <option value="late">Late</option>
                    <option value="absent">Absent</option>
                    <option value="leave">Leave</option>
                </select>
            </div>
        </div>

        <div wire:loading role="status" class="border-b border-border-subtle bg-canvas px-5 py-2.5 text-xs font-medium text-teal-primary">
            Loading attendance records...
        </div>

        @if ($hasFilters)
            <div class="flex items-center justify-between gap-3 border-b border-border-subtle bg-canvas px-5 py-2.5 text-xs text-ink-muted">
                <span>Showing <span class="font-semibold tabular-nums text-ink">{{ $attendances->total() }}</span> matching record(s).</span>
                <button
                    type="button"
                    wire:click="clearFilters"
                    class="min-h-8 rounded px-2 py-1 font-medium text-teal-primary hover:bg-teal-soft"
                >
                    Reset filters
                </button>
            </div>
        @endif

        @if ($attendances->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-sm font-medium text-ink">
                    {{ $hasFilters ? 'No attendance records match the current filters.' : 'No attendance records found for this period.' }}
                </p>
                <p class="mt-1 text-xs text-ink-muted">
                    Adjust the date range or status filter to check earlier records.
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[48rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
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
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($attendances as $attendance)
                            @php
                                $statusClasses = match ((string) $attendance->status) {
                                    'present' => 'text-status-present',
                                    'late' => 'text-amber-text',
                                    'absent' => 'text-status-absent',
                                    'leave' => 'text-status-leave',
                                    default => 'text-ink-muted',
                                };
                            @endphp
                            <tr>
                                <td class="px-5 py-3 tabular-nums text-ink">{{ $attendance->date->format('Y-m-d') }}</td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-ink">{{ $attendance->employee?->full_name ?? '-' }}</p>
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
                                        <span class="text-xs font-semibold {{ $statusClasses }}">
                                            {{ ucfirst((string) $attendance->status) }}
                                        </span>
                                        @if ($attendance->is_flagged_location)
                                            <span class="inline-flex items-center rounded border border-amber-indicator px-1.5 py-0.5 text-xs font-semibold text-amber-text">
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
                                                class="font-medium text-teal-primary hover:text-teal-hover"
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
                                                class="font-medium text-teal-primary hover:text-teal-hover"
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
                <div class="border-t border-border-subtle px-5 py-4">
                    {{ $attendances->links() }}
                </div>
            @endif
        @endif
    </section>
</div>
