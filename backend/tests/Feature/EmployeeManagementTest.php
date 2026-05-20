<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_employee_accounts(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/employees', [
            'email' => 'employee@workforce.local',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'employee_code' => 'EMP900',
            'full_name' => 'Employee Created',
            'department' => 'Operations',
            'position' => 'Staff',
            'role' => User::ROLE_EMPLOYEE,
            'status' => User::STATUS_ACTIVE,
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'employee@workforce.local')
            ->assertJsonPath('data.user.employee_code', 'EMP900');

        $employee = User::query()->where('email', 'employee@workforce.local')->first();

        $this->assertNotNull($employee);
        $this->assertSame(User::ROLE_EMPLOYEE, $employee->role);
        $this->assertDatabaseHas('system_records', [
            'record_type' => 'AUDIT',
            'action' => 'users.created',
            'actor_user_id' => $admin->id,
            'related_entity_id' => $employee->id,
        ]);
    }

    public function test_employee_cannot_access_employee_management_routes(): void
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
        ]);
        $otherEmployee = User::factory()->create();

        Sanctum::actingAs($employee);

        $this->getJson('/api/employees')
            ->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN');

        $this->patchJson('/api/employees/'.$otherEmployee->id, [
            'full_name' => 'Should Not Work',
        ])
            ->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN');
    }

    public function test_admin_can_update_and_lock_employee_accounts(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $employee = User::factory()->create([
            'status' => User::STATUS_ACTIVE,
        ]);
        $employee->createToken('desktop');

        Sanctum::actingAs($admin);

        $this->patchJson('/api/employees/'.$employee->id, [
            'full_name' => 'Updated Employee',
            'department' => 'Finance',
            'status' => User::STATUS_INACTIVE,
        ])
            ->assertOk()
            ->assertJsonPath('data.user.full_name', 'Updated Employee')
            ->assertJsonPath('data.user.status', User::STATUS_INACTIVE);

        $this->patchJson('/api/employees/'.$employee->id.'/lock', [
            'reason' => 'Too many failed login attempts.',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.status', User::STATUS_LOCKED)
            ->assertJsonPath('message', 'Employee account locked successfully.');

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'status' => User::STATUS_LOCKED,
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('system_records', [
            'record_type' => 'AUDIT',
            'action' => 'users.locked',
            'actor_user_id' => $admin->id,
            'related_entity_id' => $employee->id,
        ]);
        $this->assertDatabaseHas('system_records', [
            'record_type' => 'AUDIT',
            'action' => 'users.status_changed',
            'actor_user_id' => $admin->id,
            'related_entity_id' => $employee->id,
        ]);
    }
}
