<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveImpactService extends ActionService
{
    public const AUTO_REMOVAL_REASON = 'AUTO_REMOVED_DUE_TO_APPROVED_LEAVE';

    public function __construct(
        AuditService $auditService,
        AuthorizationService $authorizationService,
    ) {
        parent::__construct($auditService, $authorizationService);
    }

    public function removeAssignmentsForApprovedLeave(?User $actor, LeaveRequest $leaveRequest): array
    {
        // Scheduling module has been removed, so there are no assignments to remove.
        return [
            'assignments' => [],
            'slots' => [],
        ];
    }
}

