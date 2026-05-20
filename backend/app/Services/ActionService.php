<?php

namespace App\Services;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Base class for all action/domain services.
 *
 * Provides shared constructor injection for AuditService and AuthorizationService,
 * along with common helper methods that child services may call.
 *
 * NOTE: Child services define their own private/protected helper methods
 * (e.g. ensureActorCanAccess, isAdmin) using their own logic — this base class
 * intentionally does NOT define those to avoid PHP access-level conflicts.
 */
abstract class ActionService
{
    public function __construct(
        protected AuditService $auditService,
        protected AuthorizationService $authorizationService,
    ) {
    }

    /**
     * Execute a callable inside a DB transaction.
     */
    protected function transaction(Closure $callback): mixed
    {
        return DB::transaction($callback);
    }

    /**
     * Record an audit trail entry.
     */
    protected function audit(string $action, array $context = []): void
    {
        $this->auditService->record($action, $context);
    }

    /**
     * Ensure the actor has one of the given roles.
     * Used primarily by EmployeeService and AuthService.
     */
    protected function authorizeRoles(string|array $roles, ?User $actor): void
    {
        $this->authorizationService->ensureAnyRole($actor, $roles);
        $this->authorizationService->ensureActive($actor);
    }
}
