<?php

namespace Database\Seeders;

use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\JobPosition;
use App\Models\LeaveType;
use App\Models\SalaryComponent;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with baseline Indonesian single-company demo data.
     */
    public function run(): void
    {
        CompanySetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'name' => 'PT Nusantara Karya Digital',
                'address' => 'Jl. Jend. Sudirman Kav. 52-53, Jakarta Selatan',
                'timezone' => 'Asia/Jakarta',
                'office_lat' => -6.2250140,
                'office_lng' => 106.8096450,
                'office_radius_meters' => 150,
                'attendance_location_policy' => 'flag',
            ]
        );

        WorkSchedule::query()->updateOrCreate(
            ['name' => 'Regular Office Hours'],
            [
                'work_days' => [1, 2, 3, 4, 5],
                'clock_in_time' => '09:00:00',
                'clock_out_time' => '17:00:00',
                'late_tolerance_minutes' => 15,
                'is_active' => true,
            ]
        );

        $this->seedHolidays();
        $this->seedLeaveTypes();
        $this->seedSalaryComponents();

        [$hrDepartment, $engDepartment] = $this->seedDepartments();
        [$hrManagerPos, $engManagerPos, $engineerPos] = $this->seedJobPositions();

        $adminEmployee = Employee::query()->updateOrCreate(
            ['employee_code' => 'EMP-0001'],
            [
                'full_name' => 'Rina Wijaya',
                'email' => 'admin@example.test',
                'phone' => '081200000001',
                'department_id' => $hrDepartment->id,
                'job_position_id' => $hrManagerPos->id,
                'join_date' => '2024-01-10',
                'employment_status' => 'active',
                'basic_salary' => 15000000,
                'bank_name' => 'BCA',
                'bank_account_number' => '1000000001',
                'bank_account_holder' => 'Rina Wijaya',
            ]
        );

        $managerEmployee = Employee::query()->updateOrCreate(
            ['employee_code' => 'EMP-0002'],
            [
                'full_name' => 'Budi Santoso',
                'email' => 'manager@example.test',
                'phone' => '081200000002',
                'department_id' => $engDepartment->id,
                'job_position_id' => $engManagerPos->id,
                'manager_id' => $adminEmployee->id,
                'join_date' => '2024-02-01',
                'employment_status' => 'active',
                'basic_salary' => 18000000,
                'bank_name' => 'Mandiri',
                'bank_account_number' => '1000000002',
                'bank_account_holder' => 'Budi Santoso',
            ]
        );

        $staffEmployee = Employee::query()->updateOrCreate(
            ['employee_code' => 'EMP-0003'],
            [
                'full_name' => 'Siti Rahma',
                'email' => 'employee@example.test',
                'phone' => '081200000003',
                'department_id' => $engDepartment->id,
                'job_position_id' => $engineerPos->id,
                'manager_id' => $managerEmployee->id,
                'join_date' => '2025-03-01',
                'employment_status' => 'active',
                'basic_salary' => 10000000,
                'bank_name' => 'BNI',
                'bank_account_number' => '1000000003',
                'bank_account_holder' => 'Siti Rahma',
            ]
        );

        $hrDepartment->update(['manager_id' => $adminEmployee->id]);
        $engDepartment->update(['manager_id' => $managerEmployee->id]);

        $this->seedDemoUser($adminEmployee, 'admin');
        $this->seedDemoUser($managerEmployee, 'manager');
        $this->seedDemoUser($staffEmployee, 'employee');
    }

    /**
     * Seed sample Indonesian national holidays.
     */
    protected function seedHolidays(): void
    {
        $holidays = [
            ['date' => '2026-01-01', 'name' => 'Tahun Baru Masehi'],
            ['date' => '2026-05-01', 'name' => 'Hari Buruh Internasional'],
            ['date' => '2026-06-01', 'name' => 'Hari Lahir Pancasila'],
            ['date' => '2026-08-17', 'name' => 'Hari Kemerdekaan Republik Indonesia'],
            ['date' => '2026-12-25', 'name' => 'Hari Raya Natal'],
        ];

        foreach ($holidays as $holiday) {
            $existing = Holiday::query()->whereDate('date', $holiday['date'])->first();

            if ($existing) {
                $existing->update([
                    'name' => $holiday['name'],
                    'is_national' => true,
                ]);

                continue;
            }

            Holiday::query()->create([
                'date' => $holiday['date'],
                'name' => $holiday['name'],
                'is_national' => true,
            ]);
        }
    }

    /**
     * Seed default leave types.
     */
    protected function seedLeaveTypes(): void
    {
        $types = [
            [
                'code' => 'ANNUAL',
                'name' => 'Annual',
                'annual_quota' => 12,
                'is_paid' => true,
                'requires_attachment' => false,
            ],
            [
                'code' => 'SICK',
                'name' => 'Sick',
                'annual_quota' => 14,
                'is_paid' => true,
                'requires_attachment' => true,
            ],
            [
                'code' => 'UNPAID',
                'name' => 'Unpaid',
                'annual_quota' => 30,
                'is_paid' => false,
                'requires_attachment' => false,
            ],
        ];

        foreach ($types as $type) {
            LeaveType::query()->updateOrCreate(['code' => $type['code']], $type);
        }
    }

    /**
     * Seed default salary components.
     */
    protected function seedSalaryComponents(): void
    {
        $components = [
            [
                'code' => 'TRANSPORT',
                'name' => 'Transport Allowance',
                'type' => 'earning',
                'default_amount' => 500000,
                'is_active' => true,
            ],
            [
                'code' => 'MEAL',
                'name' => 'Meal Allowance',
                'type' => 'earning',
                'default_amount' => 600000,
                'is_active' => true,
            ],
            [
                'code' => 'BPJS_KES',
                'name' => 'BPJS Kesehatan',
                'type' => 'deduction',
                'default_amount' => 100000,
                'is_active' => true,
            ],
        ];

        foreach ($components as $component) {
            SalaryComponent::query()->updateOrCreate(['code' => $component['code']], $component);
        }
    }

    /**
     * Seed sample departments.
     *
     * @return array{0: Department, 1: Department}
     */
    protected function seedDepartments(): array
    {
        $hr = Department::query()->updateOrCreate(
            ['code' => 'HR'],
            ['name' => 'Human Resources']
        );

        $eng = Department::query()->updateOrCreate(
            ['code' => 'ENG'],
            ['name' => 'Engineering']
        );

        return [$hr, $eng];
    }

    /**
     * Seed sample job positions.
     *
     * @return array{0: JobPosition, 1: JobPosition, 2: JobPosition}
     */
    protected function seedJobPositions(): array
    {
        $hrManager = JobPosition::query()->updateOrCreate(
            ['code' => 'HR-MGR'],
            ['name' => 'HR Manager', 'level' => 'Manager']
        );

        $engManager = JobPosition::query()->updateOrCreate(
            ['code' => 'ENG-MGR'],
            ['name' => 'Engineering Manager', 'level' => 'Manager']
        );

        $engineer = JobPosition::query()->updateOrCreate(
            ['code' => 'SWE'],
            ['name' => 'Software Engineer', 'level' => 'Staff']
        );

        return [$hrManager, $engManager, $engineer];
    }

    /**
     * Create or update a demo login account linked to an employee row.
     */
    protected function seedDemoUser(Employee $employee, string $role): void
    {
        User::query()->updateOrCreate(
            ['email' => $employee->email],
            [
                'name' => $employee->full_name,
                'password' => Hash::make('password'),
                'role' => $role,
                'is_active' => true,
                'employee_id' => $employee->id,
                'email_verified_at' => now(),
            ]
        );
    }
}
