<?php

namespace App\Services;

use App\Exceptions\ForbiddenException;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class AuthorizationService
{
    public function before(User $user): ?bool
    {
        return $this->hasRole($user, 'ADMIN') ? true : null;
    }

    public function hasRole(?Authenticatable $user, string|array $roles): bool
    {
        if (! $user) {
            return false;
        }

        $expectedRoles = collect(Arr::wrap($roles))
            ->map(fn (string $role) => $this->normalize($role));

        $attributeRole = $user->role ?? null;

        return is_string($attributeRole)
            && $expectedRoles->contains($this->normalize($attributeRole));
    }

    public function isActive(?Authenticatable $user): bool
    {
        if (! $user) {
            return false;
        }

        $status = $user->status ?? null;

        if (! is_string($status) || trim($status) === '') {
            return true;
        }

        return $this->normalize($status) === 'ACTIVE';
    }

    public function ensureAuthenticated(
        ?Authenticatable $user,
        string $message = 'Authentication is required to access this resource.',
    ): void {
        if (! $user) {
            throw new AuthenticationException($message);
        }
    }

    public function ensureActive(
        ?Authenticatable $user,
        string $message = 'Your account is inactive.',
    ): void {
        $this->ensureAuthenticated($user);

        $status = $this->normalize((string) ($user->status ?? ''));

        if ($status === 'LOCKED') {
            throw new ForbiddenException('Your account is locked.', 'ACCOUNT_LOCKED');
        }

        if ($status !== '' && $status !== 'ACTIVE') {
            throw new ForbiddenException($message, 'ACCOUNT_INACTIVE');
        }
    }

    public function ensureAnyRole(
        ?Authenticatable $user,
        string|array $roles,
        ?string $message = null,
    ): void {
        $this->ensureAuthenticated($user);

        if (! $this->hasRole($user, $roles)) {
            throw new ForbiddenException($message ?? 'You do not have permission to perform this action.');
        }
    }

    public function ensureOwnershipOrRole(
        ?Authenticatable $user,
        int|string|null $ownerId,
        string|array $roles,
        ?string $message = null,
    ): void {
        $this->ensureAuthenticated($user);

        if ((string) $user->getAuthIdentifier() === (string) $ownerId) {
            return;
        }

        $this->ensureAnyRole($user, $roles, $message);
    }

    protected function normalize(string $value): string
    {
        return Str::upper(str_replace([' ', '-'], '_', trim($value)));
    }
}
