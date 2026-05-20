<?php

namespace App\Models;

use Database\Factories\WorkRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'parent_id',
    'record_type',
    'employee_id',
    'week_start_date',
    'week_end_date',
    'work_date',
    'shift_name',
    'start_time',
    'end_time',
    'break_minutes',
    'required_headcount',
    'preference_level',
    'record_status',
    'check_in_at',
    'check_out_at',
    'worked_minutes',
    'late_minutes',
    'overtime_minutes',
    'is_night_shift',
    'source',
    'note',
    'meta_json',
    'created_by',
])]
class WorkRecord extends Model
{
    /** @use HasFactory<WorkRecordFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_SCHEDULE_PERIOD = 'SCHEDULE_PERIOD';
    public const TYPE_SHIFT_TEMPLATE = 'SHIFT_TEMPLATE';
    public const TYPE_SHIFT_SLOT = 'SHIFT_SLOT';
    public const TYPE_REGISTRATION = 'REGISTRATION';
    public const TYPE_ASSIGNMENT = 'ASSIGNMENT';
    public const TYPE_ATTENDANCE = 'ATTENDANCE';

    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_REGISTRATION_OPEN = 'REGISTRATION_OPEN';
    public const STATUS_REVIEWING = 'REVIEWING';
    public const STATUS_PUBLISHED = 'PUBLISHED';
    public const STATUS_LOCKED = 'LOCKED';

    public const STATUS_OPEN = 'OPEN';
    public const STATUS_FILLED = 'FILLED';
    public const STATUS_UNDERSTAFFED = 'UNDERSTAFFED';
    public const STATUS_CANCELLED = 'CANCELLED';

    public const STATUS_PENDING = 'PENDING';
    public const STATUS_ACCEPTED = 'ACCEPTED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_WITHDRAWN = 'WITHDRAWN';

    public const STATUS_ASSIGNED = 'ASSIGNED';
    public const STATUS_REMOVED = 'REMOVED';

    public const STATUS_PRESENT = 'PRESENT';
    public const STATUS_LATE = 'LATE';
    public const STATUS_ABSENT = 'ABSENT';
    public const STATUS_HALF_DAY = 'HALF_DAY';
    public const STATUS_ON_LEAVE = 'ON_LEAVE';

    protected $table = 'work_records';

    protected function casts(): array
    {
        return [
            'week_start_date' => 'date:Y-m-d',
            'week_end_date' => 'date:Y-m-d',
            'work_date' => 'date:Y-m-d',
            'break_minutes' => 'integer',
            'required_headcount' => 'integer',
            'preference_level' => 'integer',
            'worked_minutes' => 'integer',
            'late_minutes' => 'integer',
            'overtime_minutes' => 'integer',
            'is_night_shift' => 'boolean',
            'meta_json' => 'array',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'deleted_at' => 'datetime',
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

    public function scopeSchedulePeriods($query)
    {
        return $query->where('record_type', self::TYPE_SCHEDULE_PERIOD);
    }

    public function scopeShiftTemplates($query)
    {
        return $query->where('record_type', self::TYPE_SHIFT_TEMPLATE);
    }

    public function scopeShiftSlots($query)
    {
        return $query->where('record_type', self::TYPE_SHIFT_SLOT);
    }

    public function scopeRegistrations($query)
    {
        return $query->where('record_type', self::TYPE_REGISTRATION);
    }

    public function scopeAssignments($query)
    {
        return $query->where('record_type', self::TYPE_ASSIGNMENT);
    }

    public function scopeAttendance($query)
    {
        return $query->where('record_type', self::TYPE_ATTENDANCE);
    }

    public function isType(string $type): bool
    {
        return $this->record_type === $type;
    }

    public static function schedulePeriodStatuses(): array
    {
        return [
            self::STATUS_DRAFT,
            self::STATUS_REGISTRATION_OPEN,
            self::STATUS_REVIEWING,
            self::STATUS_PUBLISHED,
            self::STATUS_LOCKED,
        ];
    }

    public static function shiftSlotStatuses(): array
    {
        return [
            self::STATUS_OPEN,
            self::STATUS_FILLED,
            self::STATUS_UNDERSTAFFED,
            self::STATUS_CANCELLED,
        ];
    }

    public static function registrationStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_ACCEPTED,
            self::STATUS_REJECTED,
            self::STATUS_WITHDRAWN,
        ];
    }

    public static function assignmentStatuses(): array
    {
        return [
            self::STATUS_ASSIGNED,
            self::STATUS_REMOVED,
        ];
    }

    public static function attendanceStatuses(): array
    {
        return [
            self::STATUS_PRESENT,
            self::STATUS_LATE,
            self::STATUS_ABSENT,
            self::STATUS_HALF_DAY,
            self::STATUS_ON_LEAVE,
        ];
    }
}
