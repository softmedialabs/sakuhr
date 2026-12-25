<?php

namespace Tests\Feature;

use App\Contracts\VisibilityScopeContract;
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\LeaveRequest;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use App\Models\User;
use App\Support\Extensions\Defaults\RolePermissionGate;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_root_and_dashboard(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/about')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_is_redirected_from_root_to_dashboard(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_active_user_can_login_and_reach_dashboard(): void
    {
        $employee = Employee::factory()->create();
        $user = User::factory()->create([
            'email' => 'active@example.test',
            'password' => Hash::make('secret123'),
            'role' => 'employee',
            'is_active' => true,
            'employee_id' => $employee->id,
        ]);

        $response = $this->post('/login', [
            'email' => 'active@example.test',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Powered by', false)
            ->assertSee('Softmedia Labs');
    }

    public function test_inactive_user_cannot_login(): void
    {
        Event::fake([Login::class]);

        User::factory()->create([
            'email' => 'inactive@example.test',
            'password' => Hash::make('secret123'),
            'is_active' => false,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'inactive@example.test',
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        Event::assertNotDispatched(Login::class);
        $this->assertGuest();
    }

    public function test_repeated_failed_login_attempts_are_rate_limited(): void
    {
        User::factory()->create([
            'email' => 'ratelimit@example.test',
            'password' => Hash::make('correct-password'),
            'is_active' => true,
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/login')->post('/login', [
                'email' => 'ratelimit@example.test',
                'password' => 'wrong-password',
            ])->assertRedirect('/login');
        }

        $throttled = $this->post('/login', [
            'email' => 'ratelimit@example.test',
            'password' => 'wrong-password',
        ]);

        $throttled->assertStatus(429);
        $throttled->assertHeader('Retry-After');
        $throttled->assertSee('Too many login attempts');
        $this->assertGuest();
    }

    public function test_logout_invalidates_session_and_redirects_to_login(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_user_deactivated_mid_session_is_logged_out_and_redirected_to_login(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();

        $user->update(['is_active' => false]);

        $this->get('/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_policy_matrix_grants_full_access(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $employee = Employee::factory()->create();
        $document = EmployeeDocument::query()->create([
            'employee_id' => $employee->id,
            'type' => 'id_card',
            'file_path' => 'documents/id.pdf',
            'original_filename' => 'id.pdf',
            'uploaded_by' => $admin->id,
        ]);
        $payslip = Payslip::factory()->create(['employee_id' => $employee->id]);
        $gate = app(RolePermissionGate::class);

        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', Employee::class));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $employee));
        $this->assertTrue(Gate::forUser($admin)->allows('create', Employee::class));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $employee));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $employee));
        $this->assertTrue(Gate::forUser($admin)->allows('viewSensitive', $employee));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $document));
        $this->assertTrue(Gate::forUser($admin)->allows('managePayroll', PayrollPeriod::class));
        $this->assertTrue(Gate::forUser($admin)->allows('viewPayslip', $payslip));
        $this->assertTrue(Gate::forUser($admin)->allows('downloadPayslip', $payslip));
        $this->assertTrue(Gate::forUser($admin)->allows('manageSettings', CompanySetting::class));
        $this->assertTrue($gate->allows($admin, 'viewSensitive', $employee));
    }

    public function test_manager_can_view_team_but_cannot_access_subordinate_pii_or_payslips(): void
    {
        $otherDepartment = Department::factory()->create();
        $managedDepartment = Department::factory()->create();

        $managerEmployee = Employee::factory()->create(['department_id' => $managedDepartment->id]);
        $managedDepartment->update(['manager_id' => $managerEmployee->id]);

        $directReport = Employee::factory()->create([
            'department_id' => $otherDepartment->id,
            'manager_id' => $managerEmployee->id,
        ]);
        $deptMember = Employee::factory()->create([
            'department_id' => $managedDepartment->id,
            'manager_id' => null,
        ]);
        $unrelated = Employee::factory()->create([
            'department_id' => $otherDepartment->id,
            'manager_id' => null,
        ]);

        $manager = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $managerEmployee->id,
        ]);
        $subordinateDoc = EmployeeDocument::query()->create([
            'employee_id' => $directReport->id,
            'type' => 'contract',
            'file_path' => 'documents/contract.pdf',
            'original_filename' => 'contract.pdf',
            'uploaded_by' => $manager->id,
        ]);
        $subordinatePayslip = Payslip::factory()->create(['employee_id' => $directReport->id]);
        $ownPayslip = Payslip::factory()->create(['employee_id' => $managerEmployee->id]);
        $teamLeave = LeaveRequest::factory()->create([
            'employee_id' => $deptMember->id,
            'status' => 'pending',
        ]);
        $unrelatedLeave = LeaveRequest::factory()->create([
            'employee_id' => $unrelated->id,
            'status' => 'pending',
        ]);

        $this->assertTrue(Gate::forUser($manager)->allows('view', $directReport));
        $this->assertTrue(Gate::forUser($manager)->allows('view', $deptMember));
        $this->assertFalse(Gate::forUser($manager)->allows('view', $unrelated));

        $this->assertTrue(Gate::forUser($manager)->allows('viewSensitive', $managerEmployee));
        $this->assertFalse(Gate::forUser($manager)->allows('viewSensitive', $directReport));
        $this->assertFalse(Gate::forUser($manager)->allows('viewSensitive', $deptMember));

        $this->assertFalse(Gate::forUser($manager)->allows('view', $subordinateDoc));
        $this->assertFalse(Gate::forUser($manager)->allows('viewPayslip', $subordinatePayslip));
        $this->assertFalse(Gate::forUser($manager)->allows('downloadPayslip', $subordinatePayslip));
        $this->assertTrue(Gate::forUser($manager)->allows('downloadPayslip', $ownPayslip));

        $this->assertTrue(Gate::forUser($manager)->allows('approve', $teamLeave));
        $this->assertFalse(Gate::forUser($manager)->allows('approve', $unrelatedLeave));

        $ownLeave = LeaveRequest::factory()->create([
            'employee_id' => $managerEmployee->id,
            'status' => 'pending',
        ]);
        $this->assertFalse(Gate::forUser($manager)->allows('approve', $ownLeave));

        $inactiveAdmin = User::factory()->create([
            'role' => 'admin',
            'is_active' => false,
        ]);
        $this->assertFalse(Gate::forUser($inactiveAdmin)->allows('viewAny', Employee::class));
        $this->assertFalse(Gate::forUser($inactiveAdmin)->allows('view', $directReport));
        $this->assertFalse(Gate::forUser($inactiveAdmin)->allows('manageSettings', CompanySetting::class));
    }

    public function test_employee_only_accesses_self_records(): void
    {
        $self = Employee::factory()->create();
        $other = Employee::factory()->create();
        $user = User::factory()->create([
            'role' => 'employee',
            'is_active' => true,
            'employee_id' => $self->id,
        ]);

        $selfPayslip = Payslip::factory()->create(['employee_id' => $self->id]);
        $otherPayslip = Payslip::factory()->create(['employee_id' => $other->id]);
        $pendingSelfLeave = LeaveRequest::factory()->create([
            'employee_id' => $self->id,
            'status' => 'pending',
        ]);
        $approvedSelfLeave = LeaveRequest::factory()->create([
            'employee_id' => $self->id,
            'status' => 'approved',
        ]);

        $this->assertTrue(Gate::forUser($user)->allows('view', $self));
        $this->assertTrue(Gate::forUser($user)->allows('viewSensitive', $self));
        $this->assertTrue(Gate::forUser($user)->allows('downloadPayslip', $selfPayslip));
        $this->assertTrue(Gate::forUser($user)->allows('cancel', $pendingSelfLeave));

        $this->assertFalse(Gate::forUser($user)->allows('view', $other));
        $this->assertFalse(Gate::forUser($user)->allows('viewSensitive', $other));
        $this->assertFalse(Gate::forUser($user)->allows('downloadPayslip', $otherPayslip));
        $this->assertFalse(Gate::forUser($user)->allows('cancel', $approvedSelfLeave));
        $this->assertFalse(Gate::forUser($user)->allows('export', Attendance::class));
    }

    public function test_default_visibility_scope_filters_resources_and_blocks_inactive_users(): void
    {
        $scope = app(VisibilityScopeContract::class);

        $managedDept = Department::factory()->create();
        $otherDept = Department::factory()->create();

        $managerEmployee = Employee::factory()->create(['department_id' => $managedDept->id]);
        $managedDept->update(['manager_id' => $managerEmployee->id]);

        $directReport = Employee::factory()->create([
            'department_id' => $otherDept->id,
            'manager_id' => $managerEmployee->id,
        ]);
        $deptMember = Employee::factory()->create([
            'department_id' => $managedDept->id,
            'manager_id' => null,
        ]);
        $unrelated = Employee::factory()->create([
            'department_id' => $otherDept->id,
            'manager_id' => null,
        ]);

        foreach ([$managerEmployee, $directReport, $deptMember, $unrelated] as $employee) {
            Attendance::factory()->create(['employee_id' => $employee->id]);
            LeaveRequest::factory()->create(['employee_id' => $employee->id]);
            Payslip::factory()->create(['employee_id' => $employee->id]);
        }

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $manager = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $managerEmployee->id,
        ]);
        $inactiveAdmin = User::factory()->create(['role' => 'admin', 'is_active' => false]);

        $this->assertCount(4, $scope->apply(Employee::query(), $admin, 'employees')->get());
        $this->assertCount(4, $scope->apply(Payslip::query(), $admin, 'payslips')->get());

        $expectedTeamIds = collect([$managerEmployee->id, $directReport->id, $deptMember->id])->sort()->values()->all();

        $this->assertSame(
            $expectedTeamIds,
            $scope->apply(Employee::query(), $manager, 'employees')->pluck('id')->sort()->values()->all()
        );
        $this->assertSame(
            $expectedTeamIds,
            $scope->apply(Attendance::query(), $manager, 'attendances')->pluck('employee_id')->sort()->values()->all()
        );
        $this->assertSame(
            $expectedTeamIds,
            $scope->apply(LeaveRequest::query(), $manager, 'leave_requests')->pluck('employee_id')->sort()->values()->all()
        );
        $this->assertSame(
            [$managerEmployee->id],
            $scope->apply(Payslip::query(), $manager, 'payslips')->pluck('employee_id')->all()
        );

        $this->assertCount(0, $scope->apply(Employee::query(), $inactiveAdmin, 'employees')->get());
        $this->assertCount(0, $scope->apply(Payslip::query(), $inactiveAdmin, 'payslips')->get());

        $unlinkedEmployee = User::factory()->create([
            'role' => 'employee',
            'is_active' => true,
            'employee_id' => null,
        ]);
        $this->assertCount(0, $scope->apply(Employee::query(), $unlinkedEmployee, 'employees')->get());
        $this->assertCount(0, $scope->apply(Employee::query(), $admin, 'unknown_resource')->get());
    }

    public function test_dashboard_and_about_shell_meet_accessibility_real_data_and_opsec_rules(): void
    {
        Employee::factory()->count(3)->create(['employment_status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $loginHtml = $this->get('/login')->assertOk()->getContent();
        $this->assertIsString($loginHtml);
        $this->assertStringContainsString('<html lang="en" data-theme="sakuhr">', $loginHtml);
        $this->assertStringContainsString('<label for="email"', $loginHtml);
        $this->assertStringContainsString('autocomplete="email"', $loginHtml);
        $this->assertStringContainsString('autocomplete="current-password"', $loginHtml);
        $this->assertStringNotContainsString('—', $loginHtml);

        $dashboardHtml = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();
        $this->assertIsString($dashboardHtml);
        $this->assertStringContainsString('<html lang="en" data-theme="sakuhr">', $dashboardHtml);
        $this->assertStringContainsString('<main id="main-content"', $dashboardHtml);
        $this->assertStringContainsString('aria-label="Primary navigation"', $dashboardHtml);
        $this->assertStringContainsString('href="#main-content"', $dashboardHtml);
        $this->assertStringContainsString('Powered by', $dashboardHtml);
        $this->assertStringContainsString('Softmedia Labs', $dashboardHtml);
        $this->assertStringContainsString('SakuHR', $dashboardHtml);
        $this->assertStringContainsString('<h1', $dashboardHtml);
        $this->assertMatchesRegularExpression(
            '/Active employees\s*<\/p>\s*<p[^>]*>\s*3\s*<\/p>/s',
            $dashboardHtml
        );
        $this->assertStringNotContainsString('—', $dashboardHtml);

        // Verify sidebar navigation contains zero dead links.
        preg_match('/<nav[^>]*aria-label="Primary navigation"[^>]*>(.*?)<\/nav>/s', $dashboardHtml, $navMatch);
        $this->assertNotEmpty($navMatch[1] ?? '');
        preg_match_all('/href="([^"]+)"/', $navMatch[1], $links);
        $this->assertNotEmpty($links[1]);

        foreach ($links[1] as $href) {
            $path = parse_url($href, PHP_URL_PATH) ?: '/';
            $this->actingAs($admin)->get($path)->assertOk();
        }

        config(['sakuhr.hide_enterprise_hints' => false]);
        $aboutWithHints = $this->actingAs($admin)->get('/about')->assertOk()->getContent();
        $this->assertIsString($aboutWithHints);
        $this->assertStringContainsString('Enterprise edition', $aboutWithHints);
        $this->assertStringContainsString('Powered by', $aboutWithHints);
        $this->assertStringContainsString('Softmedia Labs', $aboutWithHints);
        $this->assertStringNotContainsString('—', $aboutWithHints);

        config(['sakuhr.hide_enterprise_hints' => true]);
        $aboutWithoutHints = $this->actingAs($admin)->get('/about')->assertOk()->getContent();
        $this->assertIsString($aboutWithoutHints);
        $this->assertStringNotContainsString('Enterprise edition', $aboutWithoutHints);
    }
}
