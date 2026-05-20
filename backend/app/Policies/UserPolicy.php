<?php

namespace App\Policies;

use App\Models\User;
use App\Services\AuthorizationService;

class UserPolicy
{
    public function __construct(
        private AuthorizationService $authorizationService,
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->authorizationService->hasRole($user, 'ADMIN');
    }

    public function view(User $user, User $model): bool
    {
        return $user->is($model) || $this->authorizationService->hasRole($user, 'ADMIN');
    }

    public function create(User $user): bool
    {
        return $this->authorizationService->hasRole($user, 'ADMIN');
    }

    public function update(User $user, User $model): bool
    {
        return $user->is($model) || $this->authorizationService->hasRole($user, 'ADMIN');
    }

    public function lock(User $user, User $model): bool
    {
        return ! $user->is($model) && $this->authorizationService->hasRole($user, 'ADMIN');
    }
}
