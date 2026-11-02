<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registered_employee_logs_in_with_otp_and_gets_profile_in_app_format(): void
    {
        $user = User::factory()->create(['phone' => '9876543210']);

        $this->postJson('/api/v1/auth/login', ['phone' => '9876543210'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.resendAfterSeconds', 30)
            ->assertJsonStructure(['meta' => ['requestId', 'timestamp']]);

        $this->postJson('/api/v1/auth/verify-otp', ['phone' => '9876543210', 'otp' => '123456'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'phone', 'role', 'preferredLanguage', 'employeeCode', 'designation', 'department', 'floor', 'room']]])
            ->assertJsonPath('data.user.id', (string) $user->id)
            ->assertJsonPath('data.user.role', 'employee');
    }

    public function test_login_rejects_bad_numbers_inactive_accounts_and_admins(): void
    {
        User::factory()->inactive()->create(['phone' => '9876543219']);
        User::factory()->admin()->create(['phone' => '9000000009']);

        $this->assertApiError($this->postJson('/api/v1/auth/login', ['phone' => '123']), 422, 'INVALID_PHONE');
        $this->assertApiError($this->postJson('/api/v1/auth/login', ['phone' => '9999999999']), 422, 'PHONE_NOT_REGISTERED');
        $this->assertApiError($this->postJson('/api/v1/auth/login', ['phone' => '9876543219']), 403, 'ACCOUNT_INACTIVE');
        $this->assertApiError($this->postJson('/api/v1/auth/login', ['phone' => '9000000009']), 403, 'FORBIDDEN');
    }

    public function test_wrong_otp_is_rejected(): void
    {
        User::factory()->create(['phone' => '9876543210']);
        $this->postJson('/api/v1/auth/login', ['phone' => '9876543210']);

        $this->assertApiError($this->postJson('/api/v1/auth/verify-otp', ['phone' => '9876543210', 'otp' => '000000']), 422, 'INVALID_OTP');
    }

    public function test_deactivated_user_loses_access_and_unauthenticated_calls_get_401(): void
    {
        $user = User::factory()->create();
        $this->assertApiError($this->getJson('/api/v1/user/profile'), 401, 'UNAUTHENTICATED');
        $user->update(['is_active' => false]);
        $this->assertApiError($this->api($user)->getJson('/api/v1/user/profile'), 403, 'ACCOUNT_INACTIVE');
    }

    public function test_language_preference_is_saved(): void
    {
        $user = User::factory()->create();

        $this->api($user)->patchJson('/api/v1/user/language', ['language' => 'hi'])
            ->assertOk()
            ->assertJsonPath('data.preferredLanguage', 'hi');
    }

    public function test_logout_revokes_the_token_and_its_device(): void
    {
        $user = User::factory()->create();
        $this->api($user)->postJson('/api/v1/devices', ['token' => 'fcm-1', 'platform' => 'android'])->assertCreated();

        $this->api($user)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertDatabaseCount('devices', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
