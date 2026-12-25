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
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\LeaveRequest;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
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
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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

        $navigation = $this->app->make(NavigationRegistry::class);

        $navigation->register('primary', [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'route' => 'dashboard',
            'icon' => 'dashboard',
            'order' => 10,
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
