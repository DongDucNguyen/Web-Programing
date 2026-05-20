<?php

namespace Tests\Feature;

use App\Models\SystemRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_creates_ticket_and_admin_resolves(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'email' => 'tk-admin@t.local', 'employee_code' => 'ADM-TK']);
        $emp = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        Sanctum::actingAs($emp);
        $res = $this->postJson('/api/tickets', ['title' => 'Lỗi chấm công', 'description' => 'Ngày 5 không ghi nhận check-in']);
        $res->assertCreated();
        $ticketId = $res->json('data.ticket.id');

        $this->getJson('/api/tickets')->assertOk()->assertJsonPath('data.pagination.total', 1);
        $this->getJson("/api/tickets/{$ticketId}")->assertOk();

        Sanctum::actingAs($admin);
        $this->patchJson("/api/tickets/{$ticketId}/status", ['status' => 'IN_PROGRESS'])->assertOk();
        $this->patchJson("/api/tickets/{$ticketId}/resolve", ['resolution' => 'Đã bổ sung dữ liệu chấm công'])->assertOk();
        $this->assertDatabaseHas('system_records', ['id' => $ticketId, 'status' => 'RESOLVED']);
    }

    public function test_employee_cannot_view_others_tickets(): void
    {
        $emp1 = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'email' => 'tk-e1@t.local', 'employee_code' => 'TKE1']);
        $emp2 = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'email' => 'tk-e2@t.local', 'employee_code' => 'TKE2']);

        SystemRecord::query()->create(['record_type' => 'TICKET', 'employee_id' => $emp1->id, 'actor_user_id' => $emp1->id, 'status' => 'OPEN', 'title' => 'Private', 'action' => 'ticket.created']);

        Sanctum::actingAs($emp2);
        $this->getJson('/api/tickets')->assertOk()->assertJsonPath('data.pagination.total', 0);
    }

    public function test_invalid_ticket_transition_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'email' => 'tk-admin2@t.local', 'employee_code' => 'ADM-TK2']);
        $emp = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $ticket = SystemRecord::query()->create(['record_type' => 'TICKET', 'employee_id' => $emp->id, 'actor_user_id' => $emp->id, 'status' => 'CLOSED', 'title' => 'Closed', 'action' => 'ticket.created']);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'IN_PROGRESS'])->assertUnprocessable()->assertJsonPath('error_code', 'INVALID_TICKET_TRANSITION');
    }

    public function test_audit_log_listing_admin_only(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'email' => 'tk-admin3@t.local', 'employee_code' => 'ADM-TK3']);
        $emp = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        Sanctum::actingAs($admin);
        $this->getJson('/api/audit-logs')->assertOk();

        Sanctum::actingAs($emp);
        $this->getJson('/api/audit-logs')->assertForbidden();
    }
}
