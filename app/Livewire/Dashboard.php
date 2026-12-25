<?php

namespace App\Livewire;

use App\Contracts\VisibilityScopeContract;
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Payslip;
use App\Models\User;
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
    public function render(VisibilityScopeContract $scope): View
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        $settings = CompanySetting::query()->first();
        $timezone = is_string($settings?->timezone) && $settings->timezone !== ''
            ? $settings->timezone
            : (string) config('app.timezone', 'Asia/Jakarta');
        $today = Carbon::now($timezone)->toDateString();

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

        $todayAttendances = (clone $scopedAttendance)
            ->with('employee:id,full_name,employee_code')
            ->orderByDesc('clock_in_at')
            ->limit(8)
            ->get();

        /** @var Builder<Model> $leaveQuery */
        $leaveQuery = LeaveRequest::query();
        $pendingLeaveCount = $scope->apply($leaveQuery, $user, 'leave_requests')
            ->where('status', 'pending')
            ->count();

        /** @var Builder<Model> $payslipQuery */
        $payslipQuery = Payslip::query();
        $payslipCount = $scope->apply($payslipQuery, $user, 'payslips')->count();

        return view('livewire.dashboard', [
            'user' => $user,
            'companyName' => $settings?->name,
            'timezone' => $timezone,
            'todayDate' => Carbon::now($timezone)->format('d M Y'),
            'activeEmployeeCount' => $activeEmployeeCount,
            'departmentCount' => Department::query()->count(),
            'pendingLeaveCount' => $pendingLeaveCount,
            'payslipCount' => $payslipCount,
            'todayStatusCounts' => $todayStatusCounts,
            'todayAttendances' => $todayAttendances,
        ]);
    }
}
