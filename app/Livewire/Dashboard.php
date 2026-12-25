<?php

namespace App\Livewire;

use App\Contracts\VisibilityScopeContract;
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\Payslip;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    private const ALLOWED_TABS = ['all', 'present', 'late', 'leave', 'absent'];

    public string $statusTab = 'all';

    /**
     * Switch the attendance table status filter tab.
     */
    public function setStatusTab(string $tab): void
    {
        if (! in_array($tab, self::ALLOWED_TABS, true)) {
            return;
        }

        $this->statusTab = $tab;
    }

    public function render(VisibilityScopeContract $scope): View
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        $settings = CompanySetting::query()->first();
        $timezone = is_string($settings?->timezone) && $settings->timezone !== ''
            ? $settings->timezone
            : (string) config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($timezone);
        $today = $now->toDateString();

        $greeting = match (true) {
            $now->hour < 12 => 'Good morning',
            $now->hour < 17 => 'Good afternoon',
            default => 'Good evening',
        };
        $firstName = trim(explode(' ', trim($user->name))[0]);

        /** @var Builder<Model> $employeeQuery */
        $employeeQuery = Employee::query();
        $activeEmployeeCount = $scope->apply($employeeQuery, $user, 'employees')
            ->where('employment_status', 'active')
            ->count();

        /** @var Builder<Model> $attendanceQuery */
        $attendanceQuery = Attendance::query();
        $scopedAttendance = $scope->apply($attendanceQuery, $user, 'attendances')
            ->whereDate('date', $today);

        $todayStatusCounts = [
            'present' => (clone $scopedAttendance)->where('status', 'present')->count(),
            'late' => (clone $scopedAttendance)->where('status', 'late')->count(),
            'leave' => (clone $scopedAttendance)->where('status', 'leave')->count(),
            'absent' => (clone $scopedAttendance)->where('status', 'absent')->count(),
        ];

        $activeTab = in_array($this->statusTab, self::ALLOWED_TABS, true) ? $this->statusTab : 'all';
        $tableQuery = (clone $scopedAttendance)
            ->with([
                'employee:id,full_name,employee_code,department_id',
                'employee.department:id,name',
            ])
            ->orderByDesc('clock_in_at');

        if ($activeTab !== 'all') {
            $tableQuery->where('status', $activeTab);
        }

        $todayAttendances = $tableQuery->limit(8)->get();

        /** @var Builder<Model> $leaveQuery */
        $leaveQuery = LeaveRequest::query();
        $scopedLeave = $scope->apply($leaveQuery, $user, 'leave_requests');
        $pendingLeaveCount = (clone $scopedLeave)->where('status', 'pending')->count();
        $pendingLeaves = (clone $scopedLeave)
            ->where('status', 'pending')
            ->with(['employee:id,full_name,employee_code', 'leaveType:id,name'])
            ->orderBy('start_date')
            ->limit(4)
            ->get();

        $upcomingHolidays = Holiday::query()
            ->whereDate('date', '>=', $today)
            ->orderBy('date')
            ->limit(4)
            ->get();

        /** @var Builder<Model> $payslipQuery */
        $payslipQuery = Payslip::query();
        $payslipCount = $scope->apply($payslipQuery, $user, 'payslips')->count();

        $trend = $this->buildSevenDayTrend($scope, $user, $now);

        return view('livewire.dashboard', [
            'user' => $user,
            'greeting' => $greeting,
            'firstName' => $firstName,
            'companyName' => $settings?->name,
            'timezone' => $timezone,
            'todayDate' => $now->format('d M Y'),
            'nowDisplay' => $now->format('d M Y, H:i'),
            'activeEmployeeCount' => $activeEmployeeCount,
            'departmentCount' => Department::query()->count(),
            'pendingLeaveCount' => $pendingLeaveCount,
            'pendingLeaves' => $pendingLeaves,
            'upcomingHolidays' => $upcomingHolidays,
            'payslipCount' => $payslipCount,
            'todayStatusCounts' => $todayStatusCounts,
            'todayAttendances' => $todayAttendances,
            'activeTab' => $activeTab,
            'trend' => $trend,
        ]);
    }

    /**
     * Build a real 7-day attendance summary for the dashboard bar chart.
     *
     * @return list<array{label: string, date: string, attended: int, away: int}>
     */
    protected function buildSevenDayTrend(VisibilityScopeContract $scope, User $user, Carbon $now): array
    {
        $start = $now->copy()->subDays(6)->toDateString();
        $end = $now->toDateString();

        /** @var Builder<Model> $query */
        $query = Attendance::query();
        $rows = $scope->apply($query, $user, 'attendances')
            ->whereDate('date', '>=', $start)
            ->whereDate('date', '<=', $end)
            ->get(['date', 'status']);

        $grouped = [];

        foreach ($rows as $row) {
            $dateValue = $row->getAttribute('date');
            $dateKey = $dateValue instanceof CarbonInterface
                ? $dateValue->toDateString()
                : substr((string) $dateValue, 0, 10);
            $status = (string) $row->getAttribute('status');

            $grouped[$dateKey] ??= ['attended' => 0, 'away' => 0];

            if ($status === 'present' || $status === 'late') {
                $grouped[$dateKey]['attended']++;
            } elseif ($status === 'leave' || $status === 'absent') {
                $grouped[$dateKey]['away']++;
            }
        }

        $series = [];

        for ($offset = 6; $offset >= 0; $offset--) {
            $day = $now->copy()->subDays($offset);
            $key = $day->toDateString();
            $counts = $grouped[$key] ?? ['attended' => 0, 'away' => 0];

            $series[] = [
                'label' => $day->format('D'),
                'date' => $day->format('d M'),
                'attended' => $counts['attended'],
                'away' => $counts['away'],
            ];
        }

        return $series;
    }
}
