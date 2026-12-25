<div class="space-y-8">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">Dashboard</h1>
            <p class="mt-1 text-sm text-ink-muted">
                @if ($companyName)
                    {{ $companyName }}.
                @endif
                Live workspace summary for <span class="tabular-nums">{{ $todayDate }}</span> ({{ $timezone }}).
            </p>
        </div>

        <div wire:loading class="text-xs font-medium text-teal-primary">
            Refreshing summary...
        </div>
    </div>

    <section aria-label="Workspace counts" class="overflow-hidden rounded-lg border border-border-subtle bg-surface">
        <div class="grid grid-cols-1 gap-px bg-border-subtle sm:grid-cols-2 lg:grid-cols-4">
            <div class="bg-surface p-5">
                <p class="text-xs font-medium text-ink-muted">
                    {{ $user->isAdmin() ? 'Active employees' : ($user->isManager() ? 'Visible team members' : 'Your active profile') }}
                </p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ $activeEmployeeCount }}</p>
            </div>

            <div class="bg-surface p-5">
                <p class="text-xs font-medium text-ink-muted">Departments</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ $departmentCount }}</p>
            </div>

            <div class="bg-surface p-5">
                <p class="text-xs font-medium text-ink-muted">Pending leave requests</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums {{ $pendingLeaveCount > 0 ? 'text-amber-text' : 'text-ink' }}">
                    {{ $pendingLeaveCount }}
                </p>
            </div>

            <div class="bg-surface p-5">
                <p class="text-xs font-medium text-ink-muted">
                    {{ $user->isAdmin() ? 'Generated payslips' : 'Your payslips' }}
                </p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ $payslipCount }}</p>
            </div>
        </div>
    </section>

    <section aria-labelledby="today-attendance-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="flex flex-col gap-3 border-b border-border-subtle px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <h2 id="today-attendance-heading" class="text-base font-semibold text-ink">Today's attendance</h2>

            <div class="flex flex-wrap items-center gap-4 text-xs font-medium tabular-nums">
                <span class="text-status-present">Present: {{ $todayStatusCounts['present'] }}</span>
                <span class="text-status-pending">Late: {{ $todayStatusCounts['late'] }}</span>
                <span class="text-status-leave">Leave: {{ $todayStatusCounts['leave'] }}</span>
                <span class="text-status-absent">Absent: {{ $todayStatusCounts['absent'] }}</span>
            </div>
        </div>

        @if ($todayAttendances->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-ink">No attendance recorded yet today.</p>
                <p class="mt-1 text-xs text-ink-muted">Records appear here as soon as employees clock in.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[32rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                            <th scope="col" class="px-5 py-3">Employee</th>
                            <th scope="col" class="px-5 py-3">Clock in</th>
                            <th scope="col" class="px-5 py-3">Clock out</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($todayAttendances as $attendance)
                            @php
                                $status = (string) $attendance->status;
                                $statusClasses = match ($status) {
                                    'present' => 'text-status-present',
                                    'late' => 'text-status-pending',
                                    'leave' => 'text-status-leave',
                                    'absent' => 'text-status-absent',
                                    default => 'text-ink-muted',
                                };
                            @endphp
                            <tr>
                                <td class="px-5 py-3 font-medium text-ink">
                                    {{ $attendance->employee?->full_name ?? 'Unknown' }}
                                </td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">
                                    {{ $attendance->clock_in_at?->timezone($timezone)->format('H:i') ?? '-' }}
                                </td>
                                <td class="px-5 py-3 tabular-nums text-ink-muted">
                                    {{ $attendance->clock_out_at?->timezone($timezone)->format('H:i') ?? '-' }}
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center text-xs font-semibold {{ $statusClasses }}">
                                        {{ ucfirst($status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{ app(\App\Support\Extensions\ExtensionSlots::class)->render('dashboard.widgets', ['user' => $user]) }}
</div>
