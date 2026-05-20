<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;


class EmployeeService extends ActionService
{
    public function paginateEmployees(?User $actor, array $filters = []): LengthAwarePaginator
    {
        $this->authorizeRoles(User::ROLE_ADMIN, $actor);

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $query = User::query()->orderBy('full_name')->orderBy('id');

        if ($search = trim((string) ($filters['q'] ?? ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('full_name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('employee_code', 'like', '%'.$search.'%');
            });
        }

        if ($role = $filters['role'] ?? null) {
            $query->where('role', Str::upper((string) $role));
        }

        if ($status = $filters['status'] ?? null) {
            $query->where('status', Str::upper((string) $status));
        }

        return $query->paginate($perPage);
    }

    public function createEmployee(?User $actor, array $attributes): User
    {
        $this->authorizeRoles(User::ROLE_ADMIN, $actor);

        return $this->transaction(function () use ($actor, $attributes): User {
            $payload = $this->normalizePayload($attributes, true);

            $employee = new User();
            $employee->fill($payload);
            $employee->save();

            $this->syncRole($employee, $payload['role'] ?? User::ROLE_EMPLOYEE);

            $freshEmployee = $employee->fresh();

            $this->audit('users.created', [
                'actor' => $actor,
                'employee_id' => $freshEmployee?->id,
                'related_entity_type' => 'users',
                'related_entity_id' => $freshEmployee?->id,
                'title' => 'Employee created',
                'description' => 'An administrator created a new employee account.',
                'new_values' => $freshEmployee?->only($this->auditableFields()) ?? [],
                'model_name' => User::class,
            ]);

            return $freshEmployee;
        });
    }

    public function updateEmployee(?User $actor, User $employee, array $attributes): User
    {
        $this->authorizeRoles(User::ROLE_ADMIN, $actor);

        return $this->transaction(function () use ($actor, $employee, $attributes): User {
            $before = $employee->only($this->auditableFields());
            $payload = $this->normalizePayload($attributes, false);

            $employee->fill($payload);
            $employee->save();

            if (array_key_exists('role', $payload)) {
                $this->syncRole($employee, (string) $payload['role']);
            }

            $freshEmployee = $employee->fresh();
            $after = $freshEmployee?->only($this->auditableFields()) ?? [];

            $this->audit('users.updated', [
                'actor' => $actor,
                'employee_id' => $freshEmployee?->id,
                'related_entity_type' => 'users',
                'related_entity_id' => $freshEmployee?->id,
                'title' => 'Employee updated',
                'description' => 'An administrator updated employee account information.',
                'old_values' => $before,
                'new_values' => $after,
                'model_name' => User::class,
            ]);

            if (($before['status'] ?? null) !== ($after['status'] ?? null)) {
                $this->audit('users.status_changed', [
                    'actor' => $actor,
                    'employee_id' => $freshEmployee?->id,
                    'related_entity_type' => 'users',
                    'related_entity_id' => $freshEmployee?->id,
                    'title' => 'Employee status changed',
                    'description' => 'An administrator changed the employee account status.',
                    'old_values' => ['status' => $before['status'] ?? null],
                    'new_values' => ['status' => $after['status'] ?? null],
                    'model_name' => User::class,
                ]);
            }

            return $freshEmployee;
        });
    }

    public function lockEmployee(?User $actor, User $employee, ?string $reason = null): User
    {
        $this->authorizeRoles(User::ROLE_ADMIN, $actor);

        if ($actor && $actor->is($employee)) {
            throw new BusinessException(
                'You cannot lock your own account.',
                'SELF_LOCK_NOT_ALLOWED',
            );
        }

        return $this->transaction(function () use ($actor, $employee, $reason): User {
            $beforeStatus = $employee->status;

            if ($beforeStatus !== User::STATUS_LOCKED) {
                $employee->forceFill([
                    'status' => User::STATUS_LOCKED,
                ])->save();

                $employee->tokens()->delete();
            }

            $freshEmployee = $employee->fresh();

            $this->audit('users.locked', [
                'actor' => $actor,
                'employee_id' => $freshEmployee?->id,
                'related_entity_type' => 'users',
                'related_entity_id' => $freshEmployee?->id,
                'title' => 'Employee account locked',
                'description' => $reason ?: 'An administrator locked the employee account.',
                'old_values' => ['status' => $beforeStatus],
                'new_values' => ['status' => $freshEmployee?->status],
                'input' => ['reason' => $reason],
                'model_name' => User::class,
            ]);

            if ($beforeStatus !== $freshEmployee?->status) {
                $this->audit('users.status_changed', [
                    'actor' => $actor,
                    'employee_id' => $freshEmployee?->id,
                    'related_entity_type' => 'users',
                    'related_entity_id' => $freshEmployee?->id,
                    'title' => 'Employee status changed',
                    'description' => 'An administrator changed the employee account status to locked.',
                    'old_values' => ['status' => $beforeStatus],
                    'new_values' => ['status' => $freshEmployee?->status],
                    'model_name' => User::class,
                ]);
            }

            return $freshEmployee;
        });
    }

    public function unlockEmployee(?User $actor, User $employee, ?string $reason = null): User
    {
        $this->authorizeRoles(User::ROLE_ADMIN, $actor);

        return $this->transaction(function () use ($actor, $employee, $reason): User {
            $beforeStatus = $employee->status;

            if ($beforeStatus !== User::STATUS_ACTIVE) {
                $employee->forceFill([
                    'status' => User::STATUS_ACTIVE,
                ])->save();
            }

            $freshEmployee = $employee->fresh();

            $this->audit('users.unlocked', [
                'actor' => $actor,
                'employee_id' => $freshEmployee?->id,
                'related_entity_type' => 'users',
                'related_entity_id' => $freshEmployee?->id,
                'title' => 'Employee account unlocked',
                'description' => $reason ?: 'An administrator unlocked the employee account.',
                'old_values' => ['status' => $beforeStatus],
                'new_values' => ['status' => $freshEmployee?->status],
                'input' => ['reason' => $reason],
                'model_name' => User::class,
            ]);

            if ($beforeStatus !== $freshEmployee?->status) {
                $this->audit('users.status_changed', [
                    'actor' => $actor,
                    'employee_id' => $freshEmployee?->id,
                    'related_entity_type' => 'users',
                    'related_entity_id' => $freshEmployee?->id,
                    'title' => 'Employee status changed',
                    'description' => 'An administrator changed the employee account status to active.',
                    'old_values' => ['status' => $beforeStatus],
                    'new_values' => ['status' => $freshEmployee?->status],
                    'model_name' => User::class,
                ]);
            }

            return $freshEmployee;
        });
    }

    public function deleteEmployee(?User $actor, User $employee): void
    {
        $this->authorizeRoles(User::ROLE_ADMIN, $actor);

        if ($actor && $actor->is($employee)) {
            throw new BusinessException(
                'You cannot delete your own account.',
                'SELF_DELETE_NOT_ALLOWED',
            );
        }

        $this->transaction(function () use ($actor, $employee): void {
            $employeeId = $employee->id;
            $employeeData = $employee->only($this->auditableFields());

            $employee->delete();

            $this->audit('users.deleted', [
                'actor' => $actor,
                'employee_id' => $employeeId,
                'related_entity_type' => 'users',
                'related_entity_id' => $employeeId,
                'title' => 'Employee deleted',
                'description' => 'An administrator deleted the employee account.',
                'old_values' => $employeeData,
                'model_name' => User::class,
            ]);
        });
    }

    public function generateCsvExport(): string
    {
        $employees = User::query()->orderBy('full_name')->get();
        $headers = ['Mã NV', 'Họ tên', 'Email', 'Phòng ban', 'Chức vụ', 'Lương', 'Trạng thái'];
        
        $output = fopen('php://temp', 'r+');
        fputcsv($output, $headers);
        
        foreach ($employees as $employee) {
            fputcsv($output, [
                $employee->employee_code,
                $employee->full_name,
                $employee->email,
                $employee->department,
                $employee->position,
                $employee->base_salary,
                $employee->status,
            ]);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return (string) $csv;
    }

    public function syncRole(User $user, string $role): void
    {
        $normalizedRole = Str::upper(trim($role));

        if ($normalizedRole === '' || $user->role === $normalizedRole) {
            return;
        }

        $user->forceFill(['role' => $normalizedRole])->save();
    }

    protected function normalizePayload(array $attributes, bool $withDefaults): array
    {
        $payload = Collection::make($attributes)
            ->mapWithKeys(function (mixed $value, string $key): array {
                if ($key === 'email' && is_string($value)) {
                    return [$key => Str::lower(trim($value))];
                }

                if ($key === 'employee_code' && is_string($value)) {
                    return [$key => Str::upper(trim($value))];
                }

                if (in_array($key, ['role', 'status', 'gender', 'employment_type'], true) && is_string($value)) {
                    return [$key => Str::upper(trim($value))];
                }

                return [$key => $value];
            })
            ->all();

        if ($withDefaults) {
            $payload = array_merge([
                'role' => User::ROLE_EMPLOYEE,
                'status' => User::STATUS_ACTIVE,
                'employment_type' => User::EMPLOYMENT_TYPE_FULL_TIME,
                'base_salary' => 0,
                'hourly_rate' => 0,
            ], $payload);
        }

        return $payload;
    }

    protected function auditableFields(): array
    {
        return [
            'email',
            'employee_code',
            'full_name',
            'phone',
            'date_of_birth',
            'gender',
            'department',
            'position',
            'employment_type',
            'base_salary',
            'hourly_rate',
            'start_date',
            'role',
            'status',
        ];
    }
}
