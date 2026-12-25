@php
    $totalToday = array_sum($todayStatusCounts);
    $attendedToday = $todayStatusCounts['present'] + $todayStatusCounts['late'];
    $attendanceRate = $activeEmployeeCount > 0
        ? min(100, (int) round(($attendedToday / $activeEmployeeCount) * 100))
        : 0;
    $ringCircumference = 2 * pi() * 24;
    $ringOffset = $ringCircumference * (1 - ($attendanceRate / 100));
    $maxTrend = max(1, collect($trend)->map(fn (array $d): int => max($d['attended'], $d['away']))->max() ?? 1);
    $hasTrendData = collect($trend)->sum(fn (array $d): int => $d['attended'] + $d['away']) > 0;
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-base-content">{{ $greeting }}, {{ $firstName }}!</h1>
            <p class="mt-1 text-sm text-ink-muted">
                @if ($companyName)
                    {{ $companyName }}.
                @endif
                Live workspace summary for <span class="font-medium tabular-nums text-base-content">{{ $todayDate }}</span>.
            </p>
        </div>

        <div
            class="inline-flex items-center gap-3 self-start rounded-2xl border border-base-300 bg-base-100 px-4 py-2.5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:self-auto"
            x-data="{
                tz: @js($timezone),
                label: @js($nowDisplay),
                tick() {
                    try {
                        const fmt = new Intl.DateTimeFormat('en-GB', {
                            timeZone: this.tz,
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit',
                            hour12: false
                        });
                        this.label = fmt.format(new Date()).replace(',', '');
                    } catch (e) {}
                }
            }"
            x-init="tick(); setInterval(() => tick(), 30000)"
        >
            <div>
                <p class="text-[11px] font-medium text-ink-muted">Current time ({{ $timezone }})</p>
                <p class="text-sm font-bold tabular-nums text-base-content" x-text="label">{{ $nowDisplay }}</p>
            </div>
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-soft text-primary" aria-hidden="true">
                @include('partials.nav-icon', ['name' => 'clock', 'class' => 'h-5 w-5'])
            </span>
        </div>
    </div>

    <section aria-label="Workspace counts" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="flex items-center justify-between gap-3 rounded-2xl border border-base-300 bg-base-100 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="min-w-0">
                <p class="text-xs font-medium text-ink-muted">
                    {{ $user->isAdmin() ? 'Active employees' : ($user->isManager() ? 'Visible team members' : 'Your active profile') }}
                </p>
                <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums text-base-content">{{ $activeEmployeeCount }}</p>
            </div>
            <div class="relative flex h-14 w-14 shrink-0 items-center justify-center" aria-hidden="true">
                <svg class="h-14 w-14 -rotate-90" viewBox="0 0 60 60">
                    <circle cx="30" cy="30" r="24" fill="none" stroke="#e2e8f0" stroke-width="5"></circle>
                    <circle
                        cx="30"
                        cy="30"
                        r="24"
                        fill="none"
                        stroke="#0f766e"
                        stroke-width="5"
                        stroke-linecap="round"
                        stroke-dasharray="{{ $ringCircumference }}"
                        stroke-dashoffset="{{ $ringOffset }}"
                    ></circle>
                </svg>
                <span class="absolute text-[11px] font-bold tabular-nums text-primary">{{ $attendanceRate }}%</span>
            </div>
        </div>

        <div class="flex items-start justify-between gap-3 rounded-2xl border border-base-300 bg-base-100 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="min-w-0">
                <p class="text-xs font-medium text-ink-muted">Departments</p>
                <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums text-base-content">{{ $departmentCount }}</p>
                <p class="mt-1.5 text-[11px] text-ink-muted">Active structure</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-soft text-primary" aria-hidden="true">
                @include('partials.nav-icon', ['name' => 'departments', 'class' => 'h-4 w-4'])
            </span>
        </div>

        <div class="flex items-start justify-between gap-3 rounded-2xl border border-base-300 bg-base-100 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="min-w-0">
                <p class="text-xs font-medium text-ink-muted">Pending leave requests</p>
                <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums {{ $pendingLeaveCount > 0 ? 'text-amber-text' : 'text-base-content' }}">{{ $pendingLeaveCount }}</p>
                <p class="mt-1.5 text-[11px] text-ink-muted">{{ $pendingLeaveCount > 0 ? 'Awaiting decision' : 'All caught up' }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $pendingLeaveCount > 0 ? 'bg-amber-soft text-amber-text' : 'bg-base-200 text-ink-muted' }}" aria-hidden="true">
                @include('partials.nav-icon', ['name' => 'approvals', 'class' => 'h-4 w-4'])
            </span>
        </div>

        <div class="flex items-start justify-between gap-3 rounded-2xl border border-base-300 bg-base-100 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="min-w-0">
                <p class="text-xs font-medium text-ink-muted">Checked in today</p>
                <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums text-base-content">{{ $attendedToday }}</p>
                <p class="mt-1.5 text-[11px] tabular-nums text-ink-muted">{{ $attendanceRate }}% of active</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-status-present-bg text-status-present" aria-hidden="true">
                @include('partials.nav-icon', ['name' => 'clock', 'class' => 'h-4 w-4'])
            </span>
        </div>

        <div class="flex items-start justify-between gap-3 rounded-2xl border border-base-300 bg-base-100 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="min-w-0">
                <p class="text-xs font-medium text-ink-muted">
                    {{ $user->isAdmin() ? 'Generated payslips' : 'Your payslips' }}
                </p>
                <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums text-base-content">{{ $payslipCount }}</p>
                <p class="mt-1.5 text-[11px] text-ink-muted">Saved snapshots</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-status-leave-bg text-status-leave" aria-hidden="true">
                @include('partials.nav-icon', ['name' => 'payslip', 'class' => 'h-4 w-4'])
            </span>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
        <section aria-labelledby="today-attendance-heading" class="overflow-hidden rounded-2xl border border-base-300 bg-base-100 shadow-[0_1px_2px_rgba(15,23,42,0.03)] xl:col-span-8">
            <div class="px-6 pt-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="today-attendance-heading" class="text-base font-bold tracking-tight text-base-content">Today's attendance</h2>
                    <span wire:loading role="status" class="loading loading-spinner loading-xs text-primary" aria-label="Updating attendance table"></span>
                </div>

                <div role="tablist" aria-label="Filter attendance by status" class="mt-4 flex flex-wrap gap-5 border-b border-base-300">
                    @foreach (['all' => 'All', 'present' => 'Present', 'late' => 'Late', 'leave' => 'Leave', 'absent' => 'Absent'] as $tabKey => $tabLabel)
                        @php
                            $isTabActive = $activeTab === $tabKey;
                            $tabCount = $tabKey === 'all' ? $totalToday : $todayStatusCounts[$tabKey];
                        @endphp
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $isTabActive ? 'true' : 'false' }}"
                            wire:click="setStatusTab('{{ $tabKey }}')"
                            class="-mb-px inline-flex items-center gap-1.5 border-b-2 pb-3 text-sm font-medium transition-colors {{ $isTabActive ? 'border-primary font-semibold text-primary' : 'border-transparent text-ink-muted hover:text-base-content' }}"
                        >
                            <span>{{ $tabLabel }}</span>
                            <span class="tabular-nums text-xs {{ $isTabActive ? 'text-primary' : 'text-ink-muted' }}">{{ $tabCount }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 px-6 py-3 text-xs font-medium text-ink-muted">
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-status-present" aria-hidden="true"></span> Present</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-indicator" aria-hidden="true"></span> Late</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-status-leave" aria-hidden="true"></span> Leave</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-status-absent" aria-hidden="true"></span> Absent</span>
            </div>

            @if ($todayAttendances->isEmpty())
                <div class="flex flex-col items-center px-6 py-12 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-soft text-primary" aria-hidden="true">
                        @include('partials.nav-icon', ['name' => 'clock', 'class' => 'h-6 w-6'])
                    </span>
                    <p class="mt-4 text-sm font-semibold text-base-content">No attendance records match this view.</p>
                    <p class="mt-1 max-w-sm text-xs text-ink-muted">Records appear here automatically as employees clock in today.</p>
                    @if (Route::has('attendance.clock'))
                        <a href="{{ route('attendance.clock') }}" wire:navigate class="btn btn-outline btn-sm mt-5 min-h-10 border-base-300 bg-base-100 hover:border-primary hover:bg-base-100 hover:text-primary">
                            Go to Clock In / Out
                        </a>
                    @endif
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="table min-w-[34rem]">
                        <thead>
                            <tr class="border-y border-base-300 bg-surface-subtle text-xs font-semibold text-ink-muted">
                                <th scope="col" class="px-6 py-3">Employee</th>
                                <th scope="col" class="px-4 py-3">Clock in</th>
                                <th scope="col" class="px-4 py-3">Clock out</th>
                                <th scope="col" class="px-6 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($todayAttendances as $attendance)
                                @php
                                    $status = (string) $attendance->status;
                                    $employeeName = $attendance->employee?->full_name ?? 'Unknown';
                                    $subtitle = collect([
                                        $attendance->employee?->department?->name,
                                        $attendance->employee?->employee_code,
                                    ])->filter()->implode(' · ');
                                    $employeeInitials = collect(explode(' ', trim($employeeName)))
                                        ->filter()
                                        ->take(2)
                                        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                        ->implode('');
                                    $statusDot = match ($status) {
                                        'present' => 'bg-status-present',
                                        'late' => 'bg-amber-indicator',
                                        'leave' => 'bg-status-leave',
                                        'absent' => 'bg-status-absent',
                                        default => 'bg-ink-muted',
                                    };
                                    $statusText = match ($status) {
                                        'present' => 'text-status-present',
                                        'late' => 'text-status-pending',
                                        'leave' => 'text-status-leave',
                                        'absent' => 'text-status-absent',
                                        default => 'text-ink-muted',
                                    };
                                @endphp
                                <tr wire:key="dash-att-{{ $attendance->id }}" class="hover:bg-base-200/50">
                                    <td class="px-6 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <div class="avatar avatar-placeholder shrink-0" aria-hidden="true">
                                                <div class="w-9 rounded-full bg-teal-soft text-xs font-bold text-teal-hover">
                                                    <span>{{ $employeeInitials !== '' ? $employeeInitials : '?' }}</span>
                                                </div>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-base-content">{{ $employeeName }}</p>
                                                @if ($subtitle !== '')
                                                    <p class="truncate text-xs text-ink-muted">{{ $subtitle }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 font-medium tabular-nums text-base-content">
                                        {{ $attendance->clock_in_at?->timezone($timezone)->format('H:i') ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 font-medium tabular-nums text-ink-muted">
                                        {{ $attendance->clock_out_at?->timezone($timezone)->format('H:i') ?? '-' }}
                                    </td>
                                    <td class="px-6 py-3.5">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $statusText }}">
                                            <span class="h-2 w-2 rounded-full {{ $statusDot }}" aria-hidden="true"></span>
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

        <div class="flex flex-col gap-5 xl:col-span-4">
            <section aria-labelledby="trend-heading" class="rounded-2xl border border-base-300 bg-base-100 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="trend-heading" class="text-base font-bold tracking-tight text-base-content">7-day attendance</h2>
                        <div class="mt-1.5 flex items-center gap-3 text-xs text-ink-muted">
                            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-primary" aria-hidden="true"></span> Attended</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-base-300" aria-hidden="true"></span> Leave/Absent</span>
                        </div>
                    </div>
                </div>

                @if (! $hasTrendData)
                    <div class="mt-8 rounded-xl bg-base-200/70 px-4 py-8 text-center">
                        <p class="text-xs font-medium text-ink-muted">No attendance records in the last 7 days yet.</p>
                    </div>
                @else
                    <div class="mt-6 flex h-36 items-end justify-between gap-2 px-1" role="img" aria-label="7-day attendance bar chart">
                        @foreach ($trend as $day)
                            @php
                                $attendedHeight = $day['attended'] > 0 ? max(10, (int) round(($day['attended'] / $maxTrend) * 100)) : 4;
                                $awayHeight = $day['away'] > 0 ? max(10, (int) round(($day['away'] / $maxTrend) * 100)) : 4;
                            @endphp
                            <div class="flex flex-1 flex-col items-center gap-2">
                                <div class="flex h-28 w-full items-end justify-center gap-1">
                                    <div
                                        class="w-2.5 rounded-t-md {{ $day['attended'] > 0 ? 'bg-primary' : 'bg-base-200' }}"
                                        style="height: {{ $attendedHeight }}%"
                                        title="{{ $day['date'] }}: {{ $day['attended'] }} attended"
                                    ></div>
                                    <div
                                        class="w-2.5 rounded-t-md {{ $day['away'] > 0 ? 'bg-slate-300' : 'bg-base-200' }}"
                                        style="height: {{ $awayHeight }}%"
                                        title="{{ $day['date'] }}: {{ $day['away'] }} leave or absent"
                                    ></div>
                                </div>
                                <span class="text-[11px] font-medium text-ink-muted">{{ $day['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section aria-labelledby="side-feed-heading" class="rounded-2xl border border-base-300 bg-base-100 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                @if ($pendingLeaves->isNotEmpty())
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="side-feed-heading" class="text-base font-bold tracking-tight text-base-content">Pending leave</h2>
                        @if (($user->isAdmin() || $user->isManager()) && Route::has('leave.approvals'))
                            <a href="{{ route('leave.approvals') }}" wire:navigate class="text-xs font-semibold text-primary hover:underline">Review all</a>
                        @elseif (Route::has('leave.index'))
                            <a href="{{ route('leave.index') }}" wire:navigate class="text-xs font-semibold text-primary hover:underline">View all</a>
                        @endif
                    </div>

                    <ul class="mt-4 space-y-3">
                        @foreach ($pendingLeaves as $leave)
                            @php
                                $leaveEmp = $leave->employee?->full_name ?? 'Unknown';
                                $leaveInit = collect(explode(' ', trim($leaveEmp)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('');
                            @endphp
                            <li wire:key="dash-leave-{{ $leave->id }}" class="flex items-center justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-soft text-xs font-bold text-amber-text" aria-hidden="true">{{ $leaveInit !== '' ? $leaveInit : '?' }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-base-content">{{ $leaveEmp }}</p>
                                        <p class="truncate text-xs text-ink-muted">
                                            {{ $leave->leaveType?->name ?? 'Leave' }} · {{ $leave->total_days }}d
                                        </p>
                                    </div>
                                </div>
                                <span class="shrink-0 text-xs font-medium tabular-nums text-ink-muted">
                                    {{ $leave->start_date?->format('d M') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="side-feed-heading" class="text-base font-bold tracking-tight text-base-content">Upcoming holidays</h2>
                        @if ($user->isAdmin() && Route::has('settings.holidays'))
                            <a href="{{ route('settings.holidays') }}" wire:navigate class="text-xs font-semibold text-primary hover:underline">Manage</a>
                        @endif
                    </div>

                    @if ($upcomingHolidays->isEmpty())
                        <p class="mt-4 rounded-xl bg-base-200/70 px-4 py-6 text-center text-xs text-ink-muted">
                            No upcoming holidays scheduled.
                        </p>
                    @else
                        <ul class="mt-4 space-y-3">
                            @foreach ($upcomingHolidays as $holiday)
                                <li wire:key="dash-holiday-{{ $holiday->id }}" class="flex items-center justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-teal-soft text-primary" aria-hidden="true">
                                            @include('partials.nav-icon', ['name' => 'calendar', 'class' => 'h-4 w-4'])
                                        </span>
                                        <span class="truncate text-sm font-medium text-base-content">{{ $holiday->name }}</span>
                                    </div>
                                    <span class="shrink-0 text-xs font-semibold tabular-nums text-ink-muted">
                                        {{ $holiday->date?->format('d M Y') }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </section>
        </div>
    </div>

    {{ app(\App\Support\Extensions\ExtensionSlots::class)->render('dashboard.widgets', ['user' => $user]) }}
</div>
