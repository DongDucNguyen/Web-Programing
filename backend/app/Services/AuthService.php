<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Exceptions\ForbiddenException;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthService extends ActionService
{
    public function login(array $credentials, ?string $userAgent = null): array
    {
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [Str::lower((string) $credentials['email'])])
            ->first();

        if (! $user || ! Hash::check((string) $credentials['password'], (string) $user->password)) {
            throw new AuthenticationException('Invalid email or password.');
        }

        if ($user->status === User::STATUS_LOCKED) {
            throw new ForbiddenException('Your account is locked.', 'ACCOUNT_LOCKED');
        }

        if ($user->status === User::STATUS_INACTIVE) {
            throw new ForbiddenException('Your account is inactive.', 'ACCOUNT_INACTIVE');
        }

        $this->syncUserRole($user, $user->primaryRole() ?? User::ROLE_EMPLOYEE);

        $user->forceFill([
            'last_login_at' => DateTimeHelper::now(),
        ])->save();

        $token = $user->createToken(
            $this->resolveDeviceName($credentials['device_name'] ?? null, $userAgent),
            $this->tokenAbilitiesFor($user),
        );

        $freshUser = $user->fresh();

        $this->audit('auth.login', [
            'actor' => $freshUser,
            'employee_id' => $freshUser?->id,
            'related_entity_type' => 'users',
            'related_entity_id' => $freshUser?->id,
            'title' => 'User logged in',
            'description' => 'An access token was issued successfully.',
            'output' => [
                'token_name' => $token->accessToken->name,
                'abilities' => $token->accessToken->abilities,
            ],
            'model_name' => User::class,
        ]);

        return [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'abilities' => $token->accessToken->abilities,
            'user' => $freshUser,
        ];
    }

    public function logout(?User $user): void
    {
        $this->authorizationService->ensureAuthenticated($user);

        $token = $user->currentAccessToken();

        if ($token) {
            $tokenName = $token->name;
            $token->delete();
        } else {
            $tokenName = null;
            $user->tokens()->delete();
        }

        $this->audit('auth.logout', [
            'actor' => $user,
            'employee_id' => $user->id,
            'related_entity_type' => 'users',
            'related_entity_id' => $user->id,
            'title' => 'User logged out',
            'description' => 'The current session token was revoked.',
            'output' => [
                'token_name' => $tokenName,
            ],
            'model_name' => User::class,
        ]);
    }

    public function updateProfile(?User $user, array $attributes): User
    {
        $this->authorizationService->ensureAuthenticated($user);
        $this->authorizationService->ensureActive($user);

        $profileFields = [
            'full_name',
            'phone',
            'date_of_birth',
            'gender',
        ];

        return $this->transaction(function () use ($user, $attributes, $profileFields): User {
            $before = $user->only($profileFields);

            $user->fill(collect($attributes)->only($profileFields)->all());
            $user->save();

            $freshUser = $user->fresh();

            $this->audit('users.profile_updated', [
                'actor' => $freshUser,
                'employee_id' => $freshUser?->id,
                'related_entity_type' => 'users',
                'related_entity_id' => $freshUser?->id,
                'title' => 'Profile updated',
                'description' => 'The user updated personal profile information.',
                'old_values' => $before,
                'new_values' => $freshUser?->only($profileFields) ?? [],
                'model_name' => User::class,
            ]);

            return $freshUser;
        });
    }

    public function changePassword(?User $user, array $attributes): void
    {
        $this->authorizationService->ensureAuthenticated($user);
        $this->authorizationService->ensureActive($user);

        if (! Hash::check((string) $attributes['current_password'], (string) $user->password)) {
            throw new BusinessException(
                'Current password is incorrect.',
                'CURRENT_PASSWORD_INVALID',
            );
        }

        if (Hash::check((string) $attributes['password'], (string) $user->password)) {
            throw new BusinessException(
                'New password must be different from the current password.',
                'PASSWORD_REUSE_NOT_ALLOWED',
            );
        }

        $this->transaction(function () use ($user, $attributes): void {
            $user->forceFill([
                'password' => $attributes['password'],
            ])->save();

            $user->tokens()->delete();

            $this->audit('users.password_changed', [
                'actor' => $user->fresh(),
                'employee_id' => $user->id,
                'related_entity_type' => 'users',
                'related_entity_id' => $user->id,
                'title' => 'Password changed',
                'description' => 'The user updated the account password and existing tokens were revoked.',
                'model_name' => User::class,
            ]);
        });
    }

    protected function resolveDeviceName(?string $deviceName, ?string $userAgent): string
    {
        if (is_string($deviceName) && trim($deviceName) !== '') {
            return trim($deviceName);
        }

        if (is_string($userAgent) && trim($userAgent) !== '') {
            return Str::limit(trim($userAgent), 100, '');
        }

        return 'api-client';
    }

    protected function tokenAbilitiesFor(User $user): array
    {
        return $user->primaryRole() === User::ROLE_ADMIN
            ? ['*']
            : ['employee'];
    }

    protected function syncUserRole(User $user, string $role): void
    {
        app(EmployeeService::class)->syncRole($user, $role);
    }
}
