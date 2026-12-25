<?php

namespace Tests\Unit;

use App\Contracts\ApprovalResolverContract;
use App\Contracts\AttendanceScheduleResolverContract;
use App\Contracts\AuditRecorderContract;
use App\Contracts\BrandingResolverContract;
use App\Contracts\PayrollCalculatorContract;
use App\Contracts\PayrollExporterContract;
use App\Contracts\PermissionGateContract;
use App\Contracts\VisibilityScopeContract;
use App\Events\AttendanceRecorded;
use App\Events\EmployeeCreated;
use App\Events\LeaveApproved;
use App\Events\LeaveRejected;
use App\Events\LeaveSubmitted;
use App\Events\PayrollDrafted;
use App\Events\PayrollFinalized;
use App\Models\User;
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
use App\Support\Extensions\SakuHr;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\HtmlString;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class ExtensionPointsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        SakuHr::reset();

        parent::tearDown();
    }

    public function test_booting_model_hooks_fire_only_for_exact_matching_class(): void
    {
        $matched = new class extends Model {};
        $other = new class extends Model {};
        $calls = [];

        SakuHr::bootingModel($matched::class, function (Model $model) use (&$calls): void {
            $calls[] = $model::class;
        });

        SakuHr::applyModelHooks($other);
        SakuHr::applyModelHooks($matched);

        $this->assertSame([$matched::class], $calls);
    }

    public function test_livewire_override_returns_default_then_override_and_resets(): void
    {
        $alias = 'sakuhr.dashboard';
        $default = 'App\\Livewire\\DefaultDashboard';
        $override = 'Enterprise\\Livewire\\CustomDashboard';

        $this->assertSame($default, SakuHr::resolveLivewire($alias, $default));

        SakuHr::overrideLivewire($alias, $override);
        $this->assertSame($override, SakuHr::resolveLivewire($alias, $default));

        SakuHr::reset();
        $this->assertSame($default, SakuHr::resolveLivewire($alias, $default));
    }

    public function test_extension_slots_return_empty_html_string_for_unknown_slot(): void
    {
        $slots = $this->app->make(ExtensionSlots::class);
        $result = $slots->render('unknown.slot', ['key' => 'value']);

        $this->assertInstanceOf(HtmlString::class, $result);
        $this->assertSame('', $result->toHtml());
    }

    public function test_extension_slots_render_callbacks_in_ascending_priority_order(): void
    {
        $slots = new ExtensionSlots;

        $slots->register('header.actions', fn (array $context): string => '<span>'.$context['name'].':late</span>', 20);
        $slots->register('header.actions', fn (array $context): string => '<span>'.$context['name'].':early</span>', 5);
        $slots->register('header.actions', fn (array $context): string => '<span>'.$context['name'].':mid</span>');

        $rendered = $slots->render('header.actions', ['name' => 'ok']);

        $this->assertSame(
            '<span>ok:early</span><span>ok:mid</span><span>ok:late</span>',
            $rendered->toHtml()
        );
    }

    public function test_navigation_registry_groups_sorts_and_replaces_existing_key(): void
    {
        $registry = new NavigationRegistry;

        $registry->register('hr', [
            'key' => 'leave',
            'label' => 'Leave',
            'route' => 'leave.index',
            'order' => 20,
        ]);
        $registry->register('hr', [
            'key' => 'employees',
            'label' => 'Employees',
            'route' => 'employees.index',
            'order' => 10,
        ]);
        $registry->register('hr', [
            'key' => 'leave',
            'label' => 'Leave Requests',
            'route' => 'leave.requests',
            'order' => 5,
            'ability' => 'leave.view',
        ]);
        $registry->register('settings', [
            'key' => 'profile',
            'label' => 'Company',
            'route' => 'settings.company',
        ]);

        $all = $registry->all();

        $this->assertSame(['hr', 'settings'], array_keys($all));
        $this->assertCount(2, $all['hr']);
        $this->assertSame(['leave', 'employees'], array_column($all['hr'], 'key'));
        $this->assertSame('Leave Requests', $all['hr'][0]['label']);
        $this->assertSame('leave.view', $all['hr'][0]['ability']);
        $this->assertSame(100, $all['settings'][0]['order']);
    }

    public function test_registries_are_bound_as_singletons_in_container(): void
    {
        $this->assertSame(
            $this->app->make(NavigationRegistry::class),
            $this->app->make(NavigationRegistry::class)
        );
        $this->assertSame(
            $this->app->make(ExtensionSlots::class),
            $this->app->make(ExtensionSlots::class)
        );
    }

    public function test_all_contracts_resolve_to_default_implementations(): void
    {
        $bindings = [
            VisibilityScopeContract::class => DefaultVisibilityScope::class,
            BrandingResolverContract::class => DefaultBrandingResolver::class,
            AuditRecorderContract::class => NoopAuditRecorder::class,
            ApprovalResolverContract::class => SingleLevelApprovalResolver::class,
            PayrollCalculatorContract::class => FlatPayrollCalculator::class,
            PayrollExporterContract::class => BasicPayrollExporter::class,
            PermissionGateContract::class => RolePermissionGate::class,
            AttendanceScheduleResolverContract::class => SingleScheduleResolver::class,
        ];

        foreach ($bindings as $contract => $expected) {
            $this->assertInstanceOf($expected, $this->app->make($contract));
        }
    }

    public function test_default_branding_resolver_exposes_sakuhr_identity(): void
    {
        $branding = $this->app->make(BrandingResolverContract::class);

        $this->assertSame('SakuHR', $branding->appName());
        $this->assertStringContainsString('Powered by Softmedia Labs', strip_tags($branding->attributionHtml()));
        $this->assertNull($branding->logoUrl());
    }

    public function test_default_contract_stubs_return_safe_baseline_values(): void
    {
        $user = new User(['name' => 'Test User', 'email' => 'test@example.test']);
        $user->setAttribute('role', 'admin');

        $subject = new class extends Model {};
        $period = new class extends Model {};
        $now = CarbonImmutable::parse('2026-01-15 08:30:00');
        $query = User::query();

        $this->assertSame($query, $this->app->make(VisibilityScopeContract::class)->apply($query, $user, 'employees'));
        $this->assertNull($this->app->make(ApprovalResolverContract::class)->resolveApprover($subject));
        $this->assertSame('present', $this->app->make(AttendanceScheduleResolverContract::class)->evaluateClockIn($subject, $now));

        $gate = $this->app->make(PermissionGateContract::class);
        $this->assertTrue($gate->hasRole($user, 'admin'));
        $this->assertFalse($gate->hasRole($user, 'employee'));
        $this->assertFalse($gate->allows($user, 'payroll.finalize', $period));

        $payroll = $this->app->make(PayrollCalculatorContract::class)->calculate($subject, $period);
        $this->assertSame(0, $payroll['basic_salary']);
        $this->assertSame(0, $payroll['earnings_total']);
        $this->assertSame(0, $payroll['deductions_total']);
        $this->assertSame(0, $payroll['net_salary']);
        $this->assertSame([], $payroll['line_items']);
        $this->assertSame([], $payroll['attendance_summary']);

        $this->app->make(AuditRecorderContract::class)->record('employee.created', $subject, ['source' => 'test']);

        $response = $this->app->make(PayrollExporterContract::class)->exportAttendanceSummary($now, $now);
        $this->assertInstanceOf(StreamedResponse::class, $response);

        ob_start();
        $response->sendContent();
        $csv = (string) ob_get_clean();

        $this->assertSame(
            "date,employee_code,employee_name,status,clock_in_at,clock_out_at,is_flagged_location,notes\n",
            $csv
        );
    }

    public function test_domain_events_expose_expected_public_properties(): void
    {
        $employee = new class extends Model {};
        $attendance = new class extends Model {};
        $leave = new class extends Model {};
        $period = new class extends Model {};
        $approver = new User(['name' => 'Approver', 'email' => 'approver@example.test']);

        $employeeCreated = new EmployeeCreated($employee);
        $attendanceRecorded = new AttendanceRecorded($attendance, 'clock_in');
        $leaveSubmitted = new LeaveSubmitted($leave);
        $leaveApproved = new LeaveApproved($leave, $approver);
        $leaveRejectedDefault = new LeaveRejected($leave, $approver);
        $leaveRejected = new LeaveRejected($leave, $approver, 'Insufficient balance');
        $payrollDrafted = new PayrollDrafted($period);
        $payrollFinalized = new PayrollFinalized($period);

        $this->assertSame($employee, $employeeCreated->employee);
        $this->assertSame($attendance, $attendanceRecorded->attendance);
        $this->assertSame('clock_in', $attendanceRecorded->action);
        $this->assertSame($leave, $leaveSubmitted->leaveRequest);
        $this->assertSame($leave, $leaveApproved->leaveRequest);
        $this->assertSame($approver, $leaveApproved->approver);
        $this->assertSame('', $leaveRejectedDefault->reason);
        $this->assertSame($leave, $leaveRejected->leaveRequest);
        $this->assertSame($approver, $leaveRejected->approver);
        $this->assertSame('Insufficient balance', $leaveRejected->reason);
        $this->assertSame($period, $payrollDrafted->payrollPeriod);
        $this->assertSame($period, $payrollFinalized->payrollPeriod);
    }
}
