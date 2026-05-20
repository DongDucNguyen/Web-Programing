<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Exceptions\ForbiddenException;
use App\Models\PayrollRecord;
use App\Models\SystemRecord;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class TicketService extends ActionService
{
    public function __construct(
        AuditService $auditService,
        AuthorizationService $authorizationService,
    ) {
        parent::__construct($auditService, $authorizationService);
    }

    // ──────────────────────────────────────────────
    // Ticket Status Constants
    // ──────────────────────────────────────────────

    public const STATUS_OPEN = 'OPEN';
    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';
    public const STATUS_RESOLVED = 'RESOLVED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_CLOSED = 'CLOSED';

    public static function ticketStatuses(): array
    {
        return [
            self::STATUS_OPEN,
            self::STATUS_IN_PROGRESS,
            self::STATUS_RESOLVED,
            self::STATUS_REJECTED,
            self::STATUS_CLOSED,
        ];
    }

    public static function activeStatuses(): array
    {
        return [
            self::STATUS_OPEN,
            self::STATUS_IN_PROGRESS,
        ];
    }

    // ──────────────────────────────────────────────
    // Ticket CRUD
    // ──────────────────────────────────────────────

    /**
     * Create a new ticket. Employee creates, optionally linked to a payroll period.
     */
    public function create(?User $actor, array $attributes): SystemRecord
    {
        $this->ensureActorCanAccess($actor);

        $employeeId = $actor?->id;
        if ($this->isAdmin($actor) && !empty($attributes['employee_id'])) {
            $employeeId = $attributes['employee_id'];
        }

        $relatedEntityType = $attributes['related_entity_type'] ?? null;
        $relatedEntityId = $attributes['related_entity_id'] ?? null;

        // If ticket relates to payroll, enforce 48h rule after publish
        if ($relatedEntityType === 'payroll_records' && $relatedEntityId) {
            $this->ensurePayrollTicketWindow((int) $relatedEntityId);
        }

        return $this->transaction(function () use ($actor, $attributes, $relatedEntityType, $relatedEntityId, $employeeId): SystemRecord {
            $ticket = SystemRecord::query()->create([
                'record_type' => 'TICKET',
                'employee_id' => $employeeId,
                'actor_user_id' => $actor?->id,
                'related_entity_type' => $relatedEntityType,
                'related_entity_id' => $relatedEntityId,
                'status' => self::STATUS_OPEN,
                'title' => trim((string) ($attributes['title'] ?? '')),
                'description' => trim((string) ($attributes['description'] ?? '')),
                'action' => 'ticket.created',
            ]);

            $freshTicket = $ticket->fresh();

            $this->audit('tickets.created', [
                'actor' => $actor,
                'employee_id' => $employeeId,
                'related_entity_type' => 'system_records',
                'related_entity_id' => $freshTicket?->id,
                'title' => 'Ticket created',
                'description' => "Employee created ticket: {$freshTicket?->title}",
                'new_values' => $freshTicket ? $this->ticketSnapshot($freshTicket) : [],
                'model_name' => SystemRecord::class,
            ]);

            return $freshTicket;
        });
    }

    /**
     * List tickets with filters.
     */
    public function list(?User $actor, array $filters = []): LengthAwarePaginator
    {
        $this->ensureActorCanAccess($actor);

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $query = SystemRecord::query()
            ->where('record_type', 'TICKET')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->isAdmin($actor)) {
            if ($employeeId = $filters['employee_id'] ?? null) {
                $query->where('employee_id', (int) $employeeId);
            }
        } else {
            // Employee can only see their own tickets
            $query->where('employee_id', $actor?->id);
        }

        if ($status = $filters['status'] ?? null) {
            $query->where('status', Str::upper(trim($status)));
        }

        if ($search = trim((string) ($filters['q'] ?? ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('title', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        return $query->with('employee')->paginate($perPage);
    }

    /**
     * Get a single ticket.
     */
    public function show(?User $actor, SystemRecord $ticket): SystemRecord
    {
        $this->ensureActorCanAccess($actor);
        $this->ensureIsTicket($ticket);

        if (! $this->isAdmin($actor) && $ticket->employee_id !== $actor?->id) {
            throw new ForbiddenException(
                'You can only view your own tickets.',
                'TICKET_FORBIDDEN',
            );
        }

        return $ticket->load('employee');
    }

    /**
     * Update ticket status. Admin only.
     */
    public function updateStatus(?User $actor, SystemRecord $ticket, string $newStatus): SystemRecord
    {
        $this->ensureAdmin($actor);
        $this->ensureIsTicket($ticket);
        $this->ensureValidTransition($ticket->status, $newStatus);

        return $this->transaction(function () use ($actor, $ticket, $newStatus): SystemRecord {
            $before = $this->ticketSnapshot($ticket);

            $ticket->forceFill([
                'status' => $newStatus,
                'handled_by' => $actor?->id,
                'handled_at' => now(),
            ])->save();

            $freshTicket = $ticket->fresh();

            $this->audit('tickets.status_changed', [
                'actor' => $actor,
                'employee_id' => $ticket->employee_id,
                'related_entity_type' => 'system_records',
                'related_entity_id' => $freshTicket?->id,
                'title' => "Ticket status changed to {$newStatus}",
                'description' => "Admin changed ticket status from {$before['status']} to {$newStatus}.",
                'old_values' => $before,
                'new_values' => $freshTicket ? $this->ticketSnapshot($freshTicket) : [],
                'model_name' => SystemRecord::class,
            ]);

            return $freshTicket;
        });
    }

    /**
     * Resolve a ticket. Admin only. Optionally performs adjustments.
     */
    public function resolve(?User $actor, SystemRecord $ticket, array $attributes = []): SystemRecord
    {
        $this->ensureAdmin($actor);
        $this->ensureIsTicket($ticket);
        $this->ensureCanBeResolved($ticket);

        return $this->transaction(function () use ($actor, $ticket, $attributes): SystemRecord {
            $before = $this->ticketSnapshot($ticket);
            $resolution = trim((string) ($attributes['resolution'] ?? ''));

            $ticket->forceFill([
                'status' => self::STATUS_RESOLVED,
                'handled_by' => $actor?->id,
                'handled_at' => now(),
                'output_json' => array_merge(
                    $ticket->output_json ?? [],
                    ['resolution' => $resolution],
                    isset($attributes['adjustments']) ? ['adjustments' => $attributes['adjustments']] : [],
                ),
            ])->save();

            $freshTicket = $ticket->fresh();

            $this->audit('tickets.resolved', [
                'actor' => $actor,
                'employee_id' => $ticket->employee_id,
                'related_entity_type' => 'system_records',
                'related_entity_id' => $freshTicket?->id,
                'title' => 'Ticket resolved',
                'description' => "Admin resolved ticket: {$resolution}",
                'input' => [
                    'resolution' => $resolution,
                    'adjustments' => $attributes['adjustments'] ?? null,
                ],
                'old_values' => $before,
                'new_values' => $freshTicket ? $this->ticketSnapshot($freshTicket) : [],
                'model_name' => SystemRecord::class,
            ]);

            return $freshTicket;
        });
    }

    // ──────────────────────────────────────────────
    // Audit Log Queries
    // ──────────────────────────────────────────────

    /**
     * List audit log entries. Admin only.
     */
    public function listAuditLogs(?User $actor, array $filters = []): LengthAwarePaginator
    {
        $this->ensureAdmin($actor);

        $perPage = min(max((int) ($filters['per_page'] ?? 25), 1), 100);
        $query = SystemRecord::query()
            ->where('record_type', 'AUDIT')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($actorUserId = $filters['actor_user_id'] ?? null) {
            $query->where('actor_user_id', (int) $actorUserId);
        }

        if ($relatedEntityType = $filters['related_entity_type'] ?? null) {
            $query->where('related_entity_type', $relatedEntityType);
        }

        if ($relatedEntityId = $filters['related_entity_id'] ?? null) {
            $query->where('related_entity_id', (int) $relatedEntityId);
        }

        if ($action = $filters['action'] ?? null) {
            $query->where('action', 'like', '%'.$action.'%');
        }

        if ($dateFrom = $filters['date_from'] ?? null) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $filters['date_to'] ?? null) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($search = trim((string) ($filters['q'] ?? ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('title', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhere('action', 'like', '%'.$search.'%');
            });
        }

        return $query->paginate($perPage);
    }

    // ──────────────────────────────────────────────
    // Guards & Validation
    // ──────────────────────────────────────────────

    protected function ensureActorCanAccess(?User $actor): void
    {
        $this->authorizationService->ensureAnyRole($actor, User::availableRoles());
        $this->authorizationService->ensureActive($actor);
    }

    private function ensureAdmin(?User $actor): void
    {
        $this->authorizationService->ensureAnyRole($actor, User::ROLE_ADMIN);
        $this->authorizationService->ensureActive($actor);
    }

    private function isAdmin(?User $actor): bool
    {
        return $this->authorizationService->hasRole($actor, User::ROLE_ADMIN);
    }

    private function ensureIsTicket(SystemRecord $record): void
    {
        if ($record->record_type !== 'TICKET') {
            throw new BusinessException(
                'The specified record is not a ticket.',
                'NOT_TICKET',
            );
        }
    }

    /**
     * Payroll tickets can only be created within 48 hours of publish.
     */
    private function ensurePayrollTicketWindow(int $payrollRecordId): void
    {
        $payrollRecord = PayrollRecord::query()->find($payrollRecordId);

        if (! $payrollRecord) {
            throw new BusinessException(
                'The referenced payroll record does not exist.',
                'PAYROLL_RECORD_NOT_FOUND',
            );
        }

        if ($payrollRecord->isPeriod() && $payrollRecord->isPublished()) {
            $publishedAt = $payrollRecord->published_at;
            if ($publishedAt && $publishedAt->diffInHours(now()) > 48) {
                throw new BusinessException(
                    'Payroll tickets can only be created within 48 hours after the payroll is published.',
                    'PAYROLL_TICKET_WINDOW_CLOSED',
                );
            }
        }
    }

    private function ensureValidTransition(string $currentStatus, string $newStatus): void
    {
        $validTransitions = [
            self::STATUS_OPEN => [self::STATUS_IN_PROGRESS, self::STATUS_REJECTED, self::STATUS_CLOSED],
            self::STATUS_IN_PROGRESS => [self::STATUS_RESOLVED, self::STATUS_REJECTED, self::STATUS_CLOSED],
            self::STATUS_RESOLVED => [self::STATUS_CLOSED],
            self::STATUS_REJECTED => [self::STATUS_CLOSED, self::STATUS_OPEN],
            self::STATUS_CLOSED => [],
        ];

        $allowed = $validTransitions[$currentStatus] ?? [];

        if (! in_array($newStatus, $allowed, true)) {
            throw new BusinessException(
                "Cannot transition ticket from {$currentStatus} to {$newStatus}.",
                'INVALID_TICKET_TRANSITION',
            );
        }
    }

    private function ensureCanBeResolved(SystemRecord $ticket): void
    {
        $resolvableStatuses = [self::STATUS_OPEN, self::STATUS_IN_PROGRESS];

        if (! in_array($ticket->status, $resolvableStatuses, true)) {
            throw new BusinessException(
                'Only OPEN or IN_PROGRESS tickets can be resolved.',
                'TICKET_NOT_RESOLVABLE',
            );
        }
    }

    private function ticketSnapshot(SystemRecord $ticket): array
    {
        return [
            'record_type' => $ticket->record_type,
            'employee_id' => $ticket->employee_id,
            'status' => $ticket->status,
            'title' => $ticket->title,
            'description' => $ticket->description,
            'related_entity_type' => $ticket->related_entity_type,
            'related_entity_id' => $ticket->related_entity_id,
            'handled_by' => $ticket->handled_by,
            'handled_at' => $ticket->handled_at?->toIso8601String(),
        ];
    }
}

