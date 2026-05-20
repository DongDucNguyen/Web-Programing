<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'parent_id',
    'record_type',
    'employee_id',
    'name',
    'period_start',
    'period_end',
    'status',
    'base_amount',
    'overtime_amount',
    'allowance_amount',
    'deduction_amount',
    'final_amount',
    'calculation_snapshot_json',
    'published_at',
    'created_by',
])]
class PayrollRecord extends Model
{
    public const TYPE_PERIOD = 'PERIOD';
    public const TYPE_ITEM = 'ITEM';

    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_CALCULATED = 'CALCULATED';
    public const STATUS_REVIEWING = 'REVIEWING';
    public const STATUS_PUBLISHED = 'PUBLISHED';
    public const STATUS_LOCKED = 'LOCKED';
    public const STATUS_READY = 'READY';
    public const STATUS_ADJUSTED = 'ADJUSTED';

    protected $table = 'payroll_records';

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'base_amount' => 'decimal:2',
            'overtime_amount' => 'decimal:2',
            'allowance_amount' => 'decimal:2',
            'deduction_amount' => 'decimal:2',
            'final_amount' => 'decimal:2',
            'calculation_snapshot_json' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePeriods($query)
    {
        return $query->where('record_type', self::TYPE_PERIOD);
    }

    public function scopeItems($query)
    {
        return $query->where('record_type', self::TYPE_ITEM);
    }

    public function isType(string $type): bool
    {
        return $this->record_type === $type;
    }

    public function isPeriod(): bool
    {
        return $this->isType(self::TYPE_PERIOD);
    }

    public function isItem(): bool
    {
        return $this->isType(self::TYPE_ITEM);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isCalculated(): bool
    {
        return $this->status === self::STATUS_CALCULATED;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public static function periodStatuses(): array
    {
        return [
            self::STATUS_DRAFT,
            self::STATUS_CALCULATED,
            self::STATUS_REVIEWING,
            self::STATUS_PUBLISHED,
            self::STATUS_LOCKED,
        ];
    }

    public static function itemStatuses(): array
    {
        return [
            self::STATUS_READY,
            self::STATUS_ADJUSTED,
            self::STATUS_PUBLISHED,
        ];
    }

    public static function types(): array
    {
        return [
            self::TYPE_PERIOD,
            self::TYPE_ITEM,
        ];
    }
}
