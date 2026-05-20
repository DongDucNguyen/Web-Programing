<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'record_type',
    'employee_id',
    'actor_user_id',
    'related_entity_type',
    'related_entity_id',
    'status',
    'title',
    'description',
    'action',
    'input_snapshot_json',
    'output_json',
    'old_value_json',
    'new_value_json',
    'model_name',
    'handled_by',
    'handled_at',
])]
class SystemRecord extends Model
{
    public const TYPE_TICKET = 'TICKET';
    public const TYPE_AUDIT = 'AUDIT';
    public const TYPE_AI_REPORT = 'AI_REPORT';

    protected $table = 'system_records';

    protected function casts(): array
    {
        return [
            'input_snapshot_json' => 'array',
            'output_json' => 'array',
            'old_value_json' => 'array',
            'new_value_json' => 'array',
            'handled_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function scopeTickets($query)
    {
        return $query->where('record_type', self::TYPE_TICKET);
    }

    public function scopeAudits($query)
    {
        return $query->where('record_type', self::TYPE_AUDIT);
    }

    public function scopeAiReports($query)
    {
        return $query->where('record_type', self::TYPE_AI_REPORT);
    }

    public static function types(): array
    {
        return [
            self::TYPE_TICKET,
            self::TYPE_AUDIT,
            self::TYPE_AI_REPORT,
        ];
    }
}

