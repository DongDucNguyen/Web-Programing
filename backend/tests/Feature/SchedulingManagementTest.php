<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\WorkRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SchedulingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_schedule_period_and_generated_slots(): void
    {
        $admin = $this->makeAdmin();
        $morningTemplate = $this->makeTemplate($admin, [
            'shift_name' => 'Morning Shift',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'break_minutes' => 15,
        ]);
        $afternoonTemplate = $this->makeTemplate($admin, [
            'shift_name' => 'Afternoon Shift',
            'start_time' => '13:00:00',
            'end_time' => '17:00:00',
            'break_minutes' => 15,
        ]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/schedule-periods', [
            'week_start_date' => '2026-05-25',
            'slots' => [
                [
                    'template_id' => $morningTemplate->id,
                    'work_date' => '2026-05-25',
                    'required_headcount' => 2,
                ],
                [
                    'template_id' => $afternoonTemplate->id,
                    'work_date' => '2026-05-26',
                    'required_headcount' => 1,
                ],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.period.record_type', WorkRecord::TYPE_SCHEDULE_PERIOD)
            ->assertJsonPath('data.period.record_status', WorkRecord::STATUS_DRAFT)
            ->assertJsonCount(2, 'data.slots');

        $this->assertDatabaseHas('work_records', [
            'record_type' => WorkRecord::TYPE_SCHEDULE_PERIOD,
            'week_start_date' => '2026-05-25',
            'week_end_date' => '2026-05-31',
            'record_status' => WorkRecord::STATUS_DRAFT,
        ]);
        $this->assertDatabaseHas('work_records', [
            'record_type' => WorkRecord::TYPE_SHIFT_SLOT,
            'work_date' => '2026-05-25',
            'shift_name' => 'Morning Shift',
            'required_headcount' => 2,
        ]);

        $this->getJson('/api/schedule-periods')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pagination.total', 1);
    }

    public function test_employee_can_register_for_open_slot(): void
    {
        $admin = $this->makeAdmin();
        $employee = $this->makeEmployee();
        $period = $this->makePeriod($admin, [
            'record_status' => WorkRecord::STATUS_REGISTRATION_OPEN,
            'meta_json' => [
                'registration_open_at' => now()->subHour()->toIso8601String(),
                'registration_close_at' => now()->addHour()->toIso8601String(),
            ],
        ]);
        $slot = $this->makeSlot($period, $admin, [
            'shift_name' => 'Morning Shift',
            'work_date' => '2026-05-25',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);

        Sanctum::actingAs($employee);

        $this->postJson('/api/schedule-slots/'.$slot->id.'/register', [
            'preference_level' => 5,
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.registration.record_type', WorkRecord::TYPE_REGISTRATION)
            ->assertJsonPath('data.registration.record_status', WorkRecord::STATUS_PENDING);

        $this->assertDatabaseHas('work_records', [
            'record_type' => WorkRecord::TYPE_REGISTRATION,
            'parent_id' => $slot->id,
            'employee_id' => $employee->id,
            'record_status' => WorkRecord::STATUS_PENDING,
        ]);
    }

    public function test_employee_cannot_register_for_slot_that_conflicts_with_leave(): void
    {
        $admin = $this->makeAdmin();
        $employee = $this->makeEmployee();
        $period = $this->makePeriod($admin, [
            'record_status' => WorkRecord::STATUS_REGISTRATION_OPEN,
            'meta_json' => [
                'registration_open_at' => now()->subHour()->toIso8601String(),
                'registration_close_at' => now()->addHour()->toIso8601String(),
            ],
        ]);
        $slot = $this->makeSlot($period, $admin, [
            'work_date' => '2026-05-25',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);

        LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type' => LeaveRequest::TYPE_ANNUAL,
            'start_date' => '2026-05-25',
            'end_date' => '2026-05-25',
            'reason' => 'Personal leave',
            'status' => LeaveRequest::STATUS_APPROVED,
        ]);

        Sanctum::actingAs($employee);

        $this->postJson('/api/schedule-slots/'.$slot->id.'/register', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'LEAVE_CONFLICT');
    }

    public function test_employee_cannot_register_for_overlapping_slots(): void
    {
        $admin = $this->makeAdmin();
        $employee = $this->makeEmployee();
        $period = $this->makePeriod($admin, [
            'record_status' => WorkRecord::STATUS_REGISTRATION_OPEN,
            'meta_json' => [
                'registration_open_at' => now()->subHour()->toIso8601String(),
                'registration_close_at' => now()->addHour()->toIso8601String(),
            ],
        ]);
        $firstSlot = $this->makeSlot($period, $admin, [
            'shift_name' => 'Morning Shift',
            'work_date' => '2026-05-25',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);
        $secondSlot = $this->makeSlot($period, $admin, [
            'shift_name' => 'Overlap Shift',
            'work_date' => '2026-05-25',
            'start_time' => '11:00:00',
            'end_time' => '15:00:00',
        ]);

        Sanctum::actingAs($employee);

        $this->postJson('/api/schedule-slots/'.$firstSlot->id.'/register', [])
            ->assertCreated();

        $this->postJson('/api/schedule-slots/'.$secondSlot->id.'/register', [])
            ->assertUnprocessable()
            ->assertJsonPath('error_code', 'SCHEDULE_CONFLICT');
    }

    public function test_admin_can_assign_and_publish_schedule(): void
    {
        $admin = $this->makeAdmin();
        $employee = $this->makeEmployee();
        $backupEmployee = $this->makeEmployee([
            'email' => 'backup@workforce.local',
            'employee_code' => 'EMP888',
            'full_name' => 'Backup Employee',
        ]);
        $period = $this->makePeriod($admin, [
            'record_status' => WorkRecord::STATUS_REVIEWING,
        ]);
        $slot = $this->makeSlot($period, $admin, [
            'required_headcount' => 1,
            'record_status' => WorkRecord::STATUS_UNDERSTAFFED,
        ]);

        $this->makeRegistration($slot, $employee, $admin, [
            'record_status' => WorkRecord::STATUS_PENDING,
        ]);
        $backupRegistration = $this->makeRegistration($slot, $backupEmployee, $admin, [
            'record_status' => WorkRecord::STATUS_PENDING,
        ]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/schedule-slots/'.$slot->id.'/assign', [
            'employee_id' => $employee->id,
        ])
            ->assertCreated()
            ->assertJsonPath('data.slot.record_status', WorkRecord::STATUS_FILLED)
            ->assertJsonCount(1, 'data.assignments');

        $this->postJson('/api/schedule-periods/'.$period->id.'/publish')
            ->assertOk()
            ->assertJsonPath('data.period.record_status', WorkRecord::STATUS_PUBLISHED);

        $this->assertDatabaseHas('work_records', [
            'record_type' => WorkRecord::TYPE_ASSIGNMENT,
            'parent_id' => $slot->id,
            'employee_id' => $employee->id,
            'record_status' => WorkRecord::STATUS_ASSIGNED,
        ]);
        $this->assertDatabaseHas('work_records', [
            'id' => $backupRegistration->id,
            'record_status' => WorkRecord::STATUS_REJECTED,
        ]);
    }

    public function test_admin_cannot_assign_when_weekly_hour_limit_would_be_exceeded(): void
    {
        config()->set('scheduling.max_weekly_minutes', 6 * 60);

        $admin = $this->makeAdmin();
        $employee = $this->makeEmployee();
        $period = $this->makePeriod($admin, [
            'record_status' => WorkRecord::STATUS_REVIEWING,
            'week_start_date' => '2026-05-25',
            'week_end_date' => '2026-05-31',
        ]);
        $existingSlot = $this->makeSlot($period, $admin, [
            'shift_name' => 'Morning Shift',
            'work_date' => '2026-05-25',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'break_minutes' => 0,
            'required_headcount' => 1,
        ]);
        $targetSlot = $this->makeSlot($period, $admin, [
            'shift_name' => 'Afternoon Shift',
            'work_date' => '2026-05-26',
            'start_time' => '13:00:00',
            'end_time' => '17:00:00',
            'break_minutes' => 0,
            'required_headcount' => 1,
        ]);

        $this->makeAssignment($existingSlot, $employee, $admin);

        Sanctum::actingAs($admin);

        $this->postJson('/api/schedule-slots/'.$targetSlot->id.'/assign', [
            'employee_id' => $employee->id,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error_code', 'WEEKLY_HOURS_EXCEEDED');
    }

    private function makeAdmin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => User::ROLE_ADMIN,
            'employee_code' => 'ADM001',
            'email' => 'admin-schedule@workforce.local',
            'full_name' => 'Schedule Admin',
        ], $attributes));
    }

    private function makeEmployee(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => User::ROLE_EMPLOYEE,
        ], $attributes));
    }

    private function makeTemplate(User $admin, array $attributes = []): WorkRecord
    {
        return WorkRecord::factory()->shiftTemplate()->create(array_merge([
            'created_by' => $admin->id,
        ], $attributes));
    }

    private function makePeriod(User $admin, array $attributes = []): WorkRecord
    {
        return WorkRecord::query()->create(array_merge([
            'record_type' => WorkRecord::TYPE_SCHEDULE_PERIOD,
            'week_start_date' => '2026-05-25',
            'week_end_date' => '2026-05-31',
            'record_status' => WorkRecord::STATUS_DRAFT,
            'source' => 'TEST',
            'meta_json' => [],
            'created_by' => $admin->id,
        ], $attributes));
    }

    private function makeSlot(WorkRecord $period, User $admin, array $attributes = []): WorkRecord
    {
        return WorkRecord::query()->create(array_merge([
            'parent_id' => $period->id,
            'record_type' => WorkRecord::TYPE_SHIFT_SLOT,
            'work_date' => '2026-05-25',
            'shift_name' => 'Shift Slot',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'break_minutes' => 15,
            'required_headcount' => 1,
            'record_status' => WorkRecord::STATUS_OPEN,
            'is_night_shift' => false,
            'source' => 'TEST',
            'meta_json' => [],
            'created_by' => $admin->id,
        ], $attributes));
    }

    private function makeRegistration(WorkRecord $slot, User $employee, User $admin, array $attributes = []): WorkRecord
    {
        return WorkRecord::query()->create(array_merge([
            'parent_id' => $slot->id,
            'record_type' => WorkRecord::TYPE_REGISTRATION,
            'employee_id' => $employee->id,
            'work_date' => $slot->work_date,
            'record_status' => WorkRecord::STATUS_PENDING,
            'source' => 'TEST',
            'meta_json' => [],
            'created_by' => $admin->id,
        ], $attributes));
    }

    private function makeAssignment(WorkRecord $slot, User $employee, User $admin, array $attributes = []): WorkRecord
    {
        return WorkRecord::query()->create(array_merge([
            'parent_id' => $slot->id,
            'record_type' => WorkRecord::TYPE_ASSIGNMENT,
            'employee_id' => $employee->id,
            'work_date' => $slot->work_date,
            'record_status' => WorkRecord::STATUS_ASSIGNED,
            'source' => 'TEST',
            'meta_json' => [
                'assigned_at' => now()->toIso8601String(),
            ],
            'created_by' => $admin->id,
        ], $attributes));
    }
}
