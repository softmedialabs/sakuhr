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
}
