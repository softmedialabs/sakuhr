@php
    $totalToday = array_sum($todayStatusCounts);
    $presentPct = $totalToday > 0 ? round(($todayStatusCounts['present'] / $totalToday) * 100, 1) : 0;
    $latePct = $totalToday > 0 ? round(($todayStatusCounts['late'] / $totalToday) * 100, 1) : 0;
    $leavePct = $totalToday > 0 ? round(($todayStatusCounts['leave'] / $totalToday) * 100, 1) : 0;
    $absentPct = $totalToday > 0 ? round(($todayStatusCounts['absent'] / $totalToday) * 100, 1) : 0;
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">Dashboard</h1>
            <p class="mt-1 text-sm text-ink-muted">
                @if ($companyName)
                    {{ $companyName }} ·
                @endif
                Live summary for <span class="font-medium tabular-nums text-ink">{{ $todayDate }}</span> ({{ $timezone }}).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <span wire:loading role="status" class="text-xs font-medium text-teal-primary">
                Refreshing...
            </span>

            @if (Route::has('leave.create') && $user->employee_id !== null)
                <a
                    href="{{ route('leave.create') }}"
                    wire:navigate
                    class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-border-subtle bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-xs hover:border-teal-primary hover:text-teal-primary"
                >
                    @include('partials.nav-icon', ['name' => 'leave', 'class' => 'h-4 w-4'])
                    <span>Request Leave</span>
                </a>
            @endif

            @if ($user->isAdmin() && Route::has('employees.create'))
                <a
                    href="{{ route('employees.create') }}"
                    wire:navigate
                    class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-teal-primary px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-teal-hover"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"></path>
                    </svg>
                    <span>Add Employee</span>
                </a>
            @elseif (Route::has('attendance.clock'))
                <a
                    href="{{ route('attendance.clock') }}"
                    wire:navigate
                    class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-teal-primary px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-teal-hover"
                >
                    @include('partials.nav-icon', ['name' => 'clock', 'class' => 'h-4 w-4'])
                    <span>Clock In / Out</span>
                </a>
            @endif
        </div>
    </div>

    <section aria-label="Workspace counts" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="sakuhr-card flex items-start justify-between gap-4 p-5 hover:border-teal-primary/40">
            <div class="min-w-0">
                <p class="text-xs font-medium text-ink-muted">
                    {{ $user->isAdmin() ? 'Active employees' : ($user->isManager() ? 'Visible team members' : 'Your active profile') }}
                </p>
                <p class="mt-2.5 text-3xl font-bold tracking-tight tabular-nums text-ink">{{ $activeEmployeeCount }}</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-soft text-teal-primary" aria-hidden="true">
                @include('partials.nav-icon', ['name' => 'employees', 'class' => 'h-5 w-5'])
            </span>
        </div>

        <div class="sakuhr-card flex items-start justify-between gap-4 p-5 hover:border-teal-primary/40">
            <div class="min-w-0">
                <p class="text-xs font-medium text-ink-muted">Departments</p>
                <p class="mt-2.5 text-3xl font-bold tracking-tight tabular-nums text-ink">{{ $departmentCount }}</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-subtle text-ink" aria-hidden="true">
                @include('partials.nav-icon', ['name' => 'departments', 'class' => 'h-5 w-5'])
            </span>
        </div>

        <div class="sakuhr-card flex items-start justify-between gap-4 p-5 hover:border-amber-indicator/50">
            <div class="min-w-0">
                <p class="text-xs font-medium text-ink-muted">Pending leave requests</p>
                <p class="mt-2.5 text-3xl font-bold tracking-tight tabular-nums {{ $pendingLeaveCount > 0 ? 'text-amber-text' : 'text-ink' }}">
                    {{ $pendingLeaveCount }}
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $pendingLeaveCount > 0 ? 'bg-amber-soft text-amber-text' : 'bg-surface-subtle text-ink-muted' }}" aria-hidden="true">
                @include('partials.nav-icon', ['name' => 'approvals', 'class' => 'h-5 w-5'])
            </span>
        </div>

        <div class="sakuhr-card flex items-start justify-between gap-4 p-5 hover:border-teal-primary/40">
            <div class="min-w-0">
                <p class="text-xs font-medium text-ink-muted">
                    {{ $user->isAdmin() ? 'Generated payslips' : 'Your payslips' }}
                </p>
                <p class="mt-2.5 text-3xl font-bold tracking-tight tabular-nums text-ink">{{ $payslipCount }}</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-status-leave-bg text-status-leave" aria-hidden="true">
                @include('partials.nav-icon', ['name' => 'payslip', 'class' => 'h-5 w-5'])
            </span>
        </div>
    </section>

    <section aria-labelledby="today-attendance-heading" class="sakuhr-card overflow-hidden">
        <div class="flex flex-col gap-4 border-b border-border-subtle px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 id="today-attendance-heading" class="text-base font-bold tracking-tight text-ink">Today's attendance</h2>
                <p class="mt-0.5 text-xs text-ink-muted">
                    {{ $totalToday > 0 ? $totalToday.' recorded today' : 'Waiting for first check-in today' }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold tabular-nums">
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-status-present-bg px-2.5 py-1 text-status-present">
                    <span class="h-1.5 w-1.5 rounded-full bg-status-present" aria-hidden="true"></span>
                    Present: {{ $todayStatusCounts['present'] }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-status-pending-bg px-2.5 py-1 text-status-pending">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-indicator" aria-hidden="true"></span>
                    Late: {{ $todayStatusCounts['late'] }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-status-leave-bg px-2.5 py-1 text-status-leave">
                    <span class="h-1.5 w-1.5 rounded-full bg-status-leave" aria-hidden="true"></span>
                    Leave: {{ $todayStatusCounts['leave'] }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-status-absent-bg px-2.5 py-1 text-status-absent">
                    <span class="h-1.5 w-1.5 rounded-full bg-status-absent" aria-hidden="true"></span>
                    Absent: {{ $todayStatusCounts['absent'] }}
                </span>
            </div>
        </div>

        @if ($totalToday > 0)
            <div class="border-b border-border-subtle bg-surface-subtle px-6 py-3" aria-hidden="true">
                <div class="flex h-2 w-full overflow-hidden rounded-full bg-border-subtle">
                    @if ($presentPct > 0)
                        <div class="h-full bg-status-present" style="width: {{ $presentPct }}%"></div>
                    @endif
                    @if ($latePct > 0)
                        <div class="h-full bg-amber-indicator" style="width: {{ $latePct }}%"></div>
                    @endif
                    @if ($leavePct > 0)
                        <div class="h-full bg-status-leave" style="width: {{ $leavePct }}%"></div>
                    @endif
                    @if ($absentPct > 0)
                        <div class="h-full bg-status-absent" style="width: {{ $absentPct }}%"></div>
                    @endif
                </div>
            </div>
        @endif

        @if ($todayAttendances->isEmpty())
            <div class="flex flex-col items-center px-6 py-12 text-center">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-soft text-teal-primary" aria-hidden="true">
                    @include('partials.nav-icon', ['name' => 'clock', 'class' => 'h-6 w-6'])
                </span>
                <p class="mt-4 text-sm font-semibold text-ink">No attendance recorded yet today.</p>
                <p class="mt-1 max-w-sm text-xs text-ink-muted">Records appear here automatically as soon as employees clock in.</p>
                @if (Route::has('attendance.clock'))
                    <a
                        href="{{ route('attendance.clock') }}"
                        wire:navigate
                        class="mt-5 inline-flex min-h-10 items-center gap-2 rounded-xl border border-border-subtle bg-surface px-4 py-2 text-xs font-semibold text-ink hover:border-teal-primary hover:text-teal-primary"
                    >
                        Go to Clock In / Out
                    </a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[32rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-surface-subtle text-xs font-semibold text-ink-muted">
                            <th scope="col" class="px-6 py-3">Employee</th>
                            <th scope="col" class="px-6 py-3">Clock in</th>
                            <th scope="col" class="px-6 py-3">Clock out</th>
                            <th scope="col" class="px-6 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($todayAttendances as $attendance)
                            @php
                                $status = (string) $attendance->status;
                                $employeeName = $attendance->employee?->full_name ?? 'Unknown';
                                $employeeInitials = collect(explode(' ', trim($employeeName)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('');
                                $statusPill = match ($status) {
                                    'present' => 'bg-status-present-bg text-status-present',
                                    'late' => 'bg-status-pending-bg text-status-pending',
                                    'leave' => 'bg-status-leave-bg text-status-leave',
                                    'absent' => 'bg-status-absent-bg text-status-absent',
                                    default => 'bg-surface-subtle text-ink-muted',
                                };
                                $statusDot = match ($status) {
                                    'present' => 'bg-status-present',
                                    'late' => 'bg-amber-indicator',
                                    'leave' => 'bg-status-leave',
                                    'absent' => 'bg-status-absent',
                                    default => 'bg-ink-muted',
                                };
                            @endphp
                            <tr>
                                <td class="px-6 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-teal-soft text-xs font-bold text-teal-hover" aria-hidden="true">
                                            {{ $employeeInitials !== '' ? $employeeInitials : '?' }}
                                        </span>
                                        <span class="font-semibold text-ink">{{ $employeeName }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-3.5 font-medium tabular-nums text-ink-muted">
                                    {{ $attendance->clock_in_at?->timezone($timezone)->format('H:i') ?? '-' }}
                                </td>
                                <td class="px-6 py-3.5 font-medium tabular-nums text-ink-muted">
                                    {{ $attendance->clock_out_at?->timezone($timezone)->format('H:i') ?? '-' }}
                                </td>
                                <td class="px-6 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold {{ $statusPill }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}" aria-hidden="true"></span>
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
