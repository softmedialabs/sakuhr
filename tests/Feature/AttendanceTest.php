<?php

namespace Tests\Feature;

use App\Events\AttendanceRecorded;
use App\Livewire\Attendance\AttendanceIndex;
use App\Livewire\Attendance\ClockInOut;
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use App\Support\GeoDistance;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private const OFFICE_LAT = -6.2250140;

    private const OFFICE_LNG = 106.8096450;

    private const FAR_LAT = -6.3000000;

    private const FAR_LNG = 106.9000000;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        RateLimiter::clear('attendance-clock:1');

        CompanySetting::query()->create([
            'name' => 'PT Uji Coba',
            'timezone' => 'Asia/Jakarta',
            'office_lat' => self::OFFICE_LAT,
            'office_lng' => self::OFFICE_LNG,
            'office_radius_meters' => 150,
            'attendance_location_policy' => 'flag',
        ]);

        WorkSchedule::query()->create([
            'name' => 'Regular Office',
            'work_days' => [1, 2, 3, 4, 5],
            'clock_in_time' => '09:00:00',
            'clock_out_time' => '17:00:00',
            'late_tolerance_minutes' => 15,
            'is_active' => true,
        ]);
    }

    public function test_geo_distance_computes_haversine_meters(): void
    {
        $samePoint = GeoDistance::meters(self::OFFICE_LAT, self::OFFICE_LNG, self::OFFICE_LAT, self::OFFICE_LNG);
        $oneDegreeLat = GeoDistance::meters(0.0, 0.0, 1.0, 0.0);

        $this->assertSame(0.0, $samePoint);
        $this->assertEqualsWithDelta(111194.9, $oneDegreeLat, 5.0);
    }

    public function test_clock_in_within_tolerance_is_present_and_after_tolerance_is_late(): void
    {
        Event::fake([AttendanceRecorded::class]);

        $service = $this->app->make(AttendanceService::class);
        $employeeA = Employee::factory()->create(['join_date' => '2025-01-01']);
        $employeeB = Employee::factory()->create(['join_date' => '2025-01-01']);

        $onTime = $service->clockIn($employeeA, [
            'lat' => self::OFFICE_LAT,
            'lng' => self::OFFICE_LNG,
            'photo' => UploadedFile::fake()->image('selfie-a.jpg', 320, 320),
            'at' => CarbonImmutable::parse('2026-12-23 09:15:00', 'Asia/Jakarta'),
        ]);

        $late = $service->clockIn($employeeB, [
            'lat' => self::OFFICE_LAT,
            'lng' => self::OFFICE_LNG,
            'photo' => UploadedFile::fake()->image('selfie-b.png', 320, 320),
            'at' => CarbonImmutable::parse('2026-12-23 09:16:00', 'Asia/Jakarta'),
        ]);

        $this->assertSame('present', $onTime->status);
        $this->assertFalse($onTime->is_flagged_location);
        $this->assertNotNull($onTime->clock_in_photo_path);
        $this->assertStringStartsWith('attendance-photos/'.$employeeA->id.'/', (string) $onTime->clock_in_photo_path);
        Storage::disk('local')->assertExists((string) $onTime->clock_in_photo_path);

        $this->assertSame('late', $late->status);
        $this->assertFalse($late->is_flagged_location);
    }

    public function test_duplicate_clock_in_throws_and_clock_out_dispatches_events(): void
    {
        Event::fake([AttendanceRecorded::class]);

        $service = $this->app->make(AttendanceService::class);
        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);
        $morning = CarbonImmutable::parse('2026-12-23 08:50:00', 'Asia/Jakarta');
        $evening = CarbonImmutable::parse('2026-12-23 17:10:00', 'Asia/Jakarta');

        $attendance = $service->clockIn($employee, [
            'lat' => self::OFFICE_LAT,
            'lng' => self::OFFICE_LNG,
            'photo' => UploadedFile::fake()->image('in.jpg', 200, 200),
            'at' => $morning,
        ]);

        try {
            $service->clockIn($employee, [
                'lat' => self::OFFICE_LAT,
                'lng' => self::OFFICE_LNG,
                'photo' => UploadedFile::fake()->image('dup.jpg', 200, 200),
                'at' => $morning->addMinutes(5),
            ]);
            $this->fail('Expected ValidationException for duplicate clock-in.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('attendance', $e->errors());
        }

        $updated = $service->clockOut($employee, [
            'lat' => self::OFFICE_LAT,
            'lng' => self::OFFICE_LNG,
            'photo' => UploadedFile::fake()->image('out.jpg', 200, 200),
            'at' => $evening,
        ]);

        $this->assertSame($attendance->id, $updated->id);
        $this->assertNotNull($updated->clock_out_at);
        $this->assertNotNull($updated->clock_out_photo_path);

        try {
            $service->clockOut($employee, [
                'lat' => self::OFFICE_LAT,
                'lng' => self::OFFICE_LNG,
                'photo' => UploadedFile::fake()->image('out2.jpg', 200, 200),
                'at' => $evening->addMinutes(5),
            ]);
            $this->fail('Expected ValidationException for duplicate clock-out.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('attendance', $e->errors());
        }

        Event::assertDispatchedTimes(AttendanceRecorded::class, 2);
        Event::assertDispatched(AttendanceRecorded::class, fn (AttendanceRecorded $event): bool => $event->action === 'clock_in');
        Event::assertDispatched(AttendanceRecorded::class, fn (AttendanceRecorded $event): bool => $event->action === 'clock_out');
    }

    public function test_clock_out_without_clock_in_throws_validation_exception(): void
    {
        $service = $this->app->make(AttendanceService::class);
        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);

        $this->expectException(ValidationException::class);

        $service->clockOut($employee, [
            'lat' => self::OFFICE_LAT,
            'lng' => self::OFFICE_LNG,
            'photo' => UploadedFile::fake()->image('out.jpg', 200, 200),
            'at' => CarbonImmutable::parse('2026-12-23 17:00:00', 'Asia/Jakarta'),
        ]);
    }

    public function test_flag_policy_allows_out_of_radius_and_missing_inputs_with_flag(): void
    {
        $service = $this->app->make(AttendanceService::class);
        $outside = Employee::factory()->create(['join_date' => '2025-01-01']);
        $missing = Employee::factory()->create(['join_date' => '2025-01-01']);
        $at = CarbonImmutable::parse('2026-12-23 08:45:00', 'Asia/Jakarta');

        $outsideRecord = $service->clockIn($outside, [
            'lat' => self::FAR_LAT,
            'lng' => self::FAR_LNG,
            'photo' => UploadedFile::fake()->image('selfie.jpg', 200, 200),
            'at' => $at,
        ]);

        $missingRecord = $service->clockIn($missing, [
            'lat' => null,
            'lng' => null,
            'photo' => null,
            'at' => $at,
        ]);

        $this->assertTrue($outsideRecord->is_flagged_location);
        $this->assertStringContainsString('Outside office radius', (string) $outsideRecord->notes);

        $this->assertTrue($missingRecord->is_flagged_location);
        $this->assertStringContainsString('Missing GPS', (string) $missingRecord->notes);
        $this->assertStringContainsString('Missing selfie', (string) $missingRecord->notes);
    }

    public function test_strict_policy_blocks_out_of_radius_missing_gps_and_missing_selfie(): void
    {
        CompanySetting::query()->firstOrFail()->update([
            'attendance_location_policy' => 'strict',
        ]);

        $service = $this->app->make(AttendanceService::class);
        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);
        $at = CarbonImmutable::parse('2026-12-23 08:45:00', 'Asia/Jakarta');

        $cases = [
            'out_of_radius' => [
                'lat' => self::FAR_LAT,
                'lng' => self::FAR_LNG,
                'photo' => UploadedFile::fake()->image('selfie.jpg', 200, 200),
                'at' => $at,
            ],
            'missing_gps' => [
                'lat' => null,
                'lng' => null,
                'photo' => UploadedFile::fake()->image('selfie.jpg', 200, 200),
                'at' => $at,
            ],
            'missing_selfie' => [
                'lat' => self::OFFICE_LAT,
                'lng' => self::OFFICE_LNG,
                'photo' => null,
                'at' => $at,
            ],
        ];

        foreach ($cases as $label => $payload) {
            try {
                $service->clockIn($employee, $payload);
                $this->fail("Expected strict policy ValidationException for {$label}.");
            } catch (ValidationException) {
                $this->assertDatabaseCount('attendances', 0);
            }
        }

        $this->assertSame([], Storage::disk('local')->allFiles('attendance-photos'));
    }

    public function test_disguised_php_selfie_upload_with_png_bytes_is_rejected(): void
    {
        $pngHeader = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $fakePhp = UploadedFile::fake()->createWithContent('shell.php', (string) $pngHeader);

        $service = $this->app->make(AttendanceService::class);
        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);

        try {
            $service->clockIn($employee, [
                'lat' => self::OFFICE_LAT,
                'lng' => self::OFFICE_LNG,
                'photo' => $fakePhp,
                'at' => CarbonImmutable::parse('2026-12-23 08:45:00', 'Asia/Jakarta'),
            ]);
            $this->fail('Expected ValidationException for disguised .php upload.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('photo', $e->errors());
        }

        $this->assertSame([], Storage::disk('local')->allFiles('attendance-photos'));
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_close_day_command_marks_leave_and_absent_idempotently(): void
    {
        $date = '2026-12-23';

        $presentEmployee = Employee::factory()->create(['join_date' => '2025-01-01', 'employment_status' => 'active']);
        $leaveEmployee = Employee::factory()->create(['join_date' => '2025-01-01', 'employment_status' => 'active']);
        $absentActive = Employee::factory()->create(['join_date' => '2025-01-01', 'employment_status' => 'active']);
        $absentProbation = Employee::factory()->create(['join_date' => '2026-12-23', 'employment_status' => 'probation']);
        $resignedEmployee = Employee::factory()->create(['join_date' => '2025-01-01', 'employment_status' => 'resigned']);
        $futureEmployee = Employee::factory()->create(['join_date' => '2026-12-24', 'employment_status' => 'active']);

        Attendance::factory()->create([
            'employee_id' => $presentEmployee->id,
            'date' => $date,
            'status' => 'late',
            'clock_in_at' => $date.' 09:30:00',
        ]);

        $leaveType = LeaveType::factory()->create();

        LeaveRequest::factory()->create([
            'employee_id' => $leaveEmployee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-24',
            'status' => 'approved',
        ]);

        $this->artisan('attendance:close-day', ['--date' => $date])->assertSuccessful();
        $this->artisan('attendance:close-day', ['--date' => $date])->assertSuccessful();

        $this->assertDatabaseCount('attendances', 4);
        $this->assertSame('late', Attendance::query()->where('employee_id', $presentEmployee->id)->whereDate('date', $date)->value('status'));
        $this->assertSame('leave', Attendance::query()->where('employee_id', $leaveEmployee->id)->whereDate('date', $date)->value('status'));
        $this->assertSame('absent', Attendance::query()->where('employee_id', $absentActive->id)->whereDate('date', $date)->value('status'));
        $this->assertSame('absent', Attendance::query()->where('employee_id', $absentProbation->id)->whereDate('date', $date)->value('status'));
        $this->assertDatabaseMissing('attendances', ['employee_id' => $resignedEmployee->id]);
        $this->assertDatabaseMissing('attendances', ['employee_id' => $futureEmployee->id]);
    }

    public function test_close_day_command_skips_weekends_and_holidays(): void
    {
        Employee::factory()->create(['join_date' => '2025-01-01', 'employment_status' => 'active']);

        Holiday::factory()->create([
            'date' => '2026-12-25',
            'name' => 'Holiday',
        ]);

        $this->artisan('attendance:close-day', ['--date' => '2026-12-26'])->assertSuccessful();
        $this->artisan('attendance:close-day', ['--date' => '2026-12-25'])->assertSuccessful();

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_close_day_command_rejects_invalid_date_option(): void
    {
        $this->artisan('attendance:close-day', ['--date' => '23-12-2026'])->assertFailed();
    }

    public function test_attendance_export_streams_csv_and_xlsx_for_admin_and_forbids_others(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $manager = User::factory()->create(['role' => 'manager']);
        $employeeUser = User::factory()->create(['role' => 'employee']);

        $employee = Employee::factory()->create([
            'employee_code' => 'EMP-900',
            'full_name' => '=CMD|calc!A0',
        ]);

        Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => '2026-12-23',
            'status' => 'present',
            'is_flagged_location' => true,
            'notes' => '+1+1',
        ]);

        $url = route('attendance.export', [
            'start' => '2026-12-01',
            'end' => '2026-12-31',
            'format' => 'csv',
        ]);

        $csvResponse = $this->actingAs($admin)->get($url);
        $csvResponse->assertOk();
        $csvResponse->assertHeader('X-Content-Type-Options', 'nosniff');

        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('date,employee_code,employee_name,status,clock_in_at,clock_out_at,is_flagged_location,notes', $csvContent);
        $this->assertStringContainsString("'=CMD|calc!A0", $csvContent);
        $this->assertStringContainsString("'+1+1", $csvContent);

        $xlsxResponse = $this->actingAs($admin)->get(route('attendance.export', [
            'start' => '2026-12-01',
            'end' => '2026-12-31',
            'format' => 'xlsx',
        ]));
        $xlsxResponse->assertOk();
        $xlsxResponse->assertHeader('X-Content-Type-Options', 'nosniff');

        $xlsxBytes = $xlsxResponse->streamedContent();
        $tmpFile = tempnam(sys_get_temp_dir(), 'sakuhr_xlsx_');
        $this->assertNotFalse($tmpFile);
        file_put_contents($tmpFile, $xlsxBytes);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmpFile) === true);
        $this->assertNotFalse($zip->locateName('xl/workbook.xml'));
        $zip->close();
        @unlink($tmpFile);

        $this->actingAs($manager)->get($url)->assertForbidden();
        $this->actingAs($employeeUser)->get($url)->assertForbidden();
    }

    public function test_attendance_export_allows_end_date_without_start_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create(['employee_code' => 'EMP-901']);

        Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => '2026-12-23',
            'status' => 'present',
        ]);

        $response = $this->actingAs($admin)->get(route('attendance.export', [
            'end' => '2026-12-25',
            'format' => 'csv',
        ]));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('EMP-901', $response->streamedContent());
    }

    public function test_private_selfie_route_enforces_authorization_and_nosniff(): void
    {
        $department = Department::factory()->create();
        $managerEmployee = Employee::factory()->create(['department_id' => $department->id]);
        $department->update(['manager_id' => $managerEmployee->id]);

        $teamEmployee = Employee::factory()->create([
            'department_id' => $department->id,
            'manager_id' => $managerEmployee->id,
        ]);
        $otherEmployee = Employee::factory()->create();

        $admin = User::factory()->create(['role' => 'admin']);
        $manager = User::factory()->create(['role' => 'manager', 'employee_id' => $managerEmployee->id]);
        $owner = User::factory()->create(['role' => 'employee', 'employee_id' => $teamEmployee->id]);
        $stranger = User::factory()->create(['role' => 'employee', 'employee_id' => $otherEmployee->id]);

        $photoPath = 'attendance-photos/'.$teamEmployee->id.'/sample.png';
        Storage::disk('local')->put($photoPath, (string) UploadedFile::fake()->image('sample.png', 10, 10)->getContent());

        $attendance = Attendance::factory()->create([
            'employee_id' => $teamEmployee->id,
            'date' => '2026-12-23',
            'clock_in_photo_path' => $photoPath,
        ]);

        $route = route('attendance.photo', ['attendance' => $attendance, 'type' => 'in']);

        $this->actingAs($owner)->get($route)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($manager)->get($route)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($admin)->get($route)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($stranger)->get($route)->assertForbidden();
    }

    public function test_attendance_index_scopes_manager_and_filters_by_status(): void
    {
        $department = Department::factory()->create();
        $managerEmployee = Employee::factory()->create([
            'full_name' => 'Manager Person',
            'department_id' => $department->id,
        ]);
        $department->update(['manager_id' => $managerEmployee->id]);

        $teamEmployee = Employee::factory()->create([
            'full_name' => 'Team Member',
            'department_id' => $department->id,
            'manager_id' => $managerEmployee->id,
        ]);
        $otherEmployee = Employee::factory()->create(['full_name' => 'Unrelated Staff']);

        $manager = User::factory()->create(['role' => 'manager', 'employee_id' => $managerEmployee->id]);

        Attendance::factory()->create([
            'employee_id' => $teamEmployee->id,
            'date' => '2026-12-23',
            'status' => 'present',
        ]);
        Attendance::factory()->create([
            'employee_id' => $managerEmployee->id,
            'date' => '2026-12-23',
            'status' => 'late',
            'is_flagged_location' => true,
        ]);
        Attendance::factory()->create([
            'employee_id' => $otherEmployee->id,
            'date' => '2026-12-23',
            'status' => 'present',
        ]);

        Livewire::actingAs($manager)
            ->test(AttendanceIndex::class)
            ->set('startDate', '2026-12-01')
            ->set('endDate', '2026-12-31')
            ->assertSee('Team Member')
            ->assertSee('Manager Person')
            ->assertSee('Flagged')
            ->assertDontSee('Unrelated Staff')
            ->assertDontSee('Export CSV')
            ->set('statusFilter', 'late')
            ->assertSee('Manager Person')
            ->assertDontSee('Team Member');
    }

    public function test_clock_in_out_livewire_component_rate_limits_repeated_attempts(): void
    {
        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);
        $user = User::factory()->create(['role' => 'employee', 'employee_id' => $employee->id]);

        $key = 'attendance-clock:'.$user->id;
        RateLimiter::clear($key);

        for ($i = 0; $i < 10; $i++) {
            RateLimiter::hit($key, 60);
        }

        Livewire::actingAs($user)
            ->test(ClockInOut::class)
            ->call('clockIn')
            ->assertHasErrors(['attendance']);
    }

    public function test_clock_in_timestamp_roundtrips_accurately_in_company_timezone_and_csv_export(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create(['join_date' => '2025-01-01']);

        $service = $this->app->make(AttendanceService::class);
        $created = $service->clockIn($employee, [
            'lat' => self::OFFICE_LAT,
            'lng' => self::OFFICE_LNG,
            'photo' => UploadedFile::fake()->image('in.jpg', 200, 200),
            'at' => CarbonImmutable::parse('2026-12-23 09:15:00', 'Asia/Jakarta'),
        ]);

        $reloaded = Attendance::query()->findOrFail($created->id);

        $this->assertNotNull($reloaded->clock_in_at);
        $this->assertSame(
            '2026-12-23 09:15:00',
            CarbonImmutable::instance($reloaded->clock_in_at)->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s')
        );

        $csvResponse = $this->actingAs($admin)->get(route('attendance.export', [
            'start' => '2026-12-23',
            'end' => '2026-12-23',
            'format' => 'csv',
        ]));

        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('2026-12-23 09:15:00', $csvContent);
    }

    public function test_private_selfie_route_returns_not_found_when_file_missing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create();

        $attendance = Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => '2026-12-23',
            'clock_in_photo_path' => 'attendance-photos/'.$employee->id.'/missing.png',
        ]);

        $this->actingAs($admin)
            ->get(route('attendance.photo', ['attendance' => $attendance, 'type' => 'in']))
            ->assertNotFound();
    }

    public function test_attendance_export_rejects_inverted_single_bound_dates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('attendance.export', [
                'start' => '2099-01-01',
                'format' => 'csv',
            ]))
            ->assertStatus(422);

        $this->actingAs($admin)
            ->get(route('attendance.export', [
                'end' => '2000-01-01',
                'format' => 'csv',
            ]))
            ->assertStatus(422);
    }
}
