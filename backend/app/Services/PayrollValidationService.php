<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\PayrollRecord;
use App\Models\SystemRecord;
use App\Models\User;

class PayrollValidationService
{
    public function __construct(
        private AuthorizationService $authorizationService,
    ) {
    }

    public function ensureActorCanAccess(?User $user): void
    {
        $this->authorizationService->ensureAnyRole($user, User::availableRoles());
        $this->authorizationService->ensureActive($user);
    }

    public function ensureAdmin(?User $user): void
    {
        $this->authorizationService->ensureAnyRole($user, User::ROLE_ADMIN);
        $this->authorizationService->ensureActive($user);
    }

    public function ensureIsPeriod(PayrollRecord $record): void
    {
        if (! $record->isPeriod()) {
            throw new BusinessException(
                'The specified record is not a payroll period.',
                'NOT_PAYROLL_PERIOD',
            );
        }
    }

    public function ensureIsItem(PayrollRecord $record): void
    {
        if (! $record->isItem()) {
            throw new BusinessException(
                'The specified record is not a payroll item.',
                'NOT_PAYROLL_ITEM',
            );
        }
    }

    public function ensurePeriodDateRange(string $start, string $end): void
    {
        if ($start > $end) {
            throw new BusinessException(
                'The period start date must be on or before the end date.',
                'INVALID_PERIOD_DATE_RANGE',
            );
        }
    }

    public function ensureDraftOrCalculated(PayrollRecord $period): void
    {
        $allowed = [PayrollRecord::STATUS_DRAFT, PayrollRecord::STATUS_CALCULATED];

        if (! in_array($period->status, $allowed, true)) {
            throw new BusinessException(
                'Payroll can only be calculated when the period is in DRAFT or CALCULATED status.',
                'PAYROLL_PERIOD_NOT_CALCULABLE',
            );
        }
    }

    public function ensureCanPublish(PayrollRecord $period): void
    {
        if ($period->status !== PayrollRecord::STATUS_CALCULATED) {
            throw new BusinessException(
                'Only calculated payroll periods can be published.',
                'PAYROLL_PERIOD_NOT_CALCULATED',
            );
        }

        $hasItems = PayrollRecord::query()
            ->items()
            ->where('parent_id', $period->id)
            ->exists();

        if (! $hasItems) {
            throw new BusinessException(
                'Cannot publish an empty payroll period. Run calculation first.',
                'PAYROLL_PERIOD_EMPTY',
            );
        }
    }

    /**
     * Prevent publishing if there are open/in-progress tickets related to this payroll period.
     */
    public function ensureNoBlockingTickets(PayrollRecord $period): void
    {
        $blockingTickets = SystemRecord::query()
            ->where('record_type', 'TICKET')
            ->where('related_entity_type', 'payroll_records')
            ->where('related_entity_id', $period->id)
            ->whereIn('status', ['OPEN', 'IN_PROGRESS'])
            ->count();

        if ($blockingTickets > 0) {
            throw new BusinessException(
                "Cannot publish payroll: there are {$blockingTickets} unresolved ticket(s) for this period.",
                'PAYROLL_BLOCKED_BY_TICKETS',
            );
        }
    }

    public function ensureItemCanBeAdjusted(PayrollRecord $item): void
    {
        $disallowed = [PayrollRecord::STATUS_PUBLISHED];

        if (in_array($item->status, $disallowed, true)) {
            throw new BusinessException(
                'Published payroll items cannot be adjusted.',
                'PAYROLL_ITEM_PUBLISHED',
            );
        }
    }
}

