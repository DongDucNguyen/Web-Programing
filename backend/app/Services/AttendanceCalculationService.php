<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;

class AttendanceCalculationService
{
    /**
     * Calculate worked, late and overtime minutes from check-in/check-out
     * against a scheduled shift.
     */
    public function calculate(
        ?CarbonImmutable $checkIn,
        ?CarbonImmutable $checkOut,
        mixed $scheduledStart = null,
        mixed $scheduledEnd = null,
        int $breakMinutes = 0,
    ): array {
        if (! $checkIn || ! $checkOut) {
            return [
                'worked_minutes' => 0,
                'late_minutes' => 0,
                'overtime_minutes' => 0,
            ];
        }

        $totalMinutes = max(0, (int) $checkIn->diffInMinutes($checkOut));
        $workedMinutes = max(0, $totalMinutes - $breakMinutes);

        $lateMinutes = 0;
        $overtimeMinutes = 0;

        if ($scheduledStart !== null && $scheduledEnd !== null) {
            $scheduledStartCarbon = $this->timeToCarbon($scheduledStart, $checkIn);
            $scheduledEndCarbon = $this->timeToCarbon($scheduledEnd, $checkIn);

            // Handle overnight shift
            if ($scheduledEndCarbon->lessThanOrEqualTo($scheduledStartCarbon)) {
                $scheduledEndCarbon = $scheduledEndCarbon->addDay();
            }

            // Ignore early check-ins for regular worked minutes
            $effectiveCheckIn = $checkIn->lessThan($scheduledStartCarbon) ? $scheduledStartCarbon : $checkIn;
            
            // Late minutes: how late the employee checked in
            if ($checkIn->greaterThan($scheduledStartCarbon)) {
                $lateMinutes += (int) $scheduledStartCarbon->diffInMinutes($checkIn);
            }

            // Early leave minutes: how early the employee checked out
            if ($checkOut->lessThan($scheduledEndCarbon)) {
                $lateMinutes += (int) $checkOut->diffInMinutes($scheduledEndCarbon);
                $effectiveCheckOut = $checkOut;
            } else {
                $effectiveCheckOut = $scheduledEndCarbon;
                // Overtime: worked beyond scheduled end time
                $overtimeMinutes = (int) $scheduledEndCarbon->diffInMinutes($checkOut);
            }

            // Recalculate worked minutes based on effective bounds
            $totalMinutes = max(0, (int) $effectiveCheckIn->diffInMinutes($effectiveCheckOut));
            $workedMinutes = max(0, $totalMinutes - $breakMinutes);
        }

        return [
            'worked_minutes' => $workedMinutes,
            'late_minutes' => $lateMinutes,
            'overtime_minutes' => $overtimeMinutes,
        ];
    }

    /**
     * Derive attendance status from calculated values.
     */
    public function deriveStatus(array $calculatedValues): string
    {
        $worked = $calculatedValues['worked_minutes'] ?? 0;
        $late = $calculatedValues['late_minutes'] ?? 0;

        if ($worked <= 0) {
            return 'ABSENT';
        }

        if ($worked > 0 && $worked < 240) {
            return 'HALF_DAY';
        }

        if ($late > 0) {
            return 'LATE';
        }

        return 'PRESENT';
    }

    /**
     * Convert a TIME string (HH:MM or HH:MM:SS) into a CarbonImmutable on the same date.
     */
    private function timeToCarbon(mixed $time, CarbonImmutable $referenceDate): CarbonImmutable
    {
        if ($time instanceof DateTimeInterface) {
            return CarbonImmutable::instance($time);
        }

        $timeString = (string) $time;
        $parts = explode(':', $timeString);
        $hour = (int) ($parts[0] ?? 0);
        $minute = (int) ($parts[1] ?? 0);
        $second = (int) ($parts[2] ?? 0);

        return $referenceDate->copy()
            ->startOfDay()
            ->addHours($hour)
            ->addMinutes($minute)
            ->addSeconds($second);
    }
}
