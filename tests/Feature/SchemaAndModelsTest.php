<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\JobPosition;
use App\Models\LeaveType;
use App\Models\SalaryComponent;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Support\BlindIndex;
use App\Support\Extensions\SakuHr;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class SchemaAndModelsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        SakuHr::reset();

        parent::tearDown();
    }

    public function test_core_tables_exist_without_company_id_column(): void
    {
        $tables = [
            'company_settings',
            'users',
            'departments',
            'job_positions',
            'employees',
            'employee_documents',
            'work_schedules',
            'holidays',
            'attendances',
            'leave_types',
            'leave_balances',
            'leave_requests',
            'salary_components',
            'employee_salary_components',
            'payroll_periods',
            'payslips',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table {$table} to exist.");
            $this->assertFalse(
                Schema::hasColumn($table, 'company_id'),
                "Table {$table} must not contain company_id."
            );
        }
    }

    public function test_explicit_unique_index_names_exist(): void
    {
        $expectedIndexes = [
            'users' => ['users_email_unique'],
            'departments' => ['departments_code_unique'],
            'job_positions' => ['job_positions_code_unique'],
            'employees' => [
                'employees_employee_code_unique',
                'employees_email_unique',
                'employees_nik_hash_unique',
            ],
            'holidays' => ['holidays_date_unique'],
            'attendances' => ['attendances_employee_date_unique'],
            'leave_types' => ['leave_types_code_unique'],
            'leave_balances' => ['leave_balances_employee_type_year_unique'],
            'salary_components' => ['salary_components_code_unique'],
            'employee_salary_components' => ['emp_salary_components_unique'],
            'payroll_periods' => ['payroll_periods_year_month_unique'],
            'payslips' => ['payslips_period_employee_unique'],
        ];

        foreach ($expectedIndexes as $table => $indexNames) {
            $actual = collect(Schema::getIndexes($table));

            foreach ($indexNames as $indexName) {
                $match = $actual->firstWhere('name', $indexName);

                $this->assertNotNull($match, "Missing index {$indexName} on table {$table}.");
                $this->assertTrue((bool) $match['unique'], "Index {$indexName} on {$table} must be unique.");
            }
        }
    }

    public function test_employee_pii_fields_are_encrypted_at_rest_and_nik_hash_is_synced(): void
    {
        $employee = Employee::factory()->create([
            'nik' => '3174010101900001',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'Budi Santoso',
        ]);

        $raw = DB::table('employees')->where('id', $employee->id)->first();

        $this->assertNotNull($raw);
        $this->assertNotSame('3174010101900001', $raw->nik);
        $this->assertNotSame('BCA', $raw->bank_name);
        $this->assertNotSame('1234567890', $raw->bank_account_number);
        $this->assertNotSame('Budi Santoso', $raw->bank_account_holder);
        $this->assertSame(BlindIndex::hash('3174010101900001'), $raw->nik_hash);

        $fresh = $employee->fresh();

        $this->assertNotNull($fresh);
        $this->assertSame('3174010101900001', $fresh->nik);
        $this->assertSame('BCA', $fresh->bank_name);
        $this->assertSame('1234567890', $fresh->bank_account_number);
        $this->assertSame('Budi Santoso', $fresh->bank_account_holder);

        $fresh->update(['nik' => null]);

        $this->assertNull(DB::table('employees')->where('id', $employee->id)->value('nik_hash'));
    }

    public function test_employees_allow_multiple_null_emails_but_reject_duplicate_nik(): void
    {
        Employee::factory()->create([
            'email' => null,
            'nik' => '3273010101950002',
        ]);

        $second = Employee::factory()->create([
            'email' => null,
            'nik' => null,
        ]);

        $this->assertNull($second->email);

        try {
            Employee::factory()->create([
                'email' => null,
                'nik' => ' 3273 0101 0195 0002 ',
            ]);

            $this->fail('Expected duplicate NIK to trigger a unique constraint error.');
        } catch (UniqueConstraintViolationException|QueryException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_blind_index_normalizes_value_handles_empty_and_rejects_missing_key(): void
    {
        $this->assertNull(BlindIndex::hash(null));
        $this->assertNull(BlindIndex::hash(''));
        $this->assertNull(BlindIndex::hash(" \t\n "));

        $this->assertSame(
            BlindIndex::hash('abc 123'),
            BlindIndex::hash('  ABC   123  ')
        );

        config(['sakuhr.blind_index_key' => null, 'app.key' => '']);

        $this->expectException(RuntimeException::class);

        BlindIndex::hash('3174010101900001');
    }

    public function test_sakuhr_booting_model_hook_triggers_on_employee_boot(): void
    {
        $hookedClasses = [];

        Employee::clearBootedModels();

        SakuHr::bootingModel(Employee::class, function (Model $model) use (&$hookedClasses): void {
            $hookedClasses[] = $model::class;
        });

        new Employee;

        $this->assertSame([Employee::class], $hookedClasses);
    }

    public function test_database_seeder_populates_baseline_data_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $setting = CompanySetting::query()->first();

        $this->assertNotNull($setting);
        $this->assertSame(1, CompanySetting::query()->count());
        $this->assertSame('Asia/Jakarta', $setting->timezone);
        $this->assertSame('flag', $setting->attendance_location_policy);

        $schedule = WorkSchedule::query()->where('is_active', true)->first();

        $this->assertNotNull($schedule);
        $this->assertSame(1, WorkSchedule::query()->where('is_active', true)->count());
        $this->assertSame([1, 2, 3, 4, 5], $schedule->work_days);
        $this->assertSame('09:00', substr((string) $schedule->clock_in_time, 0, 5));
        $this->assertSame('17:00', substr((string) $schedule->clock_out_time, 0, 5));
        $this->assertSame(15, $schedule->late_tolerance_minutes);

        $this->assertGreaterThanOrEqual(3, Holiday::query()->count());
        $this->assertEqualsCanonicalizing(
            ['ANNUAL', 'SICK', 'UNPAID'],
            LeaveType::query()->pluck('code')->all()
        );
        $this->assertGreaterThanOrEqual(2, Department::query()->count());
        $this->assertGreaterThanOrEqual(2, JobPosition::query()->count());
        $this->assertGreaterThanOrEqual(2, SalaryComponent::query()->count());

        $roles = User::query()->pluck('role')->all();

        $this->assertContains('admin', $roles);
        $this->assertContains('manager', $roles);
        $this->assertContains('employee', $roles);

        foreach (['admin', 'manager', 'employee'] as $role) {
            $user = User::query()->where('role', $role)->first();

            $this->assertNotNull($user);
            $this->assertNotNull($user->employee_id);
            $this->assertInstanceOf(Employee::class, $user->employee);
        }
    }
}
