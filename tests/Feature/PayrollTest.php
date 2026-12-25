<?php

namespace Tests\Feature;

use App\Events\PayrollDrafted;
use App\Events\PayrollFinalized;
use App\Jobs\GeneratePayslipPdfJob;
use App\Livewire\Employees\EmployeeDetail;
use App\Livewire\Payroll\MyPayslips;
use App\Livewire\Payroll\PayrollPeriodManager;
use App\Livewire\Payroll\PayslipDetail;
use App\Livewire\Payroll\SalaryComponentManager;
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeSalaryComponent;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use App\Models\SalaryComponent;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\PayrollService;
use App\Support\Extensions\Defaults\FlatPayrollCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        CompanySetting::query()->create([
            'name' => 'SakuHR Demo Corp',
            'address' => 'Jl. Jenderal Sudirman No. 1, Jakarta',
            'timezone' => 'Asia/Jakarta',
        ]);
    }

    public function test_flat_payroll_calculator_computes_exact_minor_unit_math_and_informational_attendance(): void
    {
        $employee = Employee::factory()->create([
            'basic_salary' => '1000.00',
            'employment_status' => 'active',
            'join_date' => '2025-01-01',
        ]);

        $period = PayrollPeriod::factory()->create([
            'year' => 2026,
            'month' => 11,
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'status' => 'draft',
        ]);

        $earningOne = SalaryComponent::factory()->create([
            'name' => 'Allowance A',
            'code' => 'ALL_A',
            'type' => 'earning',
            'default_amount' => '0.10',
            'is_active' => true,
        ]);

        $earningTwo = SalaryComponent::factory()->create([
            'name' => 'Allowance B',
            'code' => 'ALL_B',
            'type' => 'earning',
            'default_amount' => '0.20',
            'is_active' => true,
        ]);

        $inactiveComponent = SalaryComponent::factory()->create([
            'name' => 'Inactive Bonus',
            'code' => 'OLD_BONUS',
            'type' => 'earning',
            'default_amount' => '500.00',
            'is_active' => false,
        ]);

        $deduction = SalaryComponent::factory()->create([
            'name' => 'Health Contribution',
            'code' => 'HEALTH',
            'type' => 'deduction',
            'default_amount' => '0.15',
            'is_active' => true,
        ]);

        EmployeeSalaryComponent::query()->create([
            'employee_id' => $employee->id,
            'salary_component_id' => $earningOne->id,
            'amount' => '0.10',
        ]);

        EmployeeSalaryComponent::query()->create([
            'employee_id' => $employee->id,
            'salary_component_id' => $earningTwo->id,
            'amount' => '0.20',
        ]);

        EmployeeSalaryComponent::query()->create([
            'employee_id' => $employee->id,
            'salary_component_id' => $inactiveComponent->id,
            'amount' => '500.00',
        ]);

        EmployeeSalaryComponent::query()->create([
            'employee_id' => $employee->id,
            'salary_component_id' => $deduction->id,
            'amount' => '0.15',
        ]);

        Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => '2026-11-02',
            'status' => 'present',
        ]);
        Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => '2026-11-03',
            'status' => 'late',
        ]);
        Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => '2026-11-04',
            'status' => 'absent',
        ]);
        Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => '2026-11-05',
            'status' => 'leave',
        ]);

        $unpaidType = LeaveType::factory()->create([
            'name' => 'Unpaid Leave',
            'code' => 'UNPAID',
            'is_paid' => false,
        ]);

        $paidType = LeaveType::factory()->create([
            'name' => 'Annual Leave',
            'code' => 'ANNUAL',
            'is_paid' => true,
        ]);

        LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $unpaidType->id,
            'start_date' => '2026-11-05',
            'end_date' => '2026-11-06',
            'total_days' => 2,
            'status' => 'approved',
        ]);

        LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $paidType->id,
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-10',
            'total_days' => 1,
            'status' => 'approved',
        ]);

        $calculator = app(FlatPayrollCalculator::class);
        $result = $calculator->calculate($employee, $period, [
            ['id' => 'manual-1', 'name' => 'Reimbursement', 'type' => 'earning', 'amount' => '100.05'],
        ]);

        $this->assertSame('1000.00', $result['basic_salary']);
        $this->assertSame('100.35', $result['earnings_total']);
        $this->assertSame('0.15', $result['deductions_total']);
        $this->assertSame('1100.20', $result['net_salary']);
        $this->assertCount(4, $result['line_items']);
        $this->assertSame([
            'present' => 1,
            'late' => 1,
            'leave' => 1,
            'absent' => 1,
            'unpaid_leave_days' => 2,
        ], $result['attendance_summary']);
    }

    public function test_generate_draft_filters_eligible_employees_preserves_manual_items_and_dispatches_event(): void
    {
        Event::fake([PayrollDrafted::class]);

        $active = Employee::factory()->create([
            'basic_salary' => '5000000.00',
            'employment_status' => 'active',
            'join_date' => '2026-01-10',
        ]);

        $probation = Employee::factory()->create([
            'basic_salary' => '4000000.00',
            'employment_status' => 'probation',
            'join_date' => '2026-12-31',
        ]);

        $resigned = Employee::factory()->create([
            'basic_salary' => '3000000.00',
            'employment_status' => 'resigned',
            'join_date' => '2025-01-01',
            'resigned_at' => '2026-11-30',
        ]);

        $future = Employee::factory()->create([
            'basic_salary' => '4500000.00',
            'employment_status' => 'active',
            'join_date' => '2027-01-01',
        ]);

        $service = app(PayrollService::class);
        $period = $service->generateDraft(2026, 12);

        $this->assertSame('draft', $period->status);
        $this->assertDatabaseHas('payslips', ['payroll_period_id' => $period->id, 'employee_id' => $active->id]);
        $this->assertDatabaseHas('payslips', ['payroll_period_id' => $period->id, 'employee_id' => $probation->id]);
        $this->assertDatabaseMissing('payslips', ['payroll_period_id' => $period->id, 'employee_id' => $resigned->id]);
        $this->assertDatabaseMissing('payslips', ['payroll_period_id' => $period->id, 'employee_id' => $future->id]);

        $activePayslip = Payslip::query()
            ->where('payroll_period_id', $period->id)
            ->where('employee_id', $active->id)
            ->firstOrFail();

        $service->addManualAdjustment($activePayslip, [
            'name' => 'Year-end bonus',
            'type' => 'earning',
            'amount' => '250000.50',
        ]);

        $probation->update(['employment_status' => 'resigned', 'resigned_at' => '2026-12-20']);

        $regenerated = $service->generateDraft(2026, 12);

        $this->assertSame($period->id, $regenerated->id);
        $this->assertDatabaseMissing('payslips', ['payroll_period_id' => $period->id, 'employee_id' => $probation->id]);

        $activePayslip->refresh();
        $this->assertSame('250000.50', (string) $activePayslip->earnings_total);
        $this->assertSame('5250000.50', (string) $activePayslip->net_salary);

        Event::assertDispatchedTimes(PayrollDrafted::class, 2);
    }

    public function test_manual_adjustments_add_and_remove_recalculate_accurately(): void
    {
        $employee = Employee::factory()->create([
            'basic_salary' => '1000.00',
            'employment_status' => 'active',
            'join_date' => '2026-01-01',
        ]);

        $service = app(PayrollService::class);
        $period = $service->generateDraft(2026, 10);
        $payslip = Payslip::query()->where('payroll_period_id', $period->id)->where('employee_id', $employee->id)->firstOrFail();

        $payslip = $service->addManualAdjustment($payslip, [
            'name' => 'Spot bonus',
            'type' => 'earning',
            'amount' => '0.10',
        ]);
        $payslip = $service->addManualAdjustment($payslip, [
            'name' => 'Meal voucher',
            'type' => 'earning',
            'amount' => '0.20',
        ]);
        $payslip = $service->addManualAdjustment($payslip, [
            'name' => 'Parking fee',
            'type' => 'deduction',
            'amount' => '0.05',
        ]);

        $this->assertSame('0.30', (string) $payslip->earnings_total);
        $this->assertSame('0.05', (string) $payslip->deductions_total);
        $this->assertSame('1000.25', (string) $payslip->net_salary);

        $firstManualId = (string) collect($payslip->line_items)->firstWhere('name', 'Spot bonus')['id'];
        $payslip = $service->removeManualAdjustment($payslip, $firstManualId);

        $this->assertSame('0.20', (string) $payslip->earnings_total);
        $this->assertSame('0.05', (string) $payslip->deductions_total);
        $this->assertSame('1000.15', (string) $payslip->net_salary);
    }

    public function test_finalize_sets_finalized_dispatches_event_and_queues_pdf_jobs(): void
    {
        Event::fake([PayrollFinalized::class]);
        Queue::fake();

        $first = Employee::factory()->create(['employment_status' => 'active', 'join_date' => '2026-01-01']);
        $second = Employee::factory()->create(['employment_status' => 'active', 'join_date' => '2026-01-01']);

        $service = app(PayrollService::class);
        $period = $service->generateDraft(2026, 9);
        $finalized = $service->finalize($period);

        $this->assertSame('finalized', $finalized->status);
        $this->assertDatabaseHas('payroll_periods', ['id' => $period->id, 'status' => 'finalized']);

        Event::assertDispatched(PayrollFinalized::class, fn (PayrollFinalized $event): bool => (int) $event->payrollPeriod->getKey() === $period->id);

        $payslipIds = Payslip::query()->where('payroll_period_id', $period->id)->pluck('id')->all();
        $this->assertCount(2, $payslipIds);

        foreach ($payslipIds as $payslipId) {
            Queue::assertPushed(GeneratePayslipPdfJob::class, fn (GeneratePayslipPdfJob $job): bool => $job->payslipId === $payslipId);
        }

        $this->assertContains($first->id, Payslip::query()->where('payroll_period_id', $period->id)->pluck('employee_id')->all());
        $this->assertContains($second->id, Payslip::query()->where('payroll_period_id', $period->id)->pluck('employee_id')->all());
    }

    public function test_finalize_rejects_empty_period(): void
    {
        $period = PayrollPeriod::factory()->create([
            'year' => 2026,
            'month' => 8,
            'status' => 'draft',
        ]);

        $this->expectException(ValidationException::class);

        app(PayrollService::class)->finalize($period);
    }

    public function test_finalized_period_is_strictly_immutable(): void
    {
        Queue::fake();

        $employee = Employee::factory()->create(['employment_status' => 'active', 'join_date' => '2026-01-01']);
        $service = app(PayrollService::class);
        $period = $service->generateDraft(2026, 7);
        $payslip = Payslip::query()->where('payroll_period_id', $period->id)->where('employee_id', $employee->id)->firstOrFail();

        $payslip = $service->addManualAdjustment($payslip, [
            'name' => 'Bonus',
            'type' => 'earning',
            'amount' => '100.00',
        ]);
        $manualId = (string) collect($payslip->line_items)->firstWhere('source', 'manual')['id'];

        $period = $service->finalize($period);

        foreach ([
            fn () => $service->generateDraft(2026, 7),
            fn () => $service->addManualAdjustment($payslip, ['name' => 'Late adj', 'type' => 'earning', 'amount' => '10.00']),
            fn () => $service->removeManualAdjustment($payslip, $manualId),
            fn () => $service->finalize($period),
        ] as $operation) {
            try {
                $operation();
                $this->fail('Expected DomainException for finalized payroll period.');
            } catch (\DomainException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_generate_payslip_pdf_job_uses_immutable_snapshot_and_is_idempotent(): void
    {
        Storage::fake('local');
        Queue::fake();

        $component = SalaryComponent::factory()->create([
            'name' => 'Original Allowance',
            'code' => 'ORIG_ALL',
            'type' => 'earning',
            'default_amount' => '500000.00',
            'is_active' => true,
        ]);

        $employee = Employee::factory()->create([
            'basic_salary' => '6000000.00',
            'employment_status' => 'active',
            'join_date' => '2026-01-01',
        ]);

        EmployeeSalaryComponent::query()->create([
            'employee_id' => $employee->id,
            'salary_component_id' => $component->id,
            'amount' => '500000.00',
        ]);

        $service = app(PayrollService::class);
        $period = $service->generateDraft(2026, 6);
        $service->finalize($period);

        $payslip = Payslip::query()
            ->where('payroll_period_id', $period->id)
            ->where('employee_id', $employee->id)
            ->firstOrFail();

        $originalLineItems = $payslip->line_items;
        $originalNet = (string) $payslip->net_salary;

        $employee->update(['basic_salary' => '99999999.00']);
        $component->update(['name' => 'Renamed Component']);

        $job = new GeneratePayslipPdfJob($payslip->id);
        $job->handle();

        $payslip->refresh();
        $firstPdfPath = (string) $payslip->pdf_path;

        $this->assertNotSame('', $firstPdfPath);
        $this->assertStringStartsWith('payslips/2026-06/', $firstPdfPath);
        Storage::disk('local')->assertExists($firstPdfPath);
        $this->assertSame('6000000.00', (string) $payslip->basic_salary);
        $this->assertSame($originalNet, (string) $payslip->net_salary);
        $this->assertSame($originalLineItems, $payslip->line_items);
        $this->assertSame('Original Allowance', $payslip->line_items[0]['name']);

        $job->handle();
        $payslip->refresh();
        $this->assertSame($firstPdfPath, $payslip->pdf_path);
    }

    public function test_authorization_and_draft_isolation_for_admin_manager_and_employee(): void
    {
        Storage::fake('local');
        Queue::fake();

        $department = Department::factory()->create();
        $managerEmployee = Employee::factory()->create(['department_id' => $department->id, 'employment_status' => 'active', 'join_date' => '2026-01-01']);
        $department->update(['manager_id' => $managerEmployee->id]);

        $subordinate = Employee::factory()->create([
            'department_id' => $department->id,
            'manager_id' => $managerEmployee->id,
            'employment_status' => 'active',
            'join_date' => '2026-01-01',
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'manager', 'employee_id' => $managerEmployee->id, 'is_active' => true]);
        $employeeUser = User::factory()->create(['role' => 'employee', 'employee_id' => $subordinate->id, 'is_active' => true]);

        $service = app(PayrollService::class);
        $draftPeriod = $service->generateDraft(2026, 5);
        $draftOwnPayslip = Payslip::query()->where('payroll_period_id', $draftPeriod->id)->where('employee_id', $subordinate->id)->firstOrFail();

        $this->actingAs($employeeUser)
            ->get(route('payroll.payslips.show', $draftOwnPayslip))
            ->assertForbidden();

        $this->actingAs($employeeUser)
            ->get(route('payroll.payslips.pdf', $draftOwnPayslip))
            ->assertForbidden();

        $finalizedPeriod = $service->generateDraft(2026, 4);
        $service->finalize($finalizedPeriod);

        $subordinatePayslip = Payslip::query()->where('payroll_period_id', $finalizedPeriod->id)->where('employee_id', $subordinate->id)->firstOrFail();
        (new GeneratePayslipPdfJob($subordinatePayslip->id))->handle();
        $subordinatePayslip->refresh();

        $this->actingAs($manager)->get(route('payroll.components'))->assertForbidden();
        $this->actingAs($manager)->get(route('payroll.periods'))->assertForbidden();
        $this->actingAs($manager)->get(route('payroll.payslips.show', $subordinatePayslip))->assertForbidden();
        $this->actingAs($manager)->get(route('payroll.payslips.pdf', $subordinatePayslip))->assertForbidden();

        $this->actingAs($employeeUser)->get(route('payroll.my-payslips'))->assertOk();
        $this->actingAs($employeeUser)->get(route('payroll.payslips.show', $subordinatePayslip))->assertOk();

        $pdfResponse = $this->actingAs($employeeUser)->get(route('payroll.payslips.pdf', $subordinatePayslip));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $cacheControl = (string) $pdfResponse->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);

        Livewire::actingAs($employeeUser)
            ->test(MyPayslips::class)
            ->assertSee('April 2026')
            ->assertDontSee('May 2026');

        $this->actingAs($admin)->get(route('payroll.components'))->assertOk();
        $this->actingAs($admin)->get(route('payroll.periods'))->assertOk();
        $this->actingAs($admin)->get(route('payroll.payslips.show', $subordinatePayslip))->assertOk();
        $this->actingAs($admin)->get(route('payroll.payslips.pdf', $subordinatePayslip))->assertOk();
        $this->actingAs($admin)->get(route('payroll.payslips.show', $draftOwnPayslip))->assertOk();
    }

    public function test_salary_component_manager_refuses_deletion_when_assigned(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $employee = Employee::factory()->create();
        $assigned = SalaryComponent::factory()->create(['name' => 'Transport Allowance', 'code' => 'TRANSPORT']);
        $unused = SalaryComponent::factory()->create(['name' => 'Temporary Bonus', 'code' => 'TEMP_BONUS']);

        EmployeeSalaryComponent::query()->create([
            'employee_id' => $employee->id,
            'salary_component_id' => $assigned->id,
            'amount' => '250000.00',
        ]);

        Livewire::actingAs($admin)
            ->test(SalaryComponentManager::class)
            ->call('delete', $assigned->id)
            ->assertSet('errorMessage', 'Cannot delete a salary component that is assigned to an employee.');

        $this->assertDatabaseHas('salary_components', ['id' => $assigned->id]);

        Livewire::actingAs($admin)
            ->test(SalaryComponentManager::class)
            ->call('delete', $unused->id);

        $this->assertDatabaseMissing('salary_components', ['id' => $unused->id]);
    }

    public function test_employee_detail_exposes_salary_component_assignment_only_to_admin(): void
    {
        $department = Department::factory()->create();
        $managerEmployee = Employee::factory()->create(['department_id' => $department->id]);
        $department->update(['manager_id' => $managerEmployee->id]);

        $targetEmployee = Employee::factory()->create([
            'department_id' => $department->id,
            'manager_id' => $managerEmployee->id,
        ]);

        $component = SalaryComponent::factory()->create([
            'name' => 'Meal Allowance',
            'code' => 'MEAL',
            'type' => 'earning',
            'default_amount' => '300000.00',
            'is_active' => true,
        ]);

        EmployeeSalaryComponent::query()->create([
            'employee_id' => $targetEmployee->id,
            'salary_component_id' => $component->id,
            'amount' => '350000.00',
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'manager', 'employee_id' => $managerEmployee->id, 'is_active' => true]);
        $employeeUser = User::factory()->create(['role' => 'employee', 'employee_id' => $targetEmployee->id, 'is_active' => true]);

        Livewire::actingAs($manager)
            ->test(EmployeeDetail::class, ['employee' => $targetEmployee])
            ->assertDontSee('Salary components')
            ->assertDontSee('Meal Allowance');

        Livewire::actingAs($employeeUser)
            ->test(EmployeeDetail::class, ['employee' => $targetEmployee])
            ->assertDontSee('Salary components')
            ->assertDontSee('Meal Allowance');

        Livewire::actingAs($admin)
            ->test(EmployeeDetail::class, ['employee' => $targetEmployee])
            ->assertSee('Salary components')
            ->assertSee('Meal Allowance');

        Livewire::actingAs($employeeUser)
            ->test(EmployeeDetail::class, ['employee' => $targetEmployee])
            ->call('assignSalaryComponent')
            ->assertForbidden();
    }

    public function test_payroll_period_manager_and_payslip_detail_livewire_flows(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $employee = Employee::factory()->create([
            'full_name' => 'Budi Santoso',
            'basic_salary' => '5000000.00',
            'employment_status' => 'active',
            'join_date' => '2026-01-01',
        ]);

        Livewire::actingAs($admin)
            ->test(PayrollPeriodManager::class)
            ->set('year', 2026)
            ->set('month', 12)
            ->call('generateDraft')
            ->assertHasNoErrors()
            ->assertSee('December 2026')
            ->assertSee('Budi Santoso');

        $period = PayrollPeriod::query()->where('year', 2026)->where('month', 12)->firstOrFail();
        $payslip = Payslip::query()->where('payroll_period_id', $period->id)->where('employee_id', $employee->id)->firstOrFail();

        Livewire::actingAs($admin)
            ->test(PayslipDetail::class, ['payslip' => $payslip])
            ->set('adjustmentName', 'Project Bonus')
            ->set('adjustmentType', 'earning')
            ->set('adjustmentAmount', '250000.00')
            ->call('addAdjustment')
            ->assertHasNoErrors()
            ->assertSee('Project Bonus');

        Livewire::actingAs($admin)
            ->test(PayrollPeriodManager::class)
            ->call('finalizePeriod', $period->id)
            ->assertSee('Finalized');

        $this->assertSame('finalized', $period->fresh()?->status);
    }

    public function test_payslip_detail_rejects_sub_cent_adjustment_amount(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $employee = Employee::factory()->create([
            'basic_salary' => '5000000.00',
            'employment_status' => 'active',
            'join_date' => '2026-01-01',
        ]);

        $period = app(PayrollService::class)->generateDraft(2026, 12);
        $payslip = Payslip::query()
            ->where('payroll_period_id', $period->id)
            ->where('employee_id', $employee->id)
            ->firstOrFail();

        Livewire::actingAs($admin)
            ->test(PayslipDetail::class, ['payslip' => $payslip])
            ->set('adjustmentName', 'Tiny Rounding')
            ->set('adjustmentType', 'earning')
            ->set('adjustmentAmount', '0.004')
            ->call('addAdjustment')
            ->assertHasErrors(['adjustmentAmount']);

        $this->assertSame('0.00', (string) $payslip->fresh()?->earnings_total);
    }

    public function test_cross_period_unpaid_leave_counts_working_days_only(): void
    {
        WorkSchedule::factory()->create([
            'work_days' => [1, 2, 3, 4, 5],
            'is_active' => true,
        ]);

        $employee = Employee::factory()->create([
            'basic_salary' => '5000000.00',
            'employment_status' => 'active',
            'join_date' => '2026-01-01',
        ]);

        $october = PayrollPeriod::factory()->create([
            'year' => 2026,
            'month' => 10,
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'status' => 'draft',
        ]);

        $november = PayrollPeriod::factory()->create([
            'year' => 2026,
            'month' => 11,
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'status' => 'draft',
        ]);

        $unpaidType = LeaveType::factory()->create([
            'name' => 'Unpaid Leave',
            'code' => 'UNPAID',
            'is_paid' => false,
        ]);

        // Fri 2026-10-30 through Mon 2026-11-02 spans Sat/Sun; only 1 working day falls in each month.
        LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $unpaidType->id,
            'start_date' => '2026-10-30',
            'end_date' => '2026-11-02',
            'total_days' => 2,
            'status' => 'approved',
        ]);

        $calculator = app(FlatPayrollCalculator::class);
        $octoberResult = $calculator->calculate($employee, $october);
        $novemberResult = $calculator->calculate($employee, $november);

        $this->assertSame(1, $octoberResult['attendance_summary']['unpaid_leave_days']);
        $this->assertSame(1, $novemberResult['attendance_summary']['unpaid_leave_days']);
        $this->assertSame('5000000.00', $octoberResult['net_salary']);
        $this->assertSame('5000000.00', $novemberResult['net_salary']);
    }
}
