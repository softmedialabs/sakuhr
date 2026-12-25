<?php

namespace Tests\Feature;

use App\Livewire\Profile\ApiTokens;
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\JobPosition;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    private const SENSITIVE_KEYS = [
        'basic_salary',
        'nik',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        CompanySetting::query()->create([
            'name' => 'SakuHR Test Corp',
            'timezone' => 'Asia/Jakarta',
            'attendance_location_policy' => 'disabled',
        ]);
    }

    public function test_unauthenticated_requests_return_401(): void
    {
        foreach (['/api/v1/me', '/api/v1/employees', '/api/v1/attendances', '/api/v1/leave-requests'] as $uri) {
            $this->getJson($uri)->assertUnauthorized();
        }
    }

    public function test_revoked_sanctum_token_returns_401(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $newToken = $user->createToken('CLI Test');
        $plainText = $newToken->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/me')
            ->assertOk();

        $newToken->accessToken->delete();
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/me')
            ->assertUnauthorized();
    }

    public function test_inactive_user_with_valid_token_receives_403(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $plainText = $user->createToken('Existing Integration')->plainTextToken;

        $user->update(['is_active' => false]);

        foreach (['/api/v1/me', '/api/v1/employees', '/api/v1/attendances', '/api/v1/leave-requests'] as $uri) {
            $this->withHeader('Authorization', 'Bearer '.$plainText)
                ->getJson($uri)
                ->assertForbidden()
                ->assertExactJson(['message' => 'Account is inactive.']);
        }
    }

    public function test_me_returns_authenticated_user_and_self_employee_with_sensitive_fields(): void
    {
        $department = Department::factory()->create(['name' => 'Engineering', 'code' => 'ENG']);
        $position = JobPosition::factory()->create(['name' => 'Backend Engineer', 'code' => 'BE']);
        $employee = Employee::factory()->create([
            'department_id' => $department->id,
            'job_position_id' => $position->id,
            'nik' => '3201012345678901',
            'basic_salary' => 12500000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'Self Holder',
        ]);
        $user = User::factory()->create([
            'role' => 'employee',
            'is_active' => true,
            'employee_id' => $employee->id,
        ]);

        $plainText = $user->createToken('Self App')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/me');

        $response->assertOk()
            ->assertHeader('X-RateLimit-Limit', '60')
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', 'employee')
            ->assertJsonPath('data.employee_id', $employee->id)
            ->assertJsonPath('data.employee.id', $employee->id)
            ->assertJsonPath('data.employee.nik', '3201012345678901')
            ->assertJsonPath('data.employee.basic_salary', '12500000.00')
            ->assertJsonPath('data.employee.bank_name', 'BCA')
            ->assertJsonPath('data.employee.bank_account_number', '1234567890')
            ->assertJsonPath('data.employee.bank_account_holder', 'Self Holder')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.employee.nik_hash');
    }

    public function test_me_returns_null_employee_when_user_is_unlinked(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'employee_id' => null,
        ]);

        $plainText = $user->createToken('Admin Unlinked')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.employee_id', null)
            ->assertJsonPath('data.employee', null)
            ->assertJsonMissingPath('data.password');
    }

    public function test_employees_endpoint_scopes_manager_and_omits_subordinate_pii(): void
    {
        $managedDepartment = Department::factory()->create(['name' => 'Platform', 'code' => 'PLT']);
        $otherDepartment = Department::factory()->create(['name' => 'Finance', 'code' => 'FIN']);

        $managerEmployee = Employee::factory()->create([
            'department_id' => $managedDepartment->id,
            'nik' => '1111111111111111',
            'basic_salary' => 15000000,
        ]);
        $managedDepartment->update(['manager_id' => $managerEmployee->id]);

        $directReport = Employee::factory()->create([
            'department_id' => $otherDepartment->id,
            'manager_id' => $managerEmployee->id,
            'nik' => '2222222222222222',
            'basic_salary' => 9000000,
            'bank_name' => 'Mandiri',
            'bank_account_number' => '9988776655',
            'bank_account_holder' => 'Direct Report',
        ]);

        $deptMember = Employee::factory()->create([
            'department_id' => $managedDepartment->id,
            'manager_id' => null,
            'nik' => '3333333333333333',
            'basic_salary' => 8000000,
            'bank_name' => 'BNI',
            'bank_account_number' => '5544332211',
            'bank_account_holder' => 'Dept Member',
        ]);

        $unrelated = Employee::factory()->create([
            'department_id' => $otherDepartment->id,
            'manager_id' => null,
        ]);

        $managerUser = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $managerEmployee->id,
        ]);

        $plainText = $managerUser->createToken('Manager Token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/employees');

        $response->assertOk();

        /** @var list<array<string, mixed>> $items */
        $items = $response->json('data');
        $returnedIds = collect($items)->pluck('id')->sort()->values()->all();
        $expectedIds = collect([$managerEmployee->id, $directReport->id, $deptMember->id])->sort()->values()->all();

        $this->assertSame($expectedIds, $returnedIds);
        $this->assertNotContains($unrelated->id, $returnedIds);

        foreach ($items as $item) {
            $this->assertArrayNotHasKey('nik_hash', $item);

            if ($item['id'] === $managerEmployee->id) {
                foreach (self::SENSITIVE_KEYS as $key) {
                    $this->assertArrayHasKey($key, $item);
                }

                continue;
            }

            foreach (self::SENSITIVE_KEYS as $key) {
                $this->assertArrayNotHasKey($key, $item);
            }
        }
    }

    public function test_employees_endpoint_for_admin_returns_all_with_sensitive_fields_and_filters(): void
    {
        $eng = Department::factory()->create(['code' => 'ENG']);
        $ops = Department::factory()->create(['code' => 'OPS']);

        $activeEng = Employee::factory()->create([
            'department_id' => $eng->id,
            'employment_status' => 'active',
            'nik' => '4444444444444444',
        ]);
        $resignedEng = Employee::factory()->create([
            'department_id' => $eng->id,
            'employment_status' => 'resigned',
            'resigned_at' => '2026-10-01',
        ]);
        $activeOps = Employee::factory()->create([
            'department_id' => $ops->id,
            'employment_status' => 'active',
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $plainText = $admin->createToken('Admin Sync')->plainTextToken;

        $allResponse = $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/employees?per_page=500');

        $allResponse->assertOk()
            ->assertJsonPath('meta.per_page', 100);

        /** @var list<array<string, mixed>> $allItems */
        $allItems = $allResponse->json('data');
        $this->assertCount(3, $allItems);

        foreach ($allItems as $item) {
            $this->assertArrayNotHasKey('nik_hash', $item);

            foreach (self::SENSITIVE_KEYS as $key) {
                $this->assertArrayHasKey($key, $item);
            }
        }

        $filtered = $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/employees?status=active&department_id='.$eng->id);

        $filtered->assertOk();
        $filteredIds = collect($filtered->json('data'))->pluck('id')->all();
        $this->assertSame([$activeEng->id], $filteredIds);
        $this->assertNotContains($resignedEng->id, $filteredIds);
        $this->assertNotContains($activeOps->id, $filteredIds);

        $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/employees?status=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_employees_endpoint_for_employee_returns_self_only(): void
    {
        $self = Employee::factory()->create(['nik' => '5555555555555555']);
        Employee::factory()->create();

        $user = User::factory()->create([
            'role' => 'employee',
            'is_active' => true,
            'employee_id' => $self->id,
        ]);
        $plainText = $user->createToken('Employee Token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/employees');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $self->id)
            ->assertJsonPath('data.0.nik', '5555555555555555')
            ->assertJsonMissingPath('data.0.nik_hash');
    }

    public function test_attendances_endpoint_filters_scopes_and_hides_raw_photo_paths(): void
    {
        $managerEmployee = Employee::factory()->create();
        $subordinate = Employee::factory()->create(['manager_id' => $managerEmployee->id]);
        $unrelated = Employee::factory()->create();

        $inWindowWithPhoto = Attendance::factory()->create([
            'employee_id' => $subordinate->id,
            'date' => '2026-12-10',
            'status' => 'late',
            'clock_in_photo_path' => 'attendances/secret-in.jpg',
            'clock_out_photo_path' => null,
        ]);
        Attendance::factory()->create([
            'employee_id' => $subordinate->id,
            'date' => '2026-12-01',
            'status' => 'present',
        ]);
        Attendance::factory()->create([
            'employee_id' => $unrelated->id,
            'date' => '2026-12-10',
            'status' => 'late',
        ]);

        $managerUser = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $managerEmployee->id,
        ]);
        $plainText = $managerUser->createToken('Manager Attendance')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/attendances?start_date=2026-12-05&end_date=2026-12-15&status=late');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $inWindowWithPhoto->id)
            ->assertJsonPath('data.0.has_clock_in_photo', true)
            ->assertJsonPath('data.0.has_clock_out_photo', false)
            ->assertJsonPath('data.0.clock_out_photo_url', null)
            ->assertJsonMissingPath('data.0.clock_in_photo_path')
            ->assertJsonMissingPath('data.0.clock_out_photo_path');

        $this->assertStringContainsString(
            '/attendances/'.$inWindowWithPhoto->id.'/photo/in',
            (string) $response->json('data.0.clock_in_photo_url')
        );
        $this->assertStringNotContainsString('secret-in.jpg', (string) $response->getContent());

        $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/attendances?start_date=not-a-date')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_date']);

        $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/attendances?start_date=2026-12-10&end_date=2026-12-05')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_date']);
    }

    public function test_leave_requests_endpoint_filters_scopes_and_hides_raw_attachment_path(): void
    {
        $managerEmployee = Employee::factory()->create();
        $subordinate = Employee::factory()->create(['manager_id' => $managerEmployee->id]);
        $unrelated = Employee::factory()->create();
        $leaveType = LeaveType::factory()->create(['name' => 'Sick Leave', 'code' => 'SL']);

        $withAttachment = LeaveRequest::factory()->create([
            'employee_id' => $subordinate->id,
            'leave_type_id' => $leaveType->id,
            'status' => 'approved',
            'attachment_path' => 'leave-attachments/private-doctor-note.pdf',
        ]);
        LeaveRequest::factory()->create([
            'employee_id' => $subordinate->id,
            'leave_type_id' => $leaveType->id,
            'status' => 'pending',
        ]);
        LeaveRequest::factory()->create([
            'employee_id' => $unrelated->id,
            'leave_type_id' => $leaveType->id,
            'status' => 'approved',
        ]);

        $managerUser = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'employee_id' => $managerEmployee->id,
        ]);
        $plainText = $managerUser->createToken('Manager Leave')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/leave-requests?status=approved');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $withAttachment->id)
            ->assertJsonPath('data.0.has_attachment', true)
            ->assertJsonMissingPath('data.0.attachment_path');

        $this->assertStringContainsString(
            '/leave-requests/'.$withAttachment->id.'/attachment',
            (string) $response->json('data.0.attachment_url')
        );
        $this->assertStringNotContainsString('private-doctor-note.pdf', (string) $response->getContent());

        $this->withHeader('Authorization', 'Bearer '.$plainText)
            ->getJson('/api/v1/leave-requests?status=unknown')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_write_methods_on_v1_endpoints_return_405(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $plainText = $admin->createToken('ReadOnly Check')->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$plainText];

        $this->withHeaders($headers)->postJson('/api/v1/employees', [])->assertStatus(405);
        $this->withHeaders($headers)->putJson('/api/v1/employees', [])->assertStatus(405);
        $this->withHeaders($headers)->patchJson('/api/v1/employees', [])->assertStatus(405);
        $this->withHeaders($headers)->deleteJson('/api/v1/employees')->assertStatus(405);
        $this->withHeaders($headers)->postJson('/api/v1/attendances', [])->assertStatus(405);
        $this->withHeaders($headers)->postJson('/api/v1/leave-requests', [])->assertStatus(405);
        $this->withHeaders($headers)->postJson('/api/v1/me', [])->assertStatus(405);
    }

    public function test_api_tokens_page_and_livewire_lifecycle(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $otherToken = $otherUser->createToken('Other Users Token')->accessToken;

        $this->actingAs($user)
            ->get(route('profile.tokens'))
            ->assertOk()
            ->assertSee('API Tokens');

        $component = Livewire::actingAs($user)
            ->test(ApiTokens::class)
            ->set('name', str_repeat('a', 81))
            ->call('createToken')
            ->assertHasErrors(['name'])
            ->set('name', 'BI Sync Script')
            ->call('createToken')
            ->assertHasNoErrors()
            ->assertSee('BI Sync Script');

        $plainText = $component->get('plainTextToken');
        $this->assertIsString($plainText);
        $this->assertNotEmpty($plainText);
        $component->assertSee($plainText);

        $storedHash = DB::table('personal_access_tokens')
            ->where('tokenable_id', $user->id)
            ->value('token');
        $this->assertNotSame($plainText, $storedHash);

        // Dismiss clears plaintext token from component state and rendered HTML.
        $component->call('dismissToken')
            ->assertSet('plainTextToken', null)
            ->assertDontSee($plainText);

        // Cannot revoke another user's token.
        $component->call('revoke', (int) $otherToken->id);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $otherToken->id]);

        // Can revoke own token, and plaintext token stays cleared on subsequent actions.
        $ownTokenId = (int) $user->tokens()->firstOrFail()->id;
        $component->call('revoke', $ownTokenId)
            ->assertSet('plainTextToken', null)
            ->assertSee('Token revoked.');

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $ownTokenId]);
    }

    public function test_api_tokens_rejects_whitespace_only_name(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'is_active' => true]);

        Livewire::actingAs($user)
            ->test(ApiTokens::class)
            ->set('name', '   ')
            ->call('createToken')
            ->assertHasErrors(['name'])
            ->assertSet('plainTextToken', null);

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_inactive_user_cannot_access_api_tokens_page(): void
    {
        $inactive = User::factory()->create(['role' => 'employee', 'is_active' => false]);

        $this->actingAs($inactive)
            ->get(route('profile.tokens'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
