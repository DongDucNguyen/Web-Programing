<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\PayrollRecord;
use App\Models\SystemRecord;
use App\Models\User;
use App\Models\WorkRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * End-to-end integration test covering the full HR workflow:
 * Scheduling → Leave → Attendance → Payroll → Tickets → Audit
 */
class IntegrationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'email' => 'int-admin@workforce.local',
            'employee_code' => 'ADM-INT',
            'full_name' => 'Integration Admin',
            'base_salary' => 20000000,
            'hourly_rate' => 0,
        ]);

        $this->employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'email' => 'int-emp@workforce.local',
            'employee_code' => 'EMP-INT',
            'full_name' => 'Integration Employee',
            'base_salary' => 10000000,
            'hourly_rate' => 50000,
        ]);
    }

    public function test_full_workflow_schedule_to_payroll(): void
    {
        Sanctum::actingAs($this->admin);

        $template = WorkRecord::query()->create([
            'record_type'   => WorkRecord::TYPE_SHIFT_TEMPLATE,
            'shift_name'    => 'Morning Shift',
            'start_time'    => '08:00:00',
            'end_time'      => '12:00:00',
            'break_minutes' => 15,
            'record_status' => WorkRecord::STATUS_DRAFT,
            'created_by'    => $this->admin->id,
        ]);

        // Step 1: Admin creates schedule period
        $periodResponse = $this->postJson('/api/schedule-periods', [
            'week_start_date' => '2026-07-06',
            'week_end_date' => '2026-07-12',
            'slots' => [
                [
                    'template_id' => $template->id,
                    'work_date' => '2026-07-07',
                    'required_headcount' => 2,
                ]
            ],
        ]);
        $periodResponse->assertCreated();
        $periodId = $periodResponse->json('data.period.id');
        $slotId = $periodResponse->json('data.slots.0.id');
        $this->assertNotNull($periodId);

        // Step 1b: Admin opens registration
        $this->postJson("/api/schedule-periods/{$periodId}/open-registration", [
            'registration_close_at' => now()->addDays(7)->toDateTimeString(),
        ])->assertOk();

        // Step 2: Employee registers for a shift
        Sanctum::actingAs($this->employee);

        $this->postJson("/api/schedule-slots/{$slotId}/register")
            ->assertCreated();

        // Step 3: Admin closes registration → moves period to REVIEWING
        Sanctum::actingAs($this->admin);

        $this->postJson("/api/schedule-periods/{$periodId}/close-registration")
            ->assertOk();

        // Step 4: Admin assigns employee (requires REVIEWING status)
        $this->postJson("/api/schedule-slots/{$slotId}/assign", [
            'employee_id' => $this->employee->id,
        ])->assertCreated();

        // Step 4: Employee submits leave for another day
        Sanctum::actingAs($this->employee);

        $leaveResponse = $this->postJson('/api/leave-requests', [
            'leave_type' => LeaveRequest::TYPE_ANNUAL,
            'start_date' => '2026-07-08',
            'end_date' => '2026-07-08',
            'reason' => 'Personal day off',
        ]);
        $leaveResponse->assertCreated();
        $leaveId = $leaveResponse->json('data.leave_request.id');

        // Step 5: Admin approves leave
        Sanctum::actingAs($this->admin);

        $this->postJson("/api/leave-requests/{$leaveId}/approve")
            ->assertOk()
            ->assertJsonPath('data.leave_request.status', LeaveRequest::STATUS_APPROVED);

        // Step 6: Admin imports attendance
        $this->postJson('/api/attendance/manual', [
            'employee_id' => $this->employee->id,
            'work_date' => '2026-07-07',
            'check_in_at' => '2026-07-07 08:05:00',
            'check_out_at' => '2026-07-07 12:10:00',
        ])->assertCreated();

        // Verify attendance was calculated
        $this->assertDatabaseHas('work_records', [
            'record_type' => WorkRecord::TYPE_ATTENDANCE,
            'employee_id' => $this->employee->id,
            'work_date' => '2026-07-07',
        ]);

        // Step 7: Admin creates payroll period and calculates
        $payrollResponse = $this->postJson('/api/payroll-periods', [
            'name' => 'July 2026 Week 2',
            'period_start' => '2026-07-06',
            'period_end' => '2026-07-12',
        ]);
        $payrollResponse->assertCreated();
        $payrollPeriodId = $payrollResponse->json('data.payroll_period.id');

        $this->postJson("/api/payroll-periods/{$payrollPeriodId}/calculate")
            ->assertOk()
            ->assertJsonPath('data.payroll_period.status', PayrollRecord::STATUS_CALCULATED);

        // Verify payroll items created
        $this->assertDatabaseHas('payroll_records', [
            'parent_id' => $payrollPeriodId,
            'record_type' => PayrollRecord::TYPE_ITEM,
            'employee_id' => $this->employee->id,
        ]);

        // Step 8: Publish payroll
        $this->postJson("/api/payroll-periods/{$payrollPeriodId}/publish")
            ->assertOk()
            ->assertJsonPath('data.payroll_period.status', PayrollRecord::STATUS_PUBLISHED);

        // Step 9: Employee views payslip
        Sanctum::actingAs($this->employee);

        $this->getJson('/api/me/payroll')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1);

        // Step 10: Verify audit logs exist
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/audit-logs')
            ->assertOk()
            ->assertJsonFragment(['success' => true]);

        $auditCount = SystemRecord::query()->where('record_type', 'AUDIT')->count();
        $this->assertGreaterThan(0, $auditCount, 'Audit log entries should exist');
    }

    public function test_ticket_blocks_payroll_publish(): void
    {
        Sanctum::actingAs($this->admin);

        // Create and calculate payroll
        $payrollResponse = $this->postJson('/api/payroll-periods', [
            'name' => 'Test Ticket Block',
            'period_start' => '2026-08-01',
            'period_end' => '2026-08-15',
        ]);
        $payrollPeriodId = $payrollResponse->json('data.payroll_period.id');

        $this->postJson("/api/payroll-periods/{$payrollPeriodId}/calculate")->assertOk();

        // Employee creates a ticket for this payroll period
        Sanctum::actingAs($this->employee);

        $this->postJson('/api/tickets', [
            'title' => 'Lương tháng 8 bị sai',
            'description' => 'Giờ tăng ca không được tính đúng',
            'related_entity_type' => 'payroll_records',
            'related_entity_id' => $payrollPeriodId,
        ])->assertCreated();

        // Admin tries to publish – should be blocked
        Sanctum::actingAs($this->admin);

        $this->postJson("/api/payroll-periods/{$payrollPeriodId}/publish")
            ->assertUnprocessable()
            ->assertJsonPath('error_code', 'PAYROLL_BLOCKED_BY_TICKETS');
    }

    public function test_ticket_lifecycle(): void
    {
        Sanctum::actingAs($this->employee);

        // Employee creates ticket
        $ticketResponse = $this->postJson('/api/tickets', [
            'title' => 'Chấm công ngày 5 bị thiếu',
            'description' => 'Tôi đã check-in nhưng hệ thống không ghi nhận',
        ]);
        $ticketResponse->assertCreated();
        $ticketId = $ticketResponse->json('data.ticket.id');

        // Employee views their tickets
        $this->getJson('/api/tickets')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1);

        // Admin changes status to IN_PROGRESS
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/tickets/{$ticketId}/status", [
            'status' => 'IN_PROGRESS',
        ])->assertOk();

        // Admin resolves ticket
        $this->patchJson("/api/tickets/{$ticketId}/resolve", [
            'resolution' => 'Đã kiểm tra và bổ sung dữ liệu chấm công.',
        ])->assertOk();

        $this->assertDatabaseHas('system_records', [
            'id' => $ticketId,
            'status' => 'RESOLVED',
        ]);
    }

    public function test_attendance_adjustment_requires_reason(): void
    {
        Sanctum::actingAs($this->admin);

        // Create attendance record
        $this->postJson('/api/attendance/manual', [
            'employee_id' => $this->employee->id,
            'work_date' => '2026-07-10',
            'check_in_at' => '2026-07-10 08:00:00',
            'check_out_at' => '2026-07-10 12:00:00',
        ])->assertCreated();

        $attendanceId = WorkRecord::query()
            ->attendance()
            ->where('employee_id', $this->employee->id)
            ->where('work_date', '2026-07-10')
            ->value('id');

        // Adjust without reason should fail
        $this->patchJson("/api/attendance/{$attendanceId}", [
            'check_out_at' => '2026-07-10 13:00:00',
        ])->assertUnprocessable();

        // Adjust with reason should succeed
        $this->patchJson("/api/attendance/{$attendanceId}", [
            'check_out_at' => '2026-07-10 13:00:00',
            'reason' => 'Employee forgot to check out, corrected by supervisor',
        ])->assertOk();

        // Audit log should exist
        $this->assertDatabaseHas('system_records', [
            'record_type' => 'AUDIT',
            'action' => 'attendance.adjusted',
        ]);
    }

    public function test_employee_cannot_access_admin_endpoints(): void
    {
        Sanctum::actingAs($this->employee);

        $this->postJson('/api/attendance/manual', [
            'employee_id' => $this->employee->id,
            'work_date' => '2026-07-15',
            'check_in_at' => '2026-07-15 08:00:00',
            'check_out_at' => '2026-07-15 12:00:00',
        ])->assertForbidden();

        $this->postJson('/api/payroll-periods', [
            'name' => 'Unauthorized',
            'period_start' => '2026-08-01',
            'period_end' => '2026-08-15',
        ])->assertForbidden();

        $this->getJson('/api/audit-logs')
            ->assertForbidden();
    }
}
