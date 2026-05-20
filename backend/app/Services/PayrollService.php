<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\PayrollRecord;
use App\Models\SystemRecord;
use App\Models\User;
use App\Models\WorkRecord;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class PayrollService extends ActionService
{
    public function __construct(
        AuditService $auditService,
        AuthorizationService $authorizationService,
        private PayrollCalculationService $calculationService,
        private PayrollValidationService $validationService,
    ) {
        parent::__construct($auditService, $authorizationService);
    }

    /**
     * Create a new payroll period. Admin only.
     */
    public function createPeriod(?User $actor, array $attributes): PayrollRecord
    {
        $this->validationService->ensureAdmin($actor);
        $this->validationService->ensurePeriodDateRange(
            $attributes['period_start'],
            $attributes['period_end'],
        );

        return $this->transaction(function () use ($actor, $attributes): PayrollRecord {
            $period = PayrollRecord::query()->create([
                'record_type' => PayrollRecord::TYPE_PERIOD,
                'name' => trim((string) $attributes['name']),
                'period_start' => $attributes['period_start'],
                'period_end' => $attributes['period_end'],
                'status' => PayrollRecord::STATUS_DRAFT,
                'created_by' => $actor?->id,
            ]);

            $freshPeriod = $period->fresh(['creator']);

            $this->audit('payroll.period_created', [
                'actor' => $actor,
                'related_entity_type' => 'payroll_records',
                'related_entity_id' => $freshPeriod?->id,
                'title' => 'Payroll period created',
                'description' => "Payroll period '{$freshPeriod?->name}' created.",
                'new_values' => $freshPeriod ? $this->periodSnapshot($freshPeriod) : [],
                'model_name' => PayrollRecord::class,
            ]);

            return $freshPeriod;
        });
    }

    /**
     * List payroll periods with filters.
     */
    public function listPeriods(?User $actor, array $filters = []): LengthAwarePaginator
    {
        $this->validationService->ensureActorCanAccess($actor);

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $query = PayrollRecord::query()
            ->periods()
            ->with(['creator'])
            ->withCount('children')
            ->orderByDesc('period_start')
            ->orderByDesc('id');

        if ($status = $filters['status'] ?? null) {
            $query->where('status', Str::upper(trim($status)));
        }

        if ($search = trim((string) ($filters['q'] ?? ''))) {
            $query->where('name', 'like', '%'.$search.'%');
        }

        return $query->paginate($perPage);
    }

    /**
     * Delete a payroll period. Admin only. Cannot delete PUBLISHED periods.
     */
    public function deletePeriod(?User $actor, PayrollRecord $period): void
    {
        $this->validationService->ensureAdmin($actor);
        $this->validationService->ensureIsPeriod($period);

        if ($period->isPublished()) {
            throw new BusinessException('Cannot delete a published payroll period.', 'PERIOD_PUBLISHED');
        }

        $this->transaction(function () use ($actor, $period): void {
            // Delete related items
            PayrollRecord::query()
                ->items()
                ->where('parent_id', $period->id)
                ->delete();

            $periodSnapshot = $this->periodSnapshot($period);
            $periodId = $period->id;
            $period->delete();

            $this->audit('payroll.period_deleted', [
                'actor' => $actor,
                'related_entity_type' => 'payroll_records',
                'related_entity_id' => $periodId,
                'title' => 'Payroll period deleted',
                'description' => "Payroll period '{$periodSnapshot['name']}' deleted.",
                'old_values' => $periodSnapshot,
                'model_name' => PayrollRecord::class,
            ]);
        });
    }

    /**
     * Calculate payroll items for a given period. Admin only.
     */
    public function calculate(?User $actor, PayrollRecord $period): PayrollRecord
    {
        $this->validationService->ensureAdmin($actor);
        $this->validationService->ensureIsPeriod($period);
        $this->validationService->ensureDraftOrCalculated($period);

        return $this->transaction(function () use ($actor, $period): PayrollRecord {
            // Remove old items if re-calculating
            PayrollRecord::query()
                ->items()
                ->where('parent_id', $period->id)
                ->delete();

            $employees = User::query()
                ->where('status', User::STATUS_ACTIVE)
                ->get();

            $totalBase = 0;
            $totalOvertime = 0;
            $totalAllowance = 0;
            $totalDeduction = 0;
            $totalFinal = 0;

            foreach ($employees as $employee) {
                $item = $this->calculationService->calculateForEmployee(
                    employee: $employee,
                    periodStart: $period->period_start->toDateString(),
                    periodEnd: $period->period_end->toDateString(),
                );

                PayrollRecord::query()->create([
                    'parent_id' => $period->id,
                    'record_type' => PayrollRecord::TYPE_ITEM,
                    'employee_id' => $employee->id,
                    'name' => "Payslip - {$employee->full_name}",
                    'period_start' => $period->period_start,
                    'period_end' => $period->period_end,
                    'status' => PayrollRecord::STATUS_READY,
                    'base_amount' => $item['base_amount'],
                    'overtime_amount' => $item['overtime_amount'],
                    'allowance_amount' => $item['allowance_amount'],
                    'deduction_amount' => $item['deduction_amount'],
                    'final_amount' => $item['final_amount'],
                    'calculation_snapshot_json' => $item['snapshot'],
                    'created_by' => $actor?->id,
                ]);

                $totalBase += $item['base_amount'];
                $totalOvertime += $item['overtime_amount'];
                $totalAllowance += $item['allowance_amount'];
                $totalDeduction += $item['deduction_amount'];
                $totalFinal += $item['final_amount'];
            }

            $period->forceFill([
                'status' => PayrollRecord::STATUS_CALCULATED,
                'base_amount' => $totalBase,
                'overtime_amount' => $totalOvertime,
                'allowance_amount' => $totalAllowance,
                'deduction_amount' => $totalDeduction,
                'final_amount' => $totalFinal,
            ])->save();

            $freshPeriod = $period->fresh(['creator', 'children']);

            $this->audit('payroll.calculated', [
                'actor' => $actor,
                'related_entity_type' => 'payroll_records',
                'related_entity_id' => $freshPeriod?->id,
                'title' => 'Payroll calculated',
                'description' => "Calculated payroll for {$employees->count()} employees.",
                'new_values' => $freshPeriod ? $this->periodSnapshot($freshPeriod) : [],
                'model_name' => PayrollRecord::class,
            ]);

            return $freshPeriod;
        });
    }

    /**
     * Publish a payroll period. Admin only.
     * Cannot publish if there are open/in-progress tickets related to this period.
     */
    public function publish(?User $actor, PayrollRecord $period): PayrollRecord
    {
        $this->validationService->ensureAdmin($actor);
        $this->validationService->ensureIsPeriod($period);
        $this->validationService->ensureCanPublish($period);
        $this->validationService->ensureNoBlockingTickets($period);

        return $this->transaction(function () use ($actor, $period): PayrollRecord {
            $before = $this->periodSnapshot($period);

            $period->forceFill([
                'status' => PayrollRecord::STATUS_PUBLISHED,
                'published_at' => now(),
            ])->save();

            // Mark all items as PUBLISHED
            PayrollRecord::query()
                ->items()
                ->where('parent_id', $period->id)
                ->update(['status' => PayrollRecord::STATUS_PUBLISHED]);

            $freshPeriod = $period->fresh(['creator', 'children']);

            $this->audit('payroll.published', [
                'actor' => $actor,
                'related_entity_type' => 'payroll_records',
                'related_entity_id' => $freshPeriod?->id,
                'title' => 'Payroll published',
                'description' => "Payroll period '{$freshPeriod?->name}' published to employees.",
                'old_values' => $before,
                'new_values' => $freshPeriod ? $this->periodSnapshot($freshPeriod) : [],
                'model_name' => PayrollRecord::class,
            ]);

            return $freshPeriod;
        });
    }

    /**
     * Unpublish a payroll period. Admin only.
     * Reverts the status back to CALCULATED so it can be edited/re-calculated.
     */
    public function unpublish(?User $actor, PayrollRecord $period): PayrollRecord
    {
        $this->validationService->ensureAdmin($actor);
        $this->validationService->ensureIsPeriod($period);

        if (!$period->isPublished()) {
            throw new BusinessException('Only published payroll periods can be unpublished.', 'PERIOD_NOT_PUBLISHED');
        }

        return $this->transaction(function () use ($actor, $period): PayrollRecord {
            $before = $this->periodSnapshot($period);

            $period->forceFill([
                'status' => PayrollRecord::STATUS_CALCULATED,
                'published_at' => null,
            ])->save();

            // Mark all items as CALCULATED
            PayrollRecord::query()
                ->items()
                ->where('parent_id', $period->id)
                ->update(['status' => PayrollRecord::STATUS_CALCULATED]);

            $freshPeriod = $period->fresh(['creator', 'children']);

            $this->audit('payroll.unpublished', [
                'actor' => $actor,
                'related_entity_type' => 'payroll_records',
                'related_entity_id' => $freshPeriod?->id,
                'title' => 'Payroll unpublished',
                'description' => "Payroll period '{$freshPeriod?->name}' unpublished (reverted to CALCULATED).",
                'old_values' => $before,
                'new_values' => $freshPeriod ? $this->periodSnapshot($freshPeriod) : [],
                'model_name' => PayrollRecord::class,
            ]);

            return $freshPeriod;
        });
    }

    /**
     * List payroll items for a specific period.
     */
    public function listItems(?User $actor, PayrollRecord $period, array $filters = []): LengthAwarePaginator
    {
        $this->validationService->ensureActorCanAccess($actor);
        $this->validationService->ensureIsPeriod($period);

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $query = PayrollRecord::query()
            ->items()
            ->where('parent_id', $period->id)
            ->with(['employee'])
            ->orderBy('employee_id');

        if ($search = trim((string) ($filters['q'] ?? ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhereHas('employee', function ($employeeQuery) use ($search): void {
                        $employeeQuery
                            ->where('full_name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%')
                            ->orWhere('employee_code', 'like', '%'.$search.'%');
                    });
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Adjust a payroll item. Admin only, requires a reason.
     */
    public function adjustItem(?User $actor, PayrollRecord $item, array $attributes): PayrollRecord
    {
        $this->validationService->ensureAdmin($actor);
        $this->validationService->ensureIsItem($item);
        $this->validationService->ensureItemCanBeAdjusted($item);

        $reason = trim((string) ($attributes['reason'] ?? ''));
        if ($reason === '') {
            throw new BusinessException(
                'A reason is required when adjusting payroll items.',
                'ADJUSTMENT_REASON_REQUIRED',
            );
        }

        return $this->transaction(function () use ($actor, $item, $attributes, $reason): PayrollRecord {
            $before = $this->itemSnapshot($item);

            $item->fill(array_filter([
                'base_amount' => $attributes['base_amount'] ?? null,
                'overtime_amount' => $attributes['overtime_amount'] ?? null,
                'allowance_amount' => $attributes['allowance_amount'] ?? null,
                'deduction_amount' => $attributes['deduction_amount'] ?? null,
            ], fn ($v) => $v !== null));

            // Recalculate final_amount
            $item->final_amount = max(0,
                (float) $item->base_amount
                + (float) $item->overtime_amount
                + (float) $item->allowance_amount
                - (float) $item->deduction_amount
            );
            $item->status = PayrollRecord::STATUS_ADJUSTED;
            $item->save();

            $freshItem = $item->fresh(['employee']);

            $this->audit('payroll.item_adjusted', [
                'actor' => $actor,
                'employee_id' => $freshItem?->employee_id,
                'related_entity_type' => 'payroll_records',
                'related_entity_id' => $freshItem?->id,
                'title' => 'Payroll item adjusted',
                'description' => "Admin adjusted payslip: {$reason}",
                'input' => ['reason' => $reason],
                'old_values' => $before,
                'new_values' => $freshItem ? $this->itemSnapshot($freshItem) : [],
                'model_name' => PayrollRecord::class,
            ]);

            return $freshItem;
        });
    }

    /**
     * Get published payroll items for the current employee.
     */
    public function myPayroll(?User $actor, array $filters = []): LengthAwarePaginator
    {
        $this->validationService->ensureActorCanAccess($actor);

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

        return PayrollRecord::query()
            ->items()
            ->where('employee_id', $actor?->id)
            ->where('status', PayrollRecord::STATUS_PUBLISHED)
            ->with(['parent'])
            ->orderByDesc('period_start')
            ->paginate($perPage);
    }

    // ──────────────────────────────────────────────
    // Snapshots
    // ──────────────────────────────────────────────

    private function periodSnapshot(PayrollRecord $period): array
    {
        return [
            'name' => $period->name,
            'period_start' => $period->period_start?->toDateString(),
            'period_end' => $period->period_end?->toDateString(),
            'status' => $period->status,
            'base_amount' => (float) $period->base_amount,
            'overtime_amount' => (float) $period->overtime_amount,
            'allowance_amount' => (float) $period->allowance_amount,
            'deduction_amount' => (float) $period->deduction_amount,
            'final_amount' => (float) $period->final_amount,
            'published_at' => $period->published_at?->toIso8601String(),
        ];
    }

    private function itemSnapshot(PayrollRecord $item): array
    {
        return [
            'employee_id' => $item->employee_id,
            'name' => $item->name,
            'status' => $item->status,
            'base_amount' => (float) $item->base_amount,
            'overtime_amount' => (float) $item->overtime_amount,
            'allowance_amount' => (float) $item->allowance_amount,
            'deduction_amount' => (float) $item->deduction_amount,
            'final_amount' => (float) $item->final_amount,
        ];
    }
}
