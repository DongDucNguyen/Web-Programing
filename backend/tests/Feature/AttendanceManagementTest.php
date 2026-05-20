<?php

namespace Tests\Feature;

use App\Models\PayrollRecord;
use App\Models\User;
use App\Models\WorkRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_manual_attendance(): void
    {
        $admin = $this->makeAdmin();
        $employee = $this->makeEmployee();

        Sanctum::actingAs($admin);

        $this->postJson('/api/attendance/manual', [
            'employee_id' => $employee->id,
            'work_date' => '2026-07-01',
            'check_in_at' => '2026-07-01 08:10:00',
            'check_out_at' => '2026-07-01 12:00:00',
        ])
            ->assertCreated()
            ->assertJsonPath('data.attendance.employee_id', $employee->id)
            ->assertJsonPath('data.attendance.source', 'MANUAL');

        $this->assertDatabaseHas('work_records', [
            'record_type' => WorkRecord::TYPE_ATTENDANCE,
            'employee_id' => $employee->id,
            'source' => 'MANUAL',
        ]);
    }

    public function test_admin_can_import_attendance_batch(): void
    {
        $admin = $this->makeAdmin();
        $emp1 = $this->makeEmployee(['email' => 'att-imp1@test.local', 'employee_code' => 'IMP01']);
        $emp2 = $this->makeEmployee(['email' => 'att-imp2@test.local', 'employee_code' => 'IMP02']);

        Sanctum::actingAs($admin);

        $this->postJson('/api/attendance/import', [
            'rows' => [
                [
                    'employee_id' => $emp1->id,
                    'work_date' => '2026-07-02',
                    'check_in_at' => '2026-07-02 08:00:00',
                    'check_out_at' => '2026-07-02 16:00:00',
                ],
                [
                    'employee_id' => $emp2->id,
                    'work_date' => '2026-07-02',
                    'check_in_at' => '2026-07-02 09:00:00',
                    'check_out_at' => '2026-07-02 17:00:00',
                ],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.imported_count', 2)
            ->assertJsonPath('data.error_count', 0);
    }

    public function test_duplicate_attendance_is_rejected(): void
    {
        $admin = $this->makeAdmin();
        $employee = $this->makeEmployee();

        Sanctum::actingAs($admin);

        $this->postJson('/api/attendance/manual', [
            'employee_id' => $employee->id,
            'work_date' => '2026-07-05',
            'check_in_at' => '2026-07-05 08:00:00',
            'check_out_at' => '2026-07-05 12:00:00',
        ])->assertCreated();

        $this->postJson('/api/attendance/manual', [
            'employee_id' => $employee->id,
            'work_date' => '2026-07-05',
            'check_in_at' => '2026-07-05 13:00:00',
            'check_out_at' => '2026-07-05 17:00:00',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error_code', 'ATTENDANCE_DUPLICATE');
    }

    public function test_employee_can_view_own_attendance(): void
    {
        $admin = $this->makeAdmin();
        $employee = $this->makeEmployee();

        WorkRecord::query()->create([
            'record_type' => WorkRecord::TYPE_ATTENDANCE,
            'employee_id' => $employee->id,
            'work_date' => '2026-07-03',
            'record_status' => 'PRESENT',
            'worked_minutes' => 240,
            'source' => 'TEST',
            'meta_json' => [],
            'created_by' => $admin->id,
        ]);

        Sanctum::actingAs($employee);

        $this->getJson('/api/me/attendance')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1);
    }

    private function makeAdmin(array $attr = []): User
    {
        return User::factory()->create(array_merge([
            'role' => User::ROLE_ADMIN,
            'email' => 'att-admin@test.local',
            'employee_code' => 'ADM-ATT',
        ], $attr));
    }

    private function makeEmployee(array $attr = []): User
    {
        return User::factory()->create(array_merge([
            'role' => User::ROLE_EMPLOYEE,
        ], $attr));
    }
}
