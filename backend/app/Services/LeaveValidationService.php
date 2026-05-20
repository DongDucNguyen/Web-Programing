<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Exceptions\ForbiddenException;
use App\Models\LeaveRequest;
use App\Models\User;

class LeaveValidationService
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

    public function ensureOwnerCanModify(?User $actor, LeaveRequest $leaveRequest): void
    {
        $this->ensureActorCanAccess($actor);

        if (! $actor || $actor->id !== $leaveRequest->employee_id) {
            throw new ForbiddenException(
                'You can only modify your own leave requests.',
                'LEAVE_REQUEST_FORBIDDEN',
            );
        }

        $this->ensurePending(
            $leaveRequest,
            'Only pending leave requests can be updated or cancelled.',
        );
    }

    public function ensurePending(
        LeaveRequest $leaveRequest,
        string $message = 'Only pending leave requests can be reviewed.',
        string $errorCode = 'LEAVE_REQUEST_NOT_PENDING',
    ): void {
        if (! $leaveRequest->isPending()) {
            throw new BusinessException($message, $errorCode);
        }
    }

    public function ensureDateRange(string $startDate, string $endDate): void
    {
        if ($startDate > $endDate) {
            throw new BusinessException(
                'The leave request start date must be on or before the end date.',
                'INVALID_LEAVE_DATE_RANGE',
            );
        }
    }

    public function ensureNoOverlap(
        User $employee,
        string $startDate,
        string $endDate,
        ?int $ignoreId = null,
    ): void {
        $overlap = LeaveRequest::query()
            ->blockingSchedule()
            ->where('employee_id', $employee->id)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->exists();

        if ($overlap) {
            throw new BusinessException(
                'This leave request overlaps another pending or approved leave request.',
                'LEAVE_REQUEST_OVERLAP',
            );
        }
    }

    public function canManageAll(?User $actor): bool
    {
        return $this->authorizationService->hasRole($actor, User::ROLE_ADMIN);
    }
}

