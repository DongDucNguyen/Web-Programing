<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveApprovalService extends ActionService
{
    public function __construct(
        AuditService $auditService,
        AuthorizationService $authorizationService,
        private LeaveValidationService $validationService,
        private LeaveImpactService $impactService,
    ) {
        parent::__construct($auditService, $authorizationService);
    }

    public function approve(?User $actor, LeaveRequest $leaveRequest): array
    {
        $this->validationService->ensureAdmin($actor);
        $this->validationService->ensurePending($leaveRequest);

        return $this->transaction(function () use ($actor, $leaveRequest): array {
            $before = $this->snapshot($leaveRequest);

            $leaveRequest->forceFill([
                'status' => LeaveRequest::STATUS_APPROVED,
                'reviewed_by' => $actor?->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ])->save();

            $impact = $this->impactService->removeAssignmentsForApprovedLeave($actor, $leaveRequest->fresh(['employee']));
            $freshLeaveRequest = $leaveRequest->fresh(['employee', 'reviewer']);

            $this->audit('leave_requests.approved', [
                'actor' => $actor,
                'employee_id' => $freshLeaveRequest?->employee_id,
                'related_entity_type' => 'leave_requests',
                'related_entity_id' => $freshLeaveRequest?->id,
                'title' => 'Leave request approved',
                'description' => 'An administrator approved the leave request.',
                'old_values' => $before,
                'new_values' => $freshLeaveRequest ? $this->snapshot($freshLeaveRequest) : [],
                'output' => [
                    'removed_assignments_count' => $impact['assignments']->count(),
                    'updated_slots_count' => $impact['slots']->count(),
                ],
                'model_name' => LeaveRequest::class,
            ]);

            return [
                'leave_request' => $freshLeaveRequest,
                'removed_assignments' => $impact['assignments'],
                'updated_slots' => $impact['slots'],
            ];
        });
    }

    public function reject(?User $actor, LeaveRequest $leaveRequest, string $reason): LeaveRequest
    {
        $this->validationService->ensureAdmin($actor);
        $this->validationService->ensurePending($leaveRequest);

        return $this->transaction(function () use ($actor, $leaveRequest, $reason): LeaveRequest {
            $before = $this->snapshot($leaveRequest);

            $leaveRequest->forceFill([
                'status' => LeaveRequest::STATUS_REJECTED,
                'reviewed_by' => $actor?->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ])->save();

            $freshLeaveRequest = $leaveRequest->fresh(['employee', 'reviewer']);

            $this->audit('leave_requests.rejected', [
                'actor' => $actor,
                'employee_id' => $freshLeaveRequest?->employee_id,
                'related_entity_type' => 'leave_requests',
                'related_entity_id' => $freshLeaveRequest?->id,
                'title' => 'Leave request rejected',
                'description' => $reason,
                'input' => [
                    'reason' => $reason,
                ],
                'old_values' => $before,
                'new_values' => $freshLeaveRequest ? $this->snapshot($freshLeaveRequest) : [],
                'model_name' => LeaveRequest::class,
            ]);

            return $freshLeaveRequest;
        });
    }

    protected function snapshot(LeaveRequest $leaveRequest): array
    {
        return [
            'employee_id' => $leaveRequest->employee_id,
            'leave_type' => $leaveRequest->leave_type,
            'start_date' => $leaveRequest->start_date?->toDateString(),
            'end_date' => $leaveRequest->end_date?->toDateString(),
            'reason' => $leaveRequest->reason,
            'status' => $leaveRequest->status,
            'reviewed_by' => $leaveRequest->reviewed_by,
            'reviewed_at' => $leaveRequest->reviewed_at?->toIso8601String(),
            'rejection_reason' => $leaveRequest->rejection_reason,
        ];
    }
}
