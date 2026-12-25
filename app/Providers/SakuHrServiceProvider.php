<?php

namespace App\Providers;

use App\Contracts\ApprovalResolverContract;
use App\Contracts\AttendanceScheduleResolverContract;
use App\Contracts\AuditRecorderContract;
use App\Contracts\BrandingResolverContract;
use App\Contracts\PayrollCalculatorContract;
use App\Contracts\PayrollExporterContract;
use App\Contracts\PermissionGateContract;
use App\Contracts\VisibilityScopeContract;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\LeaveRequest;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use App\Models\User;
use App\Policies\AttendancePolicy;
use App\Policies\CompanySettingsPolicy;
use App\Policies\EmployeeDocumentPolicy;
use App\Policies\EmployeePolicy;
use App\Policies\LeaveRequestPolicy;
use App\Policies\PayrollPolicy;
use App\Support\Extensions\Defaults\BasicPayrollExporter;
use App\Support\Extensions\Defaults\DefaultBrandingResolver;
use App\Support\Extensions\Defaults\DefaultVisibilityScope;
use App\Support\Extensions\Defaults\FlatPayrollCalculator;
use App\Support\Extensions\Defaults\NoopAuditRecorder;
use App\Support\Extensions\Defaults\RolePermissionGate;
use App\Support\Extensions\Defaults\SingleLevelApprovalResolver;
use App\Support\Extensions\Defaults\SingleScheduleResolver;
use App\Support\Extensions\ExtensionSlots;
use App\Support\Extensions\NavigationRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class SakuHrServiceProvider extends ServiceProvider
{
    /**
     * Register SakuHR extension registries and default contract bindings.
     */
    public function register(): void
    {
        $this->app->singleton(NavigationRegistry::class);
        $this->app->singleton(ExtensionSlots::class);

        $this->app->bind(VisibilityScopeContract::class, DefaultVisibilityScope::class);
        $this->app->bind(BrandingResolverContract::class, DefaultBrandingResolver::class);
        $this->app->bind(AuditRecorderContract::class, NoopAuditRecorder::class);
        $this->app->bind(ApprovalResolverContract::class, SingleLevelApprovalResolver::class);
        $this->app->bind(PayrollCalculatorContract::class, FlatPayrollCalculator::class);
        $this->app->bind(PayrollExporterContract::class, BasicPayrollExporter::class);
        $this->app->bind(PermissionGateContract::class, RolePermissionGate::class);
        $this->app->bind(AttendanceScheduleResolverContract::class, SingleScheduleResolver::class);
    }

    /**
     * Register authorization policies and live navigation entries.
     */
    public function boot(): void
    {
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(EmployeeDocument::class, EmployeeDocumentPolicy::class);
        Gate::policy(Attendance::class, AttendancePolicy::class);
        Gate::policy(LeaveRequest::class, LeaveRequestPolicy::class);
        Gate::policy(PayrollPeriod::class, PayrollPolicy::class);
        Gate::policy(Payslip::class, PayrollPolicy::class);
        Gate::policy(CompanySetting::class, CompanySettingsPolicy::class);

        Gate::define('reviewLeaveApprovals', function (User $user): bool {
            return $user->is_active && ($user->isAdmin() || $user->isManager());
        });

        Livewire::addPersistentMiddleware([
            EnsureUserIsActive::class,
        ]);

        RateLimiter::for('api', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(60)->by((string) $key);
        });

        $navigation = $this->app->make(NavigationRegistry::class);

        $navigation->register('primary', [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'route' => 'dashboard',
            'icon' => 'dashboard',
            'order' => 10,
        ]);

        $navigation->register('primary', [
            'key' => 'clock-in-out',
            'label' => 'Clock In / Out',
            'route' => 'attendance.clock',
            'icon' => 'clock',
            'order' => 15,
            'ability' => 'record',
            'ability_target' => Attendance::class,
        ]);

        $navigation->register('primary', [
            'key' => 'attendance',
            'label' => 'Attendance',
            'route' => 'attendance.index',
            'active' => 'attendance.index',
            'icon' => 'attendance',
            'order' => 18,
            'ability' => 'viewAny',
            'ability_target' => Attendance::class,
        ]);

        $navigation->register('primary', [
            'key' => 'employees',
            'label' => 'Employees',
            'route' => 'employees.index',
            'active' => 'employees.*',
            'icon' => 'employees',
            'order' => 20,
            'ability' => 'viewAny',
            'ability_target' => Employee::class,
        ]);

        $navigation->register('primary', [
            'key' => 'leave-requests',
            'label' => 'Leave Requests',
            'route' => 'leave.index',
            'active' => 'leave.index',
            'icon' => 'leave',
            'order' => 22,
            'ability' => 'viewAny',
            'ability_target' => LeaveRequest::class,
        ]);

        $navigation->register('primary', [
            'key' => 'leave-approvals',
            'label' => 'Leave Approvals',
            'route' => 'leave.approvals',
            'active' => 'leave.approvals',
            'icon' => 'approvals',
            'order' => 24,
            'ability' => 'reviewLeaveApprovals',
        ]);

        $navigation->register('primary', [
            'key' => 'my-payslips',
            'label' => 'My Payslips',
            'route' => 'payroll.my-payslips',
            'active' => 'payroll.my-payslips',
            'icon' => 'payslip',
            'order' => 26,
        ]);

        $navigation->register('payroll', [
            'key' => 'payroll-periods',
            'label' => 'Payroll Periods',
            'route' => 'payroll.periods',
            'active' => 'payroll.periods',
            'icon' => 'payroll',
            'order' => 28,
            'ability' => 'managePayroll',
            'ability_target' => PayrollPeriod::class,
        ]);

        $navigation->register('payroll', [
            'key' => 'salary-components',
            'label' => 'Salary Components',
            'route' => 'payroll.components',
            'active' => 'payroll.components',
            'icon' => 'components',
            'order' => 29,
            'ability' => 'managePayroll',
            'ability_target' => PayrollPeriod::class,
        ]);

        $navigation->register('organization', [
            'key' => 'departments',
            'label' => 'Departments',
            'route' => 'organization.departments',
            'icon' => 'departments',
            'order' => 30,
            'ability' => 'manageSettings',
            'ability_target' => CompanySetting::class,
        ]);

        $navigation->register('organization', [
            'key' => 'positions',
            'label' => 'Job positions',
            'route' => 'organization.positions',
            'icon' => 'positions',
            'order' => 40,
            'ability' => 'manageSettings',
            'ability_target' => CompanySetting::class,
        ]);

        $navigation->register('settings', [
            'key' => 'company-settings',
            'label' => 'Company',
            'route' => 'settings.company',
            'icon' => 'settings',
            'order' => 50,
            'ability' => 'manageSettings',
            'ability_target' => CompanySetting::class,
        ]);

        $navigation->register('settings', [
            'key' => 'work-schedules',
            'label' => 'Work schedules',
            'route' => 'settings.schedules',
            'icon' => 'schedule',
            'order' => 60,
            'ability' => 'manageSettings',
            'ability_target' => CompanySetting::class,
        ]);

        $navigation->register('settings', [
            'key' => 'holidays',
            'label' => 'Holidays',
            'route' => 'settings.holidays',
            'icon' => 'calendar',
            'order' => 70,
            'ability' => 'manageSettings',
            'ability_target' => CompanySetting::class,
        ]);

        $navigation->register('settings', [
            'key' => 'leave-types',
            'label' => 'Leave Types',
            'route' => 'leave.types',
            'icon' => 'leave',
            'order' => 75,
            'ability' => 'manageSettings',
            'ability_target' => CompanySetting::class,
        ]);

        $navigation->register('settings', [
            'key' => 'leave-balances',
            'label' => 'Leave Balances',
            'route' => 'leave.balances',
            'icon' => 'calendar',
            'order' => 80,
            'ability' => 'manageSettings',
            'ability_target' => CompanySetting::class,
        ]);

        $navigation->register('system', [
            'key' => 'api-tokens',
            'label' => 'API Tokens',
            'route' => 'profile.tokens',
            'icon' => 'key',
            'order' => 90,
        ]);

        $navigation->register('system', [
            'key' => 'about',
            'label' => 'About',
            'route' => 'about',
            'icon' => 'info',
            'order' => 100,
        ]);
    }
}
