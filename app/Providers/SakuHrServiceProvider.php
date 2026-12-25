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
            'key' => 'attendance-group',
            'label' => 'Attendance',
            'icon' => 'clock',
            'order' => 20,
            'children' => [
                [
                    'key' => 'clock-in-out',
                    'label' => 'Clock In / Out',
                    'route' => 'attendance.clock',
                    'active' => 'attendance.clock',
                    'icon' => 'clock',
                    'order' => 10,
                    'ability' => 'record',
                    'ability_target' => Attendance::class,
                ],
                [
                    'key' => 'attendance-log',
                    'label' => 'Attendance Log',
                    'route' => 'attendance.index',
                    'active' => 'attendance.index',
                    'icon' => 'attendance',
                    'order' => 20,
                    'ability' => 'viewAny',
                    'ability_target' => Attendance::class,
                ],
            ],
        ]);

        $navigation->register('primary', [
            'key' => 'leave-group',
            'label' => 'Leave',
            'icon' => 'leave',
            'order' => 30,
            'children' => [
                [
                    'key' => 'leave-requests',
                    'label' => 'Leave Requests',
                    'route' => 'leave.index',
                    'active' => 'leave.index',
                    'icon' => 'leave',
                    'order' => 10,
                    'ability' => 'viewAny',
                    'ability_target' => LeaveRequest::class,
                ],
                [
                    'key' => 'leave-create',
                    'label' => 'Request Leave',
                    'route' => 'leave.create',
                    'active' => 'leave.create',
                    'icon' => 'calendar',
                    'order' => 20,
                    'ability' => 'create',
                    'ability_target' => LeaveRequest::class,
                ],
                [
                    'key' => 'leave-approvals',
                    'label' => 'Approvals',
                    'route' => 'leave.approvals',
                    'active' => 'leave.approvals',
                    'icon' => 'approvals',
                    'order' => 30,
                    'ability' => 'reviewLeaveApprovals',
                ],
                [
                    'key' => 'leave-config',
                    'label' => 'Configuration',
                    'icon' => 'settings',
                    'order' => 40,
                    'children' => [
                        [
                            'key' => 'leave-types',
                            'label' => 'Leave Types',
                            'route' => 'leave.types',
                            'active' => 'leave.types',
                            'order' => 10,
                            'ability' => 'manageSettings',
                            'ability_target' => CompanySetting::class,
                        ],
                        [
                            'key' => 'leave-balances',
                            'label' => 'Leave Balances',
                            'route' => 'leave.balances',
                            'active' => 'leave.balances',
                            'order' => 20,
                            'ability' => 'manageSettings',
                            'ability_target' => CompanySetting::class,
                        ],
                    ],
                ],
            ],
        ]);

        $navigation->register('primary', [
            'key' => 'payroll-group',
            'label' => 'Payroll',
            'icon' => 'payroll',
            'order' => 40,
            'children' => [
                [
                    'key' => 'my-payslips',
                    'label' => 'My Payslips',
                    'route' => 'payroll.my-payslips',
                    'active' => 'payroll.my-payslips',
                    'icon' => 'payslip',
                    'order' => 10,
                ],
                [
                    'key' => 'payroll-admin',
                    'label' => 'Administration',
                    'icon' => 'components',
                    'order' => 20,
                    'children' => [
                        [
                            'key' => 'payroll-periods',
                            'label' => 'Payroll Periods',
                            'route' => 'payroll.periods',
                            'active' => 'payroll.periods',
                            'order' => 10,
                            'ability' => 'managePayroll',
                            'ability_target' => PayrollPeriod::class,
                        ],
                        [
                            'key' => 'salary-components',
                            'label' => 'Salary Components',
                            'route' => 'payroll.components',
                            'active' => 'payroll.components',
                            'order' => 20,
                            'ability' => 'managePayroll',
                            'ability_target' => PayrollPeriod::class,
                        ],
                    ],
                ],
            ],
        ]);

        $navigation->register('primary', [
            'key' => 'org-group',
            'label' => 'Org',
            'icon' => 'employees',
            'order' => 50,
            'children' => [
                [
                    'key' => 'employees',
                    'label' => 'Employees',
                    'route' => 'employees.index',
                    'active' => 'employees.*',
                    'icon' => 'employees',
                    'order' => 10,
                    'ability' => 'viewAny',
                    'ability_target' => Employee::class,
                ],
                [
                    'key' => 'org-structure',
                    'label' => 'Structure',
                    'icon' => 'departments',
                    'order' => 20,
                    'children' => [
                        [
                            'key' => 'departments',
                            'label' => 'Departments',
                            'route' => 'organization.departments',
                            'active' => 'organization.departments',
                            'order' => 10,
                            'ability' => 'manageSettings',
                            'ability_target' => CompanySetting::class,
                        ],
                        [
                            'key' => 'positions',
                            'label' => 'Job Positions',
                            'route' => 'organization.positions',
                            'active' => 'organization.positions',
                            'order' => 20,
                            'ability' => 'manageSettings',
                            'ability_target' => CompanySetting::class,
                        ],
                    ],
                ],
            ],
        ]);

        $navigation->register('system', [
            'key' => 'settings-group',
            'label' => 'Settings',
            'icon' => 'settings',
            'order' => 10,
            'children' => [
                [
                    'key' => 'company-settings',
                    'label' => 'Company',
                    'route' => 'settings.company',
                    'active' => 'settings.company',
                    'icon' => 'settings',
                    'order' => 10,
                    'ability' => 'manageSettings',
                    'ability_target' => CompanySetting::class,
                ],
                [
                    'key' => 'time-policy',
                    'label' => 'Time & Calendar',
                    'icon' => 'calendar',
                    'order' => 20,
                    'children' => [
                        [
                            'key' => 'work-schedules',
                            'label' => 'Work Schedules',
                            'route' => 'settings.schedules',
                            'active' => 'settings.schedules',
                            'order' => 10,
                            'ability' => 'manageSettings',
                            'ability_target' => CompanySetting::class,
                        ],
                        [
                            'key' => 'holidays',
                            'label' => 'Holidays',
                            'route' => 'settings.holidays',
                            'active' => 'settings.holidays',
                            'order' => 20,
                            'ability' => 'manageSettings',
                            'ability_target' => CompanySetting::class,
                        ],
                    ],
                ],
            ],
        ]);

        $navigation->register('system', [
            'key' => 'api-tokens',
            'label' => 'Tokens',
            'route' => 'profile.tokens',
            'icon' => 'key',
            'order' => 20,
        ]);

        $navigation->register('system', [
            'key' => 'about',
            'label' => 'About',
            'route' => 'about',
            'icon' => 'info',
            'order' => 30,
        ]);
    }
}
