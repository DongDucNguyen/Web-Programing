<?php

namespace App\Services;

use App\Models\SystemRecord;
use App\Support\DateTimeHelper;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class AuditService
{
    public function record(string $action, array $context = [], bool $strict = false): ?SystemRecord
    {
        $actor = $this->resolveActor($context['actor'] ?? null);
        $attributes = [
            'record_type' => $context['record_type'] ?? 'AUDIT',
            'employee_id' => $context['employee_id'] ?? null,
            'actor_user_id' => $actor?->getAuthIdentifier(),
            'related_entity_type' => $context['related_entity_type'] ?? null,
            'related_entity_id' => $context['related_entity_id'] ?? null,
            'status' => $context['status'] ?? 'RECORDED',
            'title' => $context['title'] ?? Str::headline(str_replace(['.', '_'], ' ', $action)),
            'description' => $context['description'] ?? null,
            'action' => $action,
            'input_snapshot_json' => $context['input'] ?? [],
            'output_json' => $context['output'] ?? [],
            'old_value_json' => $context['old_values'] ?? $context['old'] ?? [],
            'new_value_json' => $context['new_values'] ?? $context['new'] ?? [],
            'model_name' => $context['model_name'] ?? $context['model'] ?? null,
            'handled_by' => $context['handled_by'] ?? null,
            'handled_at' => DateTimeHelper::parse($context['handled_at'] ?? null),
        ];

        if (! $this->supportsDatabaseAudit()) {
            $this->writeFallbackLog($attributes);

            return null;
        }

        try {
            return SystemRecord::query()->create($attributes);
        } catch (Throwable $exception) {
            if ($strict) {
                throw $exception;
            }

            Log::warning('audit.persist_failed', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            $this->writeFallbackLog($attributes, $exception);

            return null;
        }
    }

    protected function resolveActor(mixed $actor): ?Authenticatable
    {
        if ($actor instanceof Authenticatable) {
            return $actor;
        }

        $authenticatedUser = Auth::user();

        return $authenticatedUser instanceof Authenticatable ? $authenticatedUser : null;
    }

    protected function supportsDatabaseAudit(): bool
    {
        try {
            return Schema::hasTable('system_records');
        } catch (Throwable) {
            return false;
        }
    }

    protected function writeFallbackLog(array $attributes, ?Throwable $exception = null): void
    {
        $payload = ['audit' => $attributes];

        if ($exception) {
            $payload['exception'] = $exception::class;
            $payload['message'] = $exception->getMessage();
        }

        Log::info('audit.recorded', $payload);
    }
}
