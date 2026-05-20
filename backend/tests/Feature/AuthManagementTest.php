<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_receive_a_bearer_token(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@workforce.local',
            'password' => Hash::make('Password@123'),
            'role' => User::ROLE_ADMIN,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'admin@workforce.local',
            'password' => 'Password@123',
            'device_name' => 'postman',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Login successful.')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.token_type', 'Bearer');

        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('system_records', [
            'record_type' => 'AUDIT',
            'action' => 'auth.login',
            'actor_user_id' => $user->id,
        ]);
    }

    public function test_locked_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'locked@workforce.local',
            'password' => Hash::make('Password@123'),
            'status' => User::STATUS_LOCKED,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'locked@workforce.local',
            'password' => 'Password@123',
        ])
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'ACCOUNT_LOCKED');
    }

    public function test_authenticated_user_can_view_and_update_own_profile(): void
    {
        $user = User::factory()->create([
            'full_name' => 'Old Name',
            'phone' => '0123456789',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('message', 'Profile loaded successfully.');

        $this->patchJson('/api/me/profile', [
            'full_name' => 'New Name',
            'phone' => '0987654321',
            'gender' => User::GENDER_OTHER,
        ])
            ->assertOk()
            ->assertJsonPath('data.user.full_name', 'New Name')
            ->assertJsonPath('message', 'Profile updated successfully.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'full_name' => 'New Name',
            'phone' => '0987654321',
            'gender' => User::GENDER_OTHER,
        ]);
    }

    public function test_logout_revokes_the_current_access_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('tablet')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout successful.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('system_records', [
            'record_type' => 'AUDIT',
            'action' => 'auth.logout',
            'actor_user_id' => $user->id,
        ]);
    }

    public function test_password_change_updates_hash_and_revokes_tokens(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('Password@123'),
        ]);

        $token = $user->createToken('mobile')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->patchJson('/api/me/password', [
                'current_password' => 'Password@123',
                'password' => 'NewPassword@123',
                'password_confirmation' => 'NewPassword@123',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Password changed successfully.');

        $this->assertTrue(Hash::check('NewPassword@123', (string) $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('system_records', [
            'record_type' => 'AUDIT',
            'action' => 'users.password_changed',
            'actor_user_id' => $user->id,
        ]);
    }
}
