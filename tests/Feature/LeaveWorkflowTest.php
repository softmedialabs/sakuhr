<?php

namespace Tests\Feature;

use App\Contracts\ApprovalResolverContract;
use App\Events\LeaveApproved;
use App\Events\LeaveRejected;
use App\Events\LeaveSubmitted;
use App\Livewire\Leave\LeaveApprovalQueue;
use App\Livewire\Leave\LeaveBalanceManager;
use App\Livewire\Leave\LeaveRequestForm;
use App\Livewire\Leave\LeaveRequestIndex;
use App\Livewire\Leave\LeaveTypeManager;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\LeaveService;
use App\Support\LeaveDayCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class LeaveWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private WorkSchedule $schedule;

    private LeaveType $annualLeave;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        CompanySetting::query()->create([
            'name' => 'PT Saku Test',
            'timezone' => 'Asia/Jakarta',
        ]);

        $this->schedule = WorkSchedule::query()->create([
            'name' => 'Standard Office',
            'work_days' => [1, 2, 3, 4, 5],
            'clock_in_time' => '09:00:00',
            'clock_out_time' => '17:00:00',
            'late_tolerance_minutes' => 15,
            'is_active' => true,
        ]);

        $this->annualLeave = LeaveType::factory()->create([
            'name' => 'Annual Leave',
            'code' => 'ANNUAL',
            'annual_quota' => 12,
            'is_paid' => true,
            'requires_attachment' => false,
        ]);
    }

    public function test_calculator_excludes_weekends_holidays_and_splits_cross_year_ranges(): void
    {
        $splitWithZeroYear = LeaveDayCalculator::splitByYear(
            CarbonImmutable::parse('2026-12-30'),
            CarbonImmutable::parse('2027-01-02'),
            $this->schedule,
            ['2027-01-01'],
        );

        $this->assertSame([2026 => 2], $splitWithZeroYear);

        $splitAcrossYears = LeaveDayCalculator::splitByYear(
            CarbonImmutable::parse('2026-12-30'),
            CarbonImmutable::parse('2027-01-04'),
            $this->schedule,
            ['2027-01-01'],
        );

        $this->assertSame([2026 => 2, 2027 => 1], $splitAcrossYears);
    }

    public function test_calculator_throws_for_inverted_date_range(): void
    {
        $this->expectException(InvalidArgumentException::class);

        LeaveDayCalculator::splitByYear(
            CarbonImmutable::parse('2026-12-31'),
            CarbonImmutable::parse('2026-12-30'),
            $this->schedule,
            [],
        );
    }

    public function test_cross_year_submission_fails_atomically_when_either_year_lacks_balance_and_cleans_up_attachment(): void
    {
        Event::fake([LeaveSubmitted::class]);
        Holiday::query()->create(['date' => '2027-01-01', 'name' => 'New Year', 'is_national' => true]);

        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);

        LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2026,
            'quota' => 5,
            'used' => 3,
        ]);

        LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2027,
            'quota' => 1,
            'used' => 1,
        ]);

        $attachment = UploadedFile::fake()->create('note.pdf', 120, 'application/pdf');
        $service = $this->app->make(LeaveService::class);

        try {
            $service->submit($employee, [
                'leave_type_id' => $this->annualLeave->id,
                'start_date' => '2026-12-30',
                'end_date' => '2027-01-04',
                'reason' => 'Year-end family trip',
                'attachment' => $attachment,
            ]);
            $this->fail('Expected ValidationException for insufficient 2027 balance.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('leave_type_id', $exception->errors());
        }

        $this->assertDatabaseCount('leave_requests', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('leave-attachments'));
        Event::assertNotDispatched(LeaveSubmitted::class);
    }

    public function test_zero_working_day_range_is_rejected(): void
    {
        Holiday::query()->create(['date' => '2027-01-01', 'name' => 'New Year', 'is_national' => true]);

        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);
        LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2027,
            'quota' => 12,
            'used' => 0,
        ]);

        $service = $this->app->make(LeaveService::class);

        $this->expectException(ValidationException::class);

        $service->submit($employee, [
            'leave_type_id' => $this->annualLeave->id,
            'start_date' => '2027-01-01',
            'end_date' => '2027-01-03',
            'reason' => 'Weekend and holiday only',
        ]);
    }

    public function test_overlapping_pending_or_approved_request_is_rejected(): void
    {
        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);
        LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2026,
            'quota' => 12,
            'used' => 0,
        ]);

        $service = $this->app->make(LeaveService::class);

        $service->submit($employee, [
            'leave_type_id' => $this->annualLeave->id,
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-12',
            'reason' => 'First request',
        ]);

        $this->expectException(ValidationException::class);

        $service->submit($employee, [
            'leave_type_id' => $this->annualLeave->id,
            'start_date' => '2026-11-12',
            'end_date' => '2026-11-13',
            'reason' => 'Overlapping request',
        ]);
    }

    public function test_second_submission_exceeding_available_after_pending_is_rejected(): void
    {
        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);
        LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2026,
            'quota' => 4,
            'used' => 1,
        ]);

        $service = $this->app->make(LeaveService::class);

        $service->submit($employee, [
            'leave_type_id' => $this->annualLeave->id,
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-03',
            'reason' => 'Two days pending',
        ]);

        $this->expectException(ValidationException::class);

        $service->submit($employee, [
            'leave_type_id' => $this->annualLeave->id,
            'start_date' => '2026-11-09',
            'end_date' => '2026-11-10',
            'reason' => 'Exceeds remaining after pending',
        ]);
    }

    public function test_approval_updates_cross_year_balances_stores_utc_decided_at_and_blocks_double_approval(): void
    {
        Event::fake([LeaveSubmitted::class, LeaveApproved::class]);
        Holiday::query()->create(['date' => '2027-01-01', 'name' => 'New Year', 'is_national' => true]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);

        $balance2026 = LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2026,
            'quota' => 10,
            'used' => 2,
        ]);

        $balance2027 = LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2027,
            'quota' => 12,
            'used' => 0,
        ]);

        $service = $this->app->make(LeaveService::class);

        $request = $service->submit($employee, [
            'leave_type_id' => $this->annualLeave->id,
            'start_date' => '2026-12-30',
            'end_date' => '2027-01-04',
            'reason' => 'Year-end break',
        ]);

        Event::assertDispatched(LeaveSubmitted::class);

        $approved = $service->approve($request, $admin);

        $this->assertSame('approved', $approved->status);
        $this->assertSame($admin->id, $approved->approver_id);
        $this->assertNotNull($approved->decided_at);
        $this->assertSame(config('app.timezone', 'UTC'), $approved->decided_at->getTimezone()->getName());
        $this->assertSame(4, $balance2026->fresh()?->used);
        $this->assertSame(1, $balance2027->fresh()?->used);

        Event::assertDispatched(LeaveApproved::class, function (LeaveApproved $event) use ($approved, $admin): bool {
            return $event->leaveRequest->is($approved) && $event->approver->is($admin);
        });

        try {
            $service->approve($request, $admin);
            $this->fail('Expected ValidationException on second approval.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame(4, $balance2026->fresh()?->used);
        $this->assertSame(1, $balance2027->fresh()?->used);
    }

    public function test_rejection_stores_reason_leaves_balance_untouched_and_dispatches_event(): void
    {
        Event::fake([LeaveRejected::class]);

        $managerEmployee = Employee::factory()->create(['join_date' => '2024-01-01']);
        $manager = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $managerEmployee->id,
        ]);
        $employee = Employee::factory()->create([
            'join_date' => '2025-01-01',
            'manager_id' => $managerEmployee->id,
        ]);

        $balance = LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2026,
            'quota' => 12,
            'used' => 1,
        ]);

        $service = $this->app->make(LeaveService::class);
        $request = $service->submit($employee, [
            'leave_type_id' => $this->annualLeave->id,
            'start_date' => '2026-11-16',
            'end_date' => '2026-11-17',
            'reason' => 'Personal errand',
        ]);

        $rejected = $service->reject($request, $manager, '  Release freeze week  ');

        $this->assertSame('rejected', $rejected->status);
        $this->assertSame('Release freeze week', $rejected->rejection_reason);
        $this->assertSame($manager->id, $rejected->approver_id);
        $this->assertNotNull($rejected->decided_at);
        $this->assertSame(1, $balance->fresh()?->used);

        Event::assertDispatched(LeaveRejected::class, function (LeaveRejected $event) use ($rejected, $manager): bool {
            return $event->leaveRequest->is($rejected)
                && $event->approver->is($manager)
                && $event->reason === 'Release freeze week';
        });
    }

    public function test_approval_resolver_falls_back_to_active_admin_when_manager_missing_or_inactive(): void
    {
        $resolver = $this->app->make(ApprovalResolverContract::class);

        $inactiveAdmin = User::factory()->create(['role' => 'admin', 'is_active' => false]);
        $activeAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $managerEmployee = Employee::factory()->create(['join_date' => '2024-01-01']);
        User::factory()->create([
            'role' => 'manager',
            'is_active' => false,
            'employee_id' => $managerEmployee->id,
        ]);

        $noManagerEmployee = Employee::factory()->create(['manager_id' => null]);
        $inactiveManagerEmployee = Employee::factory()->create(['manager_id' => $managerEmployee->id]);

        $activeManagerEmployee = Employee::factory()->create(['join_date' => '2024-01-01']);
        $activeManager = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $activeManagerEmployee->id,
        ]);
        $managedEmployee = Employee::factory()->create(['manager_id' => $activeManagerEmployee->id]);

        $this->assertNotSame($inactiveAdmin->id, $resolver->resolveApprover($noManagerEmployee)?->id);
        $this->assertSame($activeAdmin->id, $resolver->resolveApprover($noManagerEmployee)?->id);
        $this->assertSame($activeAdmin->id, $resolver->resolveApprover($inactiveManagerEmployee)?->id);
        $this->assertSame($activeManager->id, $resolver->resolveApprover($managedEmployee)?->id);
    }

    public function test_cancellation_permissions_and_cross_year_balance_refund(): void
    {
        Holiday::query()->create(['date' => '2027-01-01', 'name' => 'New Year', 'is_national' => true]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);
        $user = User::factory()->create([
            'role' => 'employee',
            'is_active' => true,
            'employee_id' => $employee->id,
        ]);

        $balance2026 = LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2026,
            'quota' => 10,
            'used' => 0,
        ]);

        $balance2027 = LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2027,
            'quota' => 10,
            'used' => 0,
        ]);

        $service = $this->app->make(LeaveService::class);

        $pendingRequest = $service->submit($employee, [
            'leave_type_id' => $this->annualLeave->id,
            'start_date' => '2026-10-05',
            'end_date' => '2026-10-06',
            'reason' => 'Short leave',
        ]);

        $cancelledPending = $service->cancel($pendingRequest, $user);
        $this->assertSame('cancelled', $cancelledPending->status);

        $crossYear = $service->submit($employee, [
            'leave_type_id' => $this->annualLeave->id,
            'start_date' => '2026-12-30',
            'end_date' => '2027-01-04',
            'reason' => 'Year-end leave',
        ]);
        $service->approve($crossYear, $admin);

        $this->assertSame(2, $balance2026->fresh()?->used);
        $this->assertSame(1, $balance2027->fresh()?->used);

        try {
            $service->cancel($crossYear, $user);
            $this->fail('Expected AuthorizationException when employee cancels approved leave.');
        } catch (AuthorizationException) {
            $this->assertSame('approved', $crossYear->fresh()?->status);
        }

        $cancelledApproved = $service->cancel($crossYear, $admin);

        $this->assertSame('cancelled', $cancelledApproved->status);
        $this->assertSame(0, $balance2026->fresh()?->used);
        $this->assertSame(0, $balance2027->fresh()?->used);
    }

    public function test_required_attachment_validation_and_private_download_authorization(): void
    {
        $sickLeave = LeaveType::factory()->create([
            'name' => 'Sick Leave',
            'code' => 'SICK',
            'annual_quota' => 14,
            'is_paid' => true,
            'requires_attachment' => true,
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $managerEmployee = Employee::factory()->create(['join_date' => '2024-01-01']);
        $manager = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $managerEmployee->id,
        ]);
        $employee = Employee::factory()->create([
            'join_date' => '2025-01-01',
            'manager_id' => $managerEmployee->id,
        ]);
        $employeeUser = User::factory()->create([
            'role' => 'employee',
            'is_active' => true,
            'employee_id' => $employee->id,
        ]);
        $otherUser = User::factory()->create([
            'role' => 'employee',
            'is_active' => true,
            'employee_id' => Employee::factory()->create()->id,
        ]);

        LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $sickLeave->id,
            'year' => 2026,
            'quota' => 14,
            'used' => 0,
        ]);

        $service = $this->app->make(LeaveService::class);

        try {
            $service->submit($employee, [
                'leave_type_id' => $sickLeave->id,
                'start_date' => '2026-10-12',
                'end_date' => '2026-10-12',
                'reason' => 'Flu',
            ]);
            $this->fail('Expected ValidationException when required attachment is missing.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('attachment', $exception->errors());
        }

        try {
            $disguised = UploadedFile::fake()->create('note.php', 20, 'application/pdf');
            $service->submit($employee, [
                'leave_type_id' => $sickLeave->id,
                'start_date' => '2026-10-12',
                'end_date' => '2026-10-12',
                'reason' => 'Flu',
                'attachment' => $disguised,
            ]);
            $this->fail('Expected ValidationException for .php-named attachment.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('attachment', $exception->errors());
        }

        $validPdf = UploadedFile::fake()->create('doctor-note.pdf', 80, 'application/pdf');
        $request = $service->submit($employee, [
            'leave_type_id' => $sickLeave->id,
            'start_date' => '2026-10-12',
            'end_date' => '2026-10-12',
            'reason' => 'Doctor prescribed rest',
            'attachment' => $validPdf,
        ]);

        $this->assertNotNull($request->attachment_path);
        $this->assertStringEndsWith('.pdf', (string) $request->attachment_path);

        foreach ([$employeeUser, $manager, $admin] as $authorizedUser) {
            $response = $this->actingAs($authorizedUser)->get(route('leave.attachment', $request));
            $response->assertOk();
            $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
            $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        }

        $this->actingAs($otherUser)
            ->get(route('leave.attachment', $request))
            ->assertForbidden();
    }

    public function test_leave_approval_queue_and_livewire_screens_enforce_authorization_and_actions(): void
    {
        $department = Department::factory()->create(['name' => 'Engineering']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $managerEmployee = Employee::factory()->create([
            'department_id' => $department->id,
            'join_date' => '2024-01-01',
        ]);
        $department->update(['manager_id' => $managerEmployee->id]);
        $manager = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $managerEmployee->id,
        ]);

        $teamEmployee = Employee::factory()->create([
            'full_name' => 'Team Member One',
            'department_id' => $department->id,
            'manager_id' => $managerEmployee->id,
            'join_date' => '2025-01-01',
        ]);
        $teamUser = User::factory()->create([
            'role' => 'employee',
            'is_active' => true,
            'employee_id' => $teamEmployee->id,
        ]);

        $otherEmployee = Employee::factory()->create([
            'full_name' => 'Outside Member Two',
            'manager_id' => null,
            'join_date' => '2025-01-01',
        ]);

        foreach ([$teamEmployee, $otherEmployee] as $emp) {
            LeaveBalance::factory()->create([
                'employee_id' => $emp->id,
                'leave_type_id' => $this->annualLeave->id,
                'year' => 2026,
                'quota' => 12,
                'used' => 0,
            ]);
        }

        $service = $this->app->make(LeaveService::class);
        $teamRequest = $service->submit($teamEmployee, [
            'leave_type_id' => $this->annualLeave->id,
            'start_date' => '2026-10-19',
            'end_date' => '2026-10-20',
            'reason' => 'Family event',
        ]);
        $fallbackRequest = $service->submit($otherEmployee, [
            'leave_type_id' => $this->annualLeave->id,
            'start_date' => '2026-10-21',
            'end_date' => '2026-10-21',
            'reason' => 'Errand',
        ]);

        $this->actingAs($teamUser)->get(route('leave.approvals'))->assertForbidden();
        $this->actingAs($teamUser)->get(route('leave.types'))->assertForbidden();
        $this->actingAs($teamUser)->get(route('leave.balances'))->assertForbidden();

        Livewire::actingAs($manager)
            ->test(LeaveApprovalQueue::class)
            ->assertSee('Team Member One')
            ->assertDontSee('Outside Member Two')
            ->set('rejectReasons.'.$teamRequest->id, 'Sprint deadline')
            ->call('reject', $teamRequest->id)
            ->assertHasNoErrors();

        $this->assertSame('rejected', $teamRequest->fresh()?->status);
        $this->assertSame('Sprint deadline', $teamRequest->fresh()?->rejection_reason);

        Livewire::actingAs($admin)
            ->test(LeaveApprovalQueue::class)
            ->assertSee('Outside Member Two')
            ->call('approve', $fallbackRequest->id)
            ->assertHasNoErrors();

        $this->assertSame('approved', $fallbackRequest->fresh()?->status);

        Livewire::actingAs($teamUser)
            ->test(LeaveRequestIndex::class)
            ->assertSee('Annual Leave')
            ->assertDontSee('Outside Member Two');

        Livewire::actingAs($teamUser)
            ->test(LeaveRequestForm::class)
            ->set('leave_type_id', (string) $this->annualLeave->id)
            ->set('start_date', '2026-11-02')
            ->set('end_date', '2026-11-03')
            ->set('reason', 'Short trip')
            ->assertSee('2 working day')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(2, LeaveRequest::query()->where('employee_id', $teamEmployee->id)->count());

        Livewire::actingAs($admin)
            ->test(LeaveTypeManager::class)
            ->set('name', 'Maternity Leave')
            ->set('code', 'mat')
            ->set('annual_quota', '90')
            ->set('is_paid', true)
            ->set('requires_attachment', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('leave_types', ['code' => 'MAT', 'annual_quota' => 90]);

        Livewire::actingAs($admin)
            ->test(LeaveBalanceManager::class)
            ->set('employee_id', (string) $teamEmployee->id)
            ->set('leave_type_id', (string) $this->annualLeave->id)
            ->set('year', '2027')
            ->set('quota', '15')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('leave_balances', [
            'employee_id' => $teamEmployee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2027,
            'quota' => 15,
        ]);
    }

    public function test_balance_manager_rejects_duplicate_and_quota_below_used(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);

        $existing = LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2026,
            'quota' => 12,
            'used' => 5,
        ]);

        Livewire::actingAs($admin)
            ->test(LeaveBalanceManager::class)
            ->set('employee_id', (string) $employee->id)
            ->set('leave_type_id', (string) $this->annualLeave->id)
            ->set('year', '2026')
            ->set('quota', '20')
            ->call('save')
            ->assertHasErrors(['year']);

        $this->assertSame(12, $existing->fresh()?->quota);

        Livewire::actingAs($admin)
            ->test(LeaveBalanceManager::class)
            ->call('edit', $existing->id)
            ->set('quota', '4')
            ->call('save')
            ->assertHasErrors(['quota']);

        $this->assertSame(12, $existing->fresh()?->quota);
    }

    public function test_leave_type_manager_blocks_deletion_when_balances_exist(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);

        LeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2026,
            'quota' => 12,
            'used' => 0,
        ]);

        $this->assertDatabaseCount('leave_requests', 0);

        Livewire::actingAs($admin)
            ->test(LeaveTypeManager::class)
            ->call('delete', $this->annualLeave->id)
            ->assertSee('Cannot delete a leave type that has existing leave requests or balances.');

        $this->assertDatabaseHas('leave_types', ['id' => $this->annualLeave->id]);
        $this->assertDatabaseCount('leave_balances', 1);
    }

    public function test_manager_cannot_approve_own_leave_request_in_queue(): void
    {
        $managerEmployee = Employee::factory()->create([
            'full_name' => 'Self Manager',
            'join_date' => '2024-01-01',
        ]);
        $manager = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $managerEmployee->id,
        ]);

        LeaveBalance::factory()->create([
            'employee_id' => $managerEmployee->id,
            'leave_type_id' => $this->annualLeave->id,
            'year' => 2026,
            'quota' => 12,
            'used' => 0,
        ]);

        $service = $this->app->make(LeaveService::class);
        $selfRequest = $service->submit($managerEmployee, [
            'leave_type_id' => $this->annualLeave->id,
            'start_date' => '2026-11-23',
            'end_date' => '2026-11-24',
            'reason' => 'Personal break',
        ]);

        Livewire::actingAs($manager)
            ->test(LeaveApprovalQueue::class)
            ->assertDontSee('Self Manager')
            ->call('approve', $selfRequest->id)
            ->assertForbidden();

        $this->assertSame('pending', $selfRequest->fresh()?->status);
    }
}
