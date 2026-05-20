<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\WorkRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LeaveManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_create_and_list_own_leave_requests(): void
    {
        $employee = $this->makeEmployee([
            'email' => 'leave-employee@workforce.local',
            'employee_code' => 'EMP701',
        ]);

        Sanctum::actingAs($employee);

        $this->postJson('/api/leave-requests', [
            'leave_type' => LeaveRequest::TYPE_ANNUAL,
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-02',
            'reason' => 'Family event',
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.leave_request.employee_id', $employee->id)
            ->assertJsonPath('data.leave_request.status', LeaveRequest::STATUS_PENDING);

        $this->getJson('/api/leave-requests')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.employee_id', $employee->id);

        $this->assertDatabaseHas('system_records', [
            'record_type' => 'AUDIT',
            'action' => 'leave_requests.created',
            'actor_user_id' => $employee->id,
        ]);
    }

    public function test_admin_can_create_leave_request_for_employee(): void
    {
        $admin = $this->makeAdmin();
        $employee = $this->makeEmployee([
            'email' => 'leave-target@workforce.local',
            'employee_code' => 'EMP702',
        ]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/leave-requests', [
            'employee_id' => $employee->id,
            'leave_type' => LeaveRequest::TYPE_SICK,
            'start_date' => '2026-06-03',
            'end_date' => '2026-06-03',
            'reason' => 'Created by admin on behalf of employee',
        ])
            ->assertCreated()
            ->assertJsonPath('data.leave_request.employee_id', $employee->id)
            ->assertJsonPath('data.leave_request.status', LeaveRequest::STATUS_PENDING);
    }

    public function test_employee_cannot_create_overlapping_leave_requests(): void
    {
        $employee = $this->makeEmployee();

        LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type' => LeaveRequest::TYPE_ANNUAL,
            'start_date' => '2026-06-10',
            'end_date' => '2026-06-11',
            'reason' => 'Existing leave',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        Sanctum::actingAs($employee);

        $this->postJson('/api/leave-requests', [
            'leave_type' => LeaveRequest::TYPE_OTHER,
            'start_date' => '2026-06-11',
            'end_date' => '2026-06-12',
            'reason' => 'Overlap attempt',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error_code', 'LEAVE_REQUEST_OVERLAP');
    }

    public function test_employee_can_update_and_cancel_pending_leave_request_only(): void
    {
        $employee = $this->makeEmployee();
        $leaveRequest = LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type' => LeaveRequest::TYPE_ANNUAL,
            'start_date' => '2026-06-15',
            'end_date' => '2026-06-15',
            'reason' => 'Initial reason',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        Sanctum::actingAs($employee);

        $this->patchJson('/api/leave-requests/'.$leaveRequest->id, [
            'end_date' => '2026-06-16',
            'reason' => 'Updated reason',
        ])
            ->assertOk()
            ->assertJsonPath('data.leave_request.end_date', '2026-06-16')
            ->assertJsonPath('data.leave_request.reason', 'Updated reason');

        $this->postJson('/api/leave-requests/'.$leaveRequest->id.'/cancel', [
            'reason' => 'Plan changed',
        ])
            ->assertOk()
            ->assertJsonPath('data.leave_request.status', LeaveRequest::STATUS_CANCELLED);

        $lockedRequest = LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type' => LeaveRequest::TYPE_SICK,
            'start_date' => '2026-06-20',
            'end_date' => '2026-06-20',
            'reason' => 'Approved leave',
            'status' => LeaveRequest::STATUS_APPROVED,
        ]);

        $this->patchJson('/api/leave-requests/'.$lockedRequest->id, [
            'reason' => 'Should fail',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error_code', 'LEAVE_REQUEST_NOT_PENDING');
    }

    public function test_admin_must_provide_reason_to_reject_leave_request(): void
    {
        $admin = $this->makeAdmin();
        $employee = $this->makeEmployee();
        $leaveRequest = LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type' => LeaveRequest::TYPE_ANNUAL,
            'start_date' => '2026-06-25',
            'end_date' => '2026-06-25',
            'reason' => 'Need one day off',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/leave-requests/'.$leaveRequest->id.'/reject', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_admin_can_reject_pending_leave_request(): void
    {
        $admin = $this->makeAdmin([
            'email' => 'reject-admin@workforce.local',
            'employee_code' => 'ADM701',
        ]);
        $employee = $this->makeEmployee([
            'email' => 'reject-employee@workforce.local',
            'employee_code' => 'EMP704',
        ]);
        $leaveRequest = LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type' => LeaveRequest::TYPE_OTHER,
            'start_date' => '2026-06-26',
            'end_date' => '2026-06-27',
            'reason' => 'Pending approval',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/leave-requests/'.$leaveRequest->id.'/reject', [
            'reason' => 'Insufficient staffing for the requested days.',
        ])
            ->assertOk()
            ->assertJsonPath('data.leave_request.status', LeaveRequest::STATUS_REJECTED)
            ->assertJsonPath('data.leave_request.rejection_reason', 'Insufficient staffing for the requested days.');

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => LeaveRequest::STATUS_REJECTED,
            'reviewed_by' => $admin->id,
            'rejection_reason' => 'Insufficient staffing for the requested days.',
        ]);
        $this->assertDatabaseHas('system_records', [
            'record_type' => 'AUDIT',
            'action' => 'leave_requests.rejected',
            'actor_user_id' => $admin->id,
            'related_entity_id' => $leaveRequest->id,
        ]);
    }

    public function test_admin_can_approve_leave_and_auto_remove_conflicting_assignments(): void
    {
        $admin = $this->makeAdmin();
        $employee = $this->makeEmployee([
            'email' => 'leave-impact@workforce.local',
            'employee_code' => 'EMP703',
        ]);
        $period = $this->makePeriod($admin, [
            'record_status' => WorkRecord::STATUS_PUBLISHED,
        ]);
        $slot = $this->makeSlot($period, $admin, [
            'work_date' => '2026-06-30',
            'required_headcount' => 1,
            'record_status' => WorkRecord::STATUS_FILLED,
        ]);
        $assignment = $this->makeAssignment($slot, $employee, $admin);
        $leaveRequest = LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type' => LeaveRequest::TYPE_ANNUAL,
            'start_date' => '2026-06-30',
            'end_date' => '2026-06-30',
            'reason' => 'Travel leave',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/leave-requests/'.$leaveRequest->id.'/approve')
            ->assertOk()
            ->assertJsonPath('data.leave_request.status', LeaveRequest::STATUS_APPROVED)
            ->assertJsonCount(1, 'data.removed_assignments')
            ->assertJsonPath('data.updated_slots.0.record_status', WorkRecord::STATUS_UNDERSTAFFED);

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => LeaveRequest::STATUS_APPROVED,
            'reviewed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('work_records', [
            'id' => $assignment->id,
            'record_status' => WorkRecord::STATUS_REMOVED,
        ]);

        $assignmentMeta = WorkRecord::query()->findOrFail($assignment->id)->meta_json;

        $this->assertSame(
            'AUTO_REMOVED_DUE_TO_APPROVED_LEAVE',
            $assignmentMeta['removal_reason'] ?? null,
        );
        $this->assertSame($leaveRequest->id, $assignmentMeta['leave_request_id'] ?? null);

        $this->assertDatabaseHas('work_records', [
            'id' => $slot->id,
            'record_status' => WorkRecord::STATUS_UNDERSTAFFED,
        ]);
        $this->assertDatabaseHas('system_records', [
            'record_type' => 'AUDIT',
            'action' => 'leave_requests.approved',
            'actor_user_id' => $admin->id,
            'related_entity_id' => $leaveRequest->id,
        ]);
        $this->assertDatabaseHas('system_records', [
            'record_type' => 'AUDIT',
            'action' => 'leave_requests.assignment_auto_removed',
            'actor_user_id' => $admin->id,
            'related_entity_id' => $assignment->id,
        ]);
    }

    private function makeAdmin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => User::ROLE_ADMIN,
            'employee_code' => 'ADM700',
            'email' => 'leave-admin@workforce.local',
            'full_name' => 'Leave Admin',
        ], $attributes));
    }

    private function makeEmployee(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => User::ROLE_EMPLOYEE,
        ], $attributes));
    }

    private function makePeriod(User $admin, array $attributes = []): WorkRecord
    {
        return WorkRecord::query()->create(array_merge([
            'record_type' => WorkRecord::TYPE_SCHEDULE_PERIOD,
            'week_start_date' => '2026-06-29',
            'week_end_date' => '2026-07-05',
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
            'work_date' => '2026-06-30',
            'shift_name' => 'Morning Shift',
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
