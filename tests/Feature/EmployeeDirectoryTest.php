<?php

namespace Tests\Feature;

use App\Events\EmployeeCreated;
use App\Livewire\Employees\EmployeeDetail;
use App\Livewire\Employees\EmployeeForm;
use App\Livewire\Employees\EmployeeIndex;
use App\Livewire\Organization\DepartmentManager;
use App\Livewire\Organization\JobPositionManager;
use App\Livewire\Settings\CompanySettingsForm;
use App\Livewire\Settings\HolidayManager;
use App\Livewire\Settings\WorkScheduleManager;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\Holiday;
use App\Models\JobPosition;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Support\Extensions\ExtensionSlots;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_company_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->get(route('settings.company'))->assertOk();

        Livewire::actingAs($admin)
            ->test(CompanySettingsForm::class)
            ->set('name', 'SakuHR Nusantara')
            ->set('address', 'Jl. Sudirman No. 1, Jakarta')
            ->set('timezone', 'Asia/Jakarta')
            ->set('office_lat', '-6.2087634')
            ->set('office_lng', '106.8455990')
            ->set('office_radius_meters', '150')
            ->set('attendance_location_policy', 'strict')
            ->call('save')
            ->assertHasNoErrors();

        $settings = CompanySetting::query()->first();

        $this->assertNotNull($settings);
        $this->assertSame('SakuHR Nusantara', $settings->name);
        $this->assertSame('Asia/Jakarta', $settings->timezone);
        $this->assertSame(150, $settings->office_radius_meters);
        $this->assertSame('strict', $settings->attendance_location_policy);
    }

    public function test_admin_can_manage_departments_with_cycle_guard(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $lead = Employee::factory()->create(['department_id' => null, 'job_position_id' => null]);

        $this->actingAs($admin)->get(route('organization.departments'))->assertOk();

        Livewire::actingAs($admin)
            ->test(DepartmentManager::class)
            ->set('name', 'Engineering')
            ->set('code', 'ENG')
            ->set('manager_id', (string) $lead->id)
            ->call('save')
            ->assertHasNoErrors();

        $parent = Department::query()->where('code', 'ENG')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(DepartmentManager::class)
            ->set('name', 'Platform')
            ->set('code', 'PLAT')
            ->set('parent_id', (string) $parent->id)
            ->call('save')
            ->assertHasNoErrors();

        $child = Department::query()->where('code', 'PLAT')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(DepartmentManager::class)
            ->call('edit', $parent->id)
            ->set('parent_id', (string) $parent->id)
            ->call('save')
            ->assertHasErrors(['parent_id']);

        Livewire::actingAs($admin)
            ->test(DepartmentManager::class)
            ->call('edit', $parent->id)
            ->set('parent_id', (string) $child->id)
            ->call('save')
            ->assertHasErrors(['parent_id']);
    }

    public function test_admin_can_manage_job_positions(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->get(route('organization.positions'))->assertOk();

        Livewire::actingAs($admin)
            ->test(JobPositionManager::class)
            ->set('name', 'Backend Engineer')
            ->set('code', 'BE-01')
            ->set('level', 'Senior')
            ->call('save')
            ->assertHasNoErrors();

        $position = JobPosition::query()->where('code', 'BE-01')->firstOrFail();
        $this->assertSame('Backend Engineer', $position->name);

        Livewire::actingAs($admin)
            ->test(JobPositionManager::class)
            ->set('name', 'Duplicate Position')
            ->set('code', 'BE-01')
            ->call('save')
            ->assertHasErrors(['code']);
    }

    public function test_admin_activating_work_schedule_deactivates_previous_active_schedule(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $existing = WorkSchedule::factory()->create([
            'name' => 'Old Shift',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('settings.schedules'))->assertOk();

        Livewire::actingAs($admin)
            ->test(WorkScheduleManager::class)
            ->set('name', 'Regular Office')
            ->set('work_days', [1, 2, 3, 4, 5])
            ->set('clock_in_time', '08:30')
            ->set('clock_out_time', '17:30')
            ->set('late_tolerance_minutes', '15')
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse($existing->fresh()?->is_active);
        $this->assertSame(1, WorkSchedule::query()->where('is_active', true)->count());
        $this->assertSame('Regular Office', WorkSchedule::query()->where('is_active', true)->value('name'));
    }

    public function test_admin_can_manage_holidays_with_unique_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->get(route('settings.holidays'))->assertOk();

        Livewire::actingAs($admin)
            ->test(HolidayManager::class)
            ->set('date', '2026-08-17')
            ->set('name', 'Independence Day')
            ->set('is_national', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas(Holiday::class, [
            'name' => 'Independence Day',
            'is_national' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(HolidayManager::class)
            ->set('date', '2026-08-17')
            ->set('name', 'Duplicate Holiday')
            ->set('is_national', false)
            ->call('save')
            ->assertHasErrors(['date']);
    }

    public function test_non_admin_users_receive_forbidden_on_admin_routes_and_do_not_see_admin_nav_links(): void
    {
        $employeeRecord = Employee::factory()->create();
        $manager = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $employeeRecord->id,
        ]);
        $employeeUser = User::factory()->create([
            'role' => 'employee',
            'is_active' => true,
            'employee_id' => $employeeRecord->id,
        ]);

        $adminRoutes = [
            route('settings.company'),
            route('settings.schedules'),
            route('settings.holidays'),
            route('organization.departments'),
            route('organization.positions'),
            route('employees.create'),
            route('employees.edit', $employeeRecord),
        ];

        foreach ([$manager, $employeeUser] as $user) {
            foreach ($adminRoutes as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }

        $managerDashboard = $this->actingAs($manager)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertIsString($managerDashboard);
        $this->assertStringContainsString(route('employees.index'), $managerDashboard);
        $this->assertStringNotContainsString(route('settings.company'), $managerDashboard);
        $this->assertStringNotContainsString(route('organization.departments'), $managerDashboard);

        $employeeDashboard = $this->actingAs($employeeUser)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertIsString($employeeDashboard);
        $this->assertStringNotContainsString(route('employees.index'), $employeeDashboard);
        $this->assertStringNotContainsString(route('settings.company'), $employeeDashboard);
    }

    public function test_admin_can_create_multiple_employees_without_email_and_dispatches_event(): void
    {
        Event::fake([EmployeeCreated::class]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $department = Department::factory()->create();
        $position = JobPosition::factory()->create();

        Livewire::actingAs($admin)
            ->test(EmployeeForm::class)
            ->set('employee_code', 'FW-001')
            ->set('full_name', 'Worker One')
            ->set('email', '')
            ->set('department_id', (string) $department->id)
            ->set('job_position_id', (string) $position->id)
            ->set('join_date', '2026-01-10')
            ->set('employment_status', 'active')
            ->set('basic_salary', '4500000')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('employees.index'));

        Livewire::actingAs($admin)
            ->test(EmployeeForm::class)
            ->set('employee_code', 'FW-002')
            ->set('full_name', 'Worker Two')
            ->set('email', '')
            ->set('department_id', (string) $department->id)
            ->set('job_position_id', (string) $position->id)
            ->set('join_date', '2026-01-12')
            ->set('employment_status', 'probation')
            ->set('basic_salary', '4200000')
            ->call('save')
            ->assertHasNoErrors();

        $first = Employee::query()->where('employee_code', 'FW-001')->firstOrFail();
        $second = Employee::query()->where('employee_code', 'FW-002')->firstOrFail();

        $this->assertNull($first->email);
        $this->assertNull($second->email);

        Event::assertDispatched(EmployeeCreated::class, 2);
    }

    public function test_duplicate_nik_fails_validation_via_blind_index_even_with_different_spacing(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $existing = Employee::factory()->create([
            'nik' => '3174010101900001',
        ]);

        Livewire::actingAs($admin)
            ->test(EmployeeForm::class)
            ->set('employee_code', 'EMP-900')
            ->set('full_name', 'Duplicate Nik Person')
            ->set('email', 'dupnik@example.test')
            ->set('nik', '3174 0101 0190 0001')
            ->set('join_date', '2026-02-01')
            ->set('employment_status', 'active')
            ->set('basic_salary', '6000000')
            ->call('save')
            ->assertHasErrors(['nik']);

        // Updating the same employee with reformatted own NIK should succeed.
        Livewire::actingAs($admin)
            ->test(EmployeeForm::class, ['employee' => $existing])
            ->set('nik', '3174 0101 0190 0001')
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_manager_employee_index_scopes_rows_filters_and_hides_sensitive_pii(): void
    {
        $managedDept = Department::factory()->create();
        $otherDept = Department::factory()->create();

        $managerEmployee = Employee::factory()->create([
            'department_id' => $managedDept->id,
            'full_name' => 'Manager Lead',
        ]);
        $managedDept->update(['manager_id' => $managerEmployee->id]);

        $directReport = Employee::factory()->create([
            'department_id' => $otherDept->id,
            'manager_id' => $managerEmployee->id,
            'full_name' => 'Direct Report Alpha',
            'nik' => '3201019999000001',
            'basic_salary' => '19876543.00',
            'bank_account_number' => '8877665544',
        ]);
        $deptMember = Employee::factory()->create([
            'department_id' => $managedDept->id,
            'manager_id' => null,
            'full_name' => 'Dept Member Beta',
            'nik' => '3201019999000002',
            'basic_salary' => '17654321.00',
            'bank_account_number' => '9988776655',
        ]);
        Employee::factory()->create([
            'department_id' => $otherDept->id,
            'manager_id' => null,
            'full_name' => 'Unrelated Gamma',
        ]);

        $manager = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $managerEmployee->id,
        ]);

        $html = $this->actingAs($manager)
            ->get(route('employees.index'))
            ->assertOk()
            ->getContent();

        $this->assertIsString($html);
        $this->assertStringContainsString('Direct Report Alpha', $html);
        $this->assertStringContainsString('Dept Member Beta', $html);
        $this->assertStringNotContainsString('Unrelated Gamma', $html);

        $this->assertStringNotContainsString($directReport->nik, $html);
        $this->assertStringNotContainsString('19876543', $html);
        $this->assertStringNotContainsString('19,876,543', $html);
        $this->assertStringNotContainsString('8877665544', $html);
        $this->assertStringNotContainsString($deptMember->nik, $html);
        $this->assertStringNotContainsString('17654321', $html);
        $this->assertStringNotContainsString('9988776655', $html);

        Livewire::actingAs($manager)
            ->test(EmployeeIndex::class)
            ->set('search', 'Alpha')
            ->assertSee('Direct Report Alpha')
            ->assertDontSee('Dept Member Beta');
    }

    public function test_manager_employee_detail_hides_subordinate_pii_and_documents_in_html_and_snapshot(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $dept = Department::factory()->create();
        $managerEmployee = Employee::factory()->create(['department_id' => $dept->id]);
        $dept->update(['manager_id' => $managerEmployee->id]);

        $subordinate = Employee::factory()->create([
            'department_id' => $dept->id,
            'manager_id' => $managerEmployee->id,
            'full_name' => 'Secret Salary Subordinate',
            'nik' => '3175091122334455',
            'basic_salary' => '23456789.00',
            'bank_name' => 'Mandiri',
            'bank_account_number' => '123000999888',
            'bank_account_holder' => 'Subordinate Secret Holder',
        ]);

        EmployeeDocument::query()->create([
            'employee_id' => $subordinate->id,
            'type' => 'contract',
            'file_path' => 'employee-documents/'.$subordinate->id.'/secret-uuid.pdf',
            'original_filename' => 'confidential-contract-2026.pdf',
            'uploaded_by' => $admin->id,
        ]);

        $manager = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $managerEmployee->id,
        ]);

        $response = $this->actingAs($manager)
            ->get(route('employees.show', $subordinate))
            ->assertOk();

        $content = (string) $response->getContent();
        $this->assertStringContainsString('Secret Salary Subordinate', $content);
        $this->assertStringNotContainsString('3175091122334455', $content);
        $this->assertStringNotContainsString('23456789', $content);
        $this->assertStringNotContainsString('23,456,789', $content);
        $this->assertStringNotContainsString('23.456.789', $content);
        $this->assertStringNotContainsString('123000999888', $content);
        $this->assertStringNotContainsString('Subordinate Secret Holder', $content);
        $this->assertStringNotContainsString('confidential-contract-2026.pdf', $content);
        $this->assertStringNotContainsString('secret-uuid.pdf', $content);
    }

    public function test_private_document_upload_download_permissions_and_mime_validation(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $dept = Department::factory()->create();
        $managerEmployee = Employee::factory()->create(['department_id' => $dept->id]);
        $dept->update(['manager_id' => $managerEmployee->id]);

        $employee = Employee::factory()->create([
            'department_id' => $dept->id,
            'manager_id' => $managerEmployee->id,
        ]);
        $otherEmployee = Employee::factory()->create();

        $manager = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $managerEmployee->id,
        ]);
        $selfUser = User::factory()->create([
            'role' => 'employee',
            'is_active' => true,
            'employee_id' => $employee->id,
        ]);
        $otherUser = User::factory()->create([
            'role' => 'employee',
            'is_active' => true,
            'employee_id' => $otherEmployee->id,
        ]);

        Livewire::actingAs($admin)
            ->test(EmployeeDetail::class, ['employee' => $employee])
            ->set('documentType', 'contract')
            ->set('documentFile', UploadedFile::fake()->create('malicious.php', 10, 'application/x-php'))
            ->call('uploadDocument')
            ->assertHasErrors(['documentFile']);

        $validFile = UploadedFile::fake()->create('employment-contract.pdf', 120, 'application/pdf');

        Livewire::actingAs($admin)
            ->test(EmployeeDetail::class, ['employee' => $employee])
            ->set('documentType', 'contract')
            ->set('documentFile', $validFile)
            ->call('uploadDocument')
            ->assertHasNoErrors();

        $document = EmployeeDocument::query()->where('employee_id', $employee->id)->firstOrFail();

        $this->assertStringStartsWith('employee-documents/'.$employee->id.'/', $document->file_path);
        $this->assertStringNotContainsString('employment-contract.pdf', $document->file_path);
        Storage::disk('local')->assertExists($document->file_path);

        $downloadUrl = route('employees.documents.download', [$employee, $document]);

        $this->actingAs($admin)
            ->get($downloadUrl)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($selfUser)
            ->get($downloadUrl)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($manager)->get($downloadUrl)->assertForbidden();
        $this->actingAs($otherUser)->get($downloadUrl)->assertForbidden();

        // Mismatched employee/document ID pair must return 404 even for admin.
        $this->actingAs($admin)
            ->get(route('employees.documents.download', [$otherEmployee, $document]))
            ->assertNotFound();

        Livewire::actingAs($admin)
            ->test(EmployeeDetail::class, ['employee' => $employee])
            ->call('deleteDocument', $document->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing(EmployeeDocument::class, ['id' => $document->id]);
        Storage::disk('local')->assertMissing($document->file_path);
    }

    public function test_document_upload_rejects_pdf_renamed_to_php_and_oversized_files(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $employee = Employee::factory()->create();

        $pdfBytes = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";
        $disguisedPdf = UploadedFile::fake()->createWithContent('shell.php', $pdfBytes);

        Livewire::actingAs($admin)
            ->test(EmployeeDetail::class, ['employee' => $employee])
            ->set('documentType', 'contract')
            ->set('documentFile', $disguisedPdf)
            ->call('uploadDocument')
            ->assertHasErrors(['documentFile']);

        $this->assertSame(0, EmployeeDocument::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('employee-documents/'.$employee->id));

        $oversizedPdf = UploadedFile::fake()->create('too-large.pdf', 5121, 'application/pdf');

        Livewire::actingAs($admin)
            ->test(EmployeeDetail::class, ['employee' => $employee])
            ->set('documentType', 'contract')
            ->set('documentFile', $oversizedPdf)
            ->call('uploadDocument')
            ->assertHasErrors(['documentFile']);

        $this->assertSame(0, EmployeeDocument::query()->count());
    }

    public function test_employee_form_renders_extension_slots(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $employee = Employee::factory()->create();

        $slots = app(ExtensionSlots::class);
        $slots->register('employee.form.fields.after', function (array $context): string {
            $id = $context['employee']?->id ?? 'new';

            return '<div data-slot="fields-after">Custom field '.$id.'</div>';
        });
        $slots->register('employee.form.extra_tabs', function (array $context): string {
            $id = $context['employee']?->id ?? 'new';

            return '<div data-slot="extra-tabs">Custom tab '.$id.'</div>';
        });

        $createHtml = $this->actingAs($admin)
            ->get(route('employees.create'))
            ->assertOk()
            ->getContent();

        $this->assertIsString($createHtml);
        $this->assertStringContainsString('Custom field new', $createHtml);
        $this->assertStringContainsString('Custom tab new', $createHtml);

        $editHtml = $this->actingAs($admin)
            ->get(route('employees.edit', $employee))
            ->assertOk()
            ->getContent();

        $this->assertIsString($editHtml);
        $this->assertStringContainsString('Custom field '.$employee->id, $editHtml);
        $this->assertStringContainsString('Custom tab '.$employee->id, $editHtml);
    }
}
