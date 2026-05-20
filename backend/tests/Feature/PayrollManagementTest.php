<?php

namespace Tests\Feature;

use App\Models\PayrollRecord;
use App\Models\User;
use App\Models\WorkRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PayrollManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_calculate_payroll(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'email' => 'pay-admin@t.local', 'employee_code' => 'ADM-P1']);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'base_salary' => 10000000, 'hourly_rate' => 50000]);

        WorkRecord::query()->create([
            'record_type' => WorkRecord::TYPE_ATTENDANCE, 'employee_id' => $employee->id,
            'work_date' => '2026-07-01', 'record_status' => 'PRESENT', 'worked_minutes' => 480,
            'overtime_minutes' => 60, 'late_minutes' => 0, 'is_night_shift' => false,
            'source' => 'TEST', 'meta_json' => [], 'created_by' => $admin->id,
        ]);

        Sanctum::actingAs($admin);

        $res = $this->postJson('/api/payroll-periods', ['name' => 'July', 'period_start' => '2026-07-01', 'period_end' => '2026-07-31']);
        $res->assertCreated();
        $pid = $res->json('data.payroll_period.id');

        $this->postJson("/api/payroll-periods/{$pid}/calculate")->assertOk()->assertJsonPath('data.payroll_period.status', 'CALCULATED');
        $this->assertDatabaseHas('payroll_records', ['parent_id' => $pid, 'record_type' => 'ITEM', 'employee_id' => $employee->id]);

        $this->postJson("/api/payroll-periods/{$pid}/publish")->assertOk()->assertJsonPath('data.payroll_period.status', 'PUBLISHED');

        Sanctum::actingAs($employee);
        $this->getJson('/api/me/payroll')->assertOk()->assertJsonPath('data.pagination.total', 1);
    }

    public function test_payroll_adjustment_requires_reason(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'email' => 'pay-admin2@t.local', 'employee_code' => 'ADM-P2']);
        $emp = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $period = PayrollRecord::query()->create(['record_type' => 'PERIOD', 'name' => 'T', 'period_start' => '2026-07-01', 'period_end' => '2026-07-31', 'status' => 'CALCULATED', 'created_by' => $admin->id]);
        $item = PayrollRecord::query()->create(['parent_id' => $period->id, 'record_type' => 'ITEM', 'employee_id' => $emp->id, 'name' => 'P', 'period_start' => '2026-07-01', 'period_end' => '2026-07-31', 'status' => 'READY', 'base_amount' => 10000000, 'final_amount' => 10000000, 'created_by' => $admin->id]);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/payroll-items/{$item->id}", ['base_amount' => 12000000])->assertUnprocessable();
        $this->patchJson("/api/payroll-items/{$item->id}", ['base_amount' => 12000000, 'reason' => 'Salary review adjustment'])->assertOk();
    }
}
