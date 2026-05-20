<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Exceptions\ForbiddenException;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\WorkRecord;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AttendanceService extends ActionService
{
    public function __construct(
        AuditService $auditService,
        AuthorizationService $authorizationService,
        private AttendanceCalculationService $calculationService,
    ) {
        parent::__construct($auditService, $authorizationService);
    }

    /**
     * List attendance records with filters.
     */
    public function list(?User $actor, array $filters = []): LengthAwarePaginator
    {
        $this->ensureActorCanAccess($actor);

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $query = WorkRecord::query()
            ->attendance()
            ->with(['employee', 'parent', 'creator'])
            ->orderByDesc('work_date')
            ->orderByDesc('id');

        if ($this->isAdmin($actor)) {
            if ($employeeId = $filters['employee_id'] ?? null) {
                $query->where('employee_id', (int) $employeeId);
            }
        } else {
            $query->where('employee_id', $actor?->id);
        }

        if ($status = $filters['status'] ?? null) {
            $query->where('record_status', $status);
        }

        if ($dateFrom = $filters['date_from'] ?? null) {
            $query->whereDate('work_date', '>=', $dateFrom);
        }

        if ($dateTo = $filters['date_to'] ?? null) {
            $query->whereDate('work_date', '<=', $dateTo);
        }

        if ($search = trim((string) ($filters['q'] ?? ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('note', 'like', '%'.$search.'%')
                    ->orWhere('shift_name', 'like', '%'.$search.'%')
                    ->orWhereHas('employee', function ($employeeQuery) use ($search): void {
                        $employeeQuery
                            ->where('full_name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%')
                            ->orWhere('employee_code', 'like', '%'.$search.'%');
                    });
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Get attendance records for the currently authenticated employee.
     */
    public function myAttendance(?User $actor, array $filters = []): LengthAwarePaginator
    {
        $this->ensureActorCanAccess($actor);

        $filters['employee_id'] = $actor?->id;

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $query = WorkRecord::query()
            ->attendance()
            ->with(['parent', 'creator'])
            ->where('employee_id', $actor?->id)
            ->orderByDesc('work_date')
            ->orderByDesc('id');

        if ($dateFrom = $filters['date_from'] ?? null) {
            $query->whereDate('work_date', '>=', $dateFrom);
        }

        if ($dateTo = $filters['date_to'] ?? null) {
            $query->whereDate('work_date', '<=', $dateTo);
        }

        return $query->paginate($perPage);
    }

    /**
     * Create a single manual attendance record. Admin only.
     */
    public function createManual(?User $actor, array $attributes): WorkRecord
    {
        $this->ensureAdmin($actor);

        $employee = User::query()->findOrFail((int) $attributes['employee_id']);
        $this->authorizationService->ensureActive($employee);

        $workDate = (string) $attributes['work_date'];
        $checkInAt = DateTimeHelper::parse($attributes['check_in_at'] ?? null);
        $checkOutAt = DateTimeHelper::parse($attributes['check_out_at'] ?? null);

        $this->ensureNoAttendanceDuplicate($employee->id, $workDate);

        $assignment = $this->findMatchingAssignment($employee->id, $workDate);
        $leaveStatus = $this->getLeaveStatus($employee->id, $workDate);

        $calculatedValues = $this->calculationService->calculate(
            checkIn: $checkInAt,
            checkOut: $checkOutAt,
            scheduledStart: $assignment?->start_time,
            scheduledEnd: $assignment?->end_time,
            breakMinutes: $assignment?->break_minutes ?? 0,
        );

        $recordStatus = $attributes['record_status'] ?? ($leaveStatus
            ? WorkRecord::STATUS_ON_LEAVE
            : $this->calculationService->deriveStatus($calculatedValues));

        return $this->transaction(function () use ($actor, $employee, $attributes, $assignment, $checkInAt, $checkOutAt, $calculatedValues, $recordStatus, $workDate): WorkRecord {
            $record = WorkRecord::query()->create([
                'record_type' => WorkRecord::TYPE_ATTENDANCE,
                'parent_id' => $assignment?->id,
                'employee_id' => $employee->id,
                'work_date' => $workDate,
                'shift_name' => $assignment?->shift_name ?? ($attributes['shift_name'] ?? null),
                'start_time' => $assignment?->start_time,
                'end_time' => $assignment?->end_time,
                'break_minutes' => $assignment?->break_minutes ?? 0,
                'record_status' => $recordStatus,
                'check_in_at' => $checkInAt,
                'check_out_at' => $checkOutAt,
                'worked_minutes' => $calculatedValues['worked_minutes'],
                'late_minutes' => $calculatedValues['late_minutes'],
                'overtime_minutes' => $calculatedValues['overtime_minutes'],
                'is_night_shift' => $assignment?->is_night_shift ?? false,
                'source' => 'MANUAL',
                'note' => trim((string) ($attributes['note'] ?? '')),
                'created_by' => $actor?->id,
            ]);

            $freshRecord = $record->fresh(['employee', 'parent', 'creator']);

            $this->audit('attendance.manual_created', [
                'actor' => $actor,
                'employee_id' => $employee->id,
                'related_entity_type' => 'work_records',
                'related_entity_id' => $freshRecord?->id,
                'title' => 'Manual attendance created',
                'description' => "Admin manually created attendance record for {$employee->full_name}.",
                'new_values' => $freshRecord ? $this->snapshot($freshRecord) : [],
                'model_name' => WorkRecord::class,
            ]);

            return $freshRecord;
        });
    }

    /**
     * Import attendance records from a CSV-style array. Admin only.
     */
    public function import(?User $actor, array $rows): array
    {
        $this->ensureAdmin($actor);

        $imported = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            try {
                $employeeId = $this->resolveEmployeeId($row);
                $workDate = (string) ($row['work_date'] ?? '');
                $checkInAt = DateTimeHelper::parse($row['check_in_at'] ?? null);
                $checkOutAt = DateTimeHelper::parse($row['check_out_at'] ?? null);

                if (! $employeeId || ! $workDate) {
                    $errors[] = ['row' => $index + 1, 'message' => 'Missing employee_id or work_date.'];

                    continue;
                }

                $exists = WorkRecord::query()
                    ->attendance()
                    ->where('employee_id', $employeeId)
                    ->whereDate('work_date', $workDate)
                    ->exists();

                if ($exists) {
                    $errors[] = ['row' => $index + 1, 'message' => "Attendance already exists for employee {$employeeId} on {$workDate}."];

                    continue;
                }

                $assignment = $this->findMatchingAssignment($employeeId, $workDate);
                $leaveStatus = $this->getLeaveStatus($employeeId, $workDate);

                $calculatedValues = $this->calculationService->calculate(
                    checkIn: $checkInAt,
                    checkOut: $checkOutAt,
                    scheduledStart: $assignment?->start_time,
                    scheduledEnd: $assignment?->end_time,
                    breakMinutes: $assignment?->break_minutes ?? 0,
                );

                $recordStatus = $leaveStatus
                    ? WorkRecord::STATUS_ON_LEAVE
                    : $this->calculationService->deriveStatus($calculatedValues);

                $record = WorkRecord::query()->create([
                    'record_type' => WorkRecord::TYPE_ATTENDANCE,
                    'parent_id' => $assignment?->id,
                    'employee_id' => $employeeId,
                    'work_date' => $workDate,
                    'shift_name' => $assignment?->shift_name ?? ($row['shift_name'] ?? null),
                    'start_time' => $assignment?->start_time,
                    'end_time' => $assignment?->end_time,
                    'break_minutes' => $assignment?->break_minutes ?? 0,
                    'record_status' => $recordStatus,
                    'check_in_at' => $checkInAt,
                    'check_out_at' => $checkOutAt,
                    'worked_minutes' => $calculatedValues['worked_minutes'],
                    'late_minutes' => $calculatedValues['late_minutes'],
                    'overtime_minutes' => $calculatedValues['overtime_minutes'],
                    'is_night_shift' => $assignment?->is_night_shift ?? false,
                    'source' => 'IMPORT',
                    'note' => trim((string) ($row['note'] ?? '')),
                    'created_by' => $actor?->id,
                ]);

                $imported[] = $record;
            } catch (\Throwable $e) {
                $errors[] = ['row' => $index + 1, 'message' => $e->getMessage()];
            }
        }

        if (count($imported) > 0) {
            $this->audit('attendance.imported', [
                'actor' => $actor,
                'title' => 'Attendance data imported',
                'description' => sprintf(
                    'Imported %d attendance record(s), %d error(s).',
                    count($imported),
                    count($errors),
                ),
                'input' => [
                    'total_rows' => count($rows),
                    'imported' => count($imported),
                    'errors_count' => count($errors),
                ],
                'model_name' => WorkRecord::class,
            ]);
        }

        return [
            'imported_count' => count($imported),
            'error_count' => count($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Adjust an existing attendance record. Admin only, requires a reason.
     */
    public function adjust(?User $actor, WorkRecord $attendance, array $attributes): WorkRecord
    {
        $this->ensureAdmin($actor);

        if (! $attendance->isType(WorkRecord::TYPE_ATTENDANCE)) {
            throw new BusinessException(
                'The specified record is not an attendance record.',
                'NOT_ATTENDANCE_RECORD',
            );
        }

        $reason = trim((string) ($attributes['reason'] ?? ''));
        if ($reason === '') {
            throw new BusinessException(
                'A reason is required when adjusting attendance records.',
                'ADJUSTMENT_REASON_REQUIRED',
            );
        }

        $checkInAt = DateTimeHelper::parse($attributes['check_in_at'] ?? $attendance->check_in_at);
        $checkOutAt = DateTimeHelper::parse($attributes['check_out_at'] ?? $attendance->check_out_at);

        $calculatedValues = $this->calculationService->calculate(
            checkIn: $checkInAt,
            checkOut: $checkOutAt,
            scheduledStart: $attendance->start_time,
            scheduledEnd: $attendance->end_time,
            breakMinutes: $attendance->break_minutes ?? 0,
        );

        $newStatus = $attributes['record_status']
            ?? $this->calculationService->deriveStatus($calculatedValues);

        return $this->transaction(function () use ($actor, $attendance, $attributes, $checkInAt, $checkOutAt, $calculatedValues, $newStatus, $reason): WorkRecord {
            $before = $this->snapshot($attendance);

            $attendance->fill([
                'check_in_at' => $checkInAt,
                'check_out_at' => $checkOutAt,
                'worked_minutes' => $calculatedValues['worked_minutes'],
                'late_minutes' => $calculatedValues['late_minutes'],
                'overtime_minutes' => $calculatedValues['overtime_minutes'],
                'record_status' => $newStatus,
                'note' => $reason,
            ]);
            $attendance->save();

            $freshRecord = $attendance->fresh(['employee', 'parent', 'creator']);

            $this->audit('attendance.adjusted', [
                'actor' => $actor,
                'employee_id' => $freshRecord?->employee_id,
                'related_entity_type' => 'work_records',
                'related_entity_id' => $freshRecord?->id,
                'title' => 'Attendance adjusted',
                'description' => "Admin adjusted attendance: {$reason}",
                'input' => ['reason' => $reason],
                'old_values' => $before,
                'new_values' => $freshRecord ? $this->snapshot($freshRecord) : [],
                'model_name' => WorkRecord::class,
            ]);

            return $freshRecord;
        });
    }

    // ──────────────────────────────────────────────
    // Helpers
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

    private function ensureNoAttendanceDuplicate(int $employeeId, string $workDate): void
    {
        $exists = WorkRecord::query()
            ->attendance()
            ->where('employee_id', $employeeId)
            ->whereDate('work_date', $workDate)
            ->exists();

        if ($exists) {
            throw new BusinessException(
                "Attendance already recorded for this employee on {$workDate}.",
                'ATTENDANCE_DUPLICATE',
            );
        }
    }

    private function findMatchingAssignment(int $employeeId, string $workDate): ?WorkRecord
    {
        return WorkRecord::query()
            ->assignments()
            ->where('employee_id', $employeeId)
            ->where('record_status', WorkRecord::STATUS_ASSIGNED)
            ->whereDate('work_date', $workDate)
            ->first();
    }

    private function getLeaveStatus(int $employeeId, string $workDate): bool
    {
        return LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereDate('start_date', '<=', $workDate)
            ->whereDate('end_date', '>=', $workDate)
            ->exists();
    }

    private function resolveEmployeeId(array $row): ?int
    {
        if (! empty($row['employee_id'])) {
            return (int) $row['employee_id'];
        }

        if (! empty($row['employee_code'])) {
            $user = User::query()
                ->where('employee_code', $row['employee_code'])
                ->first();

            return $user?->id;
        }

        return null;
    }

    private function snapshot(WorkRecord $record): array
    {
        return [
            'employee_id' => $record->employee_id,
            'work_date' => $record->work_date?->toDateString(),
            'shift_name' => $record->shift_name,
            'check_in_at' => $record->check_in_at?->toIso8601String(),
            'check_out_at' => $record->check_out_at?->toIso8601String(),
            'worked_minutes' => $record->worked_minutes,
            'late_minutes' => $record->late_minutes,
            'overtime_minutes' => $record->overtime_minutes,
            'record_status' => $record->record_status,
            'source' => $record->source,
            'note' => $record->note,
        ];
    }
}

