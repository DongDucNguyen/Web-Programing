<?php

namespace App\Services;

use App\Exceptions\ForbiddenException;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class LeaveService extends ActionService
{
    public function __construct(
        AuditService $auditService,
        AuthorizationService $authorizationService,
        private LeaveValidationService $validationService,
        private LeaveApprovalService $approvalService,
    ) {
        parent::__construct($auditService, $authorizationService);
    }

    public function create(?User $actor, array $attributes): LeaveRequest
    {
        $this->validationService->ensureActorCanAccess($actor);
        $employee = $this->resolveEmployeeForCreate($actor, $attributes);
        $payload = $this->normalizeCreatePayload($attributes, $employee);

        $this->validationService->ensureDateRange($payload['start_date'], $payload['end_date']);
        $this->validationService->ensureNoOverlap($employee, $payload['start_date'], $payload['end_date']);

        return $this->transaction(function () use ($actor, $payload): LeaveRequest {
            $leaveRequest = LeaveRequest::query()->create($payload);
            $freshLeaveRequest = $leaveRequest->fresh(['employee', 'reviewer']);

            $this->audit('leave_requests.created', [
                'actor' => $actor,
                'employee_id' => $freshLeaveRequest?->employee_id,
                'related_entity_type' => 'leave_requests',
                'related_entity_id' => $freshLeaveRequest?->id,
                'title' => 'Leave request created',
                'description' => 'A leave request was submitted successfully.',
                'new_values' => $freshLeaveRequest ? $this->snapshot($freshLeaveRequest) : [],
                'model_name' => LeaveRequest::class,
            ]);

            return $freshLeaveRequest;
        });
    }

    public function list(?User $actor, array $filters = []): LengthAwarePaginator
    {
        $this->validationService->ensureActorCanAccess($actor);

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $query = LeaveRequest::query()
            ->with(['employee', 'reviewer'])
            ->orderByDesc('start_date')
            ->orderByDesc('id');

        if ($this->validationService->canManageAll($actor)) {
            if ($employeeId = $filters['employee_id'] ?? null) {
                $query->where('employee_id', (int) $employeeId);
            }
        } else {
            $query->where('employee_id', $actor?->id);
        }

        if ($status = $filters['status'] ?? null) {
            $query->where('status', $status);
        }

        if ($leaveType = $filters['leave_type'] ?? null) {
            $query->where('leave_type', $leaveType);
        }

        if ($dateFrom = $filters['date_from'] ?? null) {
            $query->whereDate('end_date', '>=', $dateFrom);
        }

        if ($dateTo = $filters['date_to'] ?? null) {
            $query->whereDate('start_date', '<=', $dateTo);
        }

        if ($search = trim((string) ($filters['q'] ?? ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('reason', 'like', '%'.$search.'%')
                    ->orWhere('leave_type', 'like', '%'.Str::upper($search).'%')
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

    public function update(?User $actor, LeaveRequest $leaveRequest, array $attributes): LeaveRequest
    {
        $this->validationService->ensureOwnerCanModify($actor, $leaveRequest);
        $payload = $this->normalizeUpdatePayload($leaveRequest, $attributes);

        $this->validationService->ensureDateRange($payload['start_date'], $payload['end_date']);
        $this->validationService->ensureNoOverlap(
            $actor,
            $payload['start_date'],
            $payload['end_date'],
            $leaveRequest->id,
        );

        return $this->transaction(function () use ($actor, $leaveRequest, $payload): LeaveRequest {
            $before = $this->snapshot($leaveRequest);

            $leaveRequest->fill($payload);
            $leaveRequest->save();

            $freshLeaveRequest = $leaveRequest->fresh(['employee', 'reviewer']);

            $this->audit('leave_requests.updated', [
                'actor' => $actor,
                'employee_id' => $freshLeaveRequest?->employee_id,
                'related_entity_type' => 'leave_requests',
                'related_entity_id' => $freshLeaveRequest?->id,
                'title' => 'Leave request updated',
                'description' => 'The employee updated a pending leave request.',
                'old_values' => $before,
                'new_values' => $freshLeaveRequest ? $this->snapshot($freshLeaveRequest) : [],
                'model_name' => LeaveRequest::class,
            ]);

            return $freshLeaveRequest;
        });
    }

    public function cancel(?User $actor, LeaveRequest $leaveRequest, ?string $reason = null): LeaveRequest
    {
        $this->validationService->ensureOwnerCanModify($actor, $leaveRequest);

        return $this->transaction(function () use ($actor, $leaveRequest, $reason): LeaveRequest {
            $before = $this->snapshot($leaveRequest);

            $leaveRequest->forceFill([
                'status' => LeaveRequest::STATUS_CANCELLED,
            ])->save();

            $freshLeaveRequest = $leaveRequest->fresh(['employee', 'reviewer']);

            $this->audit('leave_requests.cancelled', [
                'actor' => $actor,
                'employee_id' => $freshLeaveRequest?->employee_id,
                'related_entity_type' => 'leave_requests',
                'related_entity_id' => $freshLeaveRequest?->id,
                'title' => 'Leave request cancelled',
                'description' => $reason ?: 'The employee cancelled the pending leave request.',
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

    public function approve(?User $actor, LeaveRequest $leaveRequest): array
    {
        return $this->approvalService->approve($actor, $leaveRequest);
    }

    public function reject(?User $actor, LeaveRequest $leaveRequest, string $reason): LeaveRequest
    {
        return $this->approvalService->reject($actor, $leaveRequest, $reason);
    }

    protected function resolveEmployeeForCreate(?User $actor, array $attributes): User
    {
        if (
            $this->validationService->canManageAll($actor)
            && array_key_exists('employee_id', $attributes)
            && $attributes['employee_id'] !== null
        ) {
            $employee = User::query()->findOrFail((int) $attributes['employee_id']);
            $this->authorizationService->ensureActive($employee);

            return $employee;
        }

        if (! $actor) {
            throw new ForbiddenException('You must be authenticated to create a leave request.');
        }

        if (
            array_key_exists('employee_id', $attributes)
            && $attributes['employee_id'] !== null
            && (int) $attributes['employee_id'] !== (int) $actor->id
        ) {
            throw new ForbiddenException(
                'You can only create leave requests for your own account.',
                'LEAVE_REQUEST_FORBIDDEN',
            );
        }

        return $actor;
    }

    protected function normalizeCreatePayload(array $attributes, User $employee): array
    {
        return [
            'employee_id' => $employee->id,
            'leave_type' => Str::upper(trim((string) $attributes['leave_type'])),
            'start_date' => (string) $attributes['start_date'],
            'end_date' => (string) $attributes['end_date'],
            'reason' => trim((string) $attributes['reason']),
            'status' => LeaveRequest::STATUS_PENDING,
        ];
    }

    protected function normalizeUpdatePayload(LeaveRequest $leaveRequest, array $attributes): array
    {
        return [
            'leave_type' => Str::upper(trim((string) ($attributes['leave_type'] ?? $leaveRequest->leave_type))),
            'start_date' => (string) ($attributes['start_date'] ?? $leaveRequest->start_date?->toDateString()),
            'end_date' => (string) ($attributes['end_date'] ?? $leaveRequest->end_date?->toDateString()),
            'reason' => trim((string) ($attributes['reason'] ?? $leaveRequest->reason)),
        ];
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
