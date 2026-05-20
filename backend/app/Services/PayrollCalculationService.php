<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\WorkRecord;

class PayrollCalculationService
{
    /**
     * Calculate payroll amounts for a single employee within a pay period.
     *
     * Derives values from attendance records, base salary, hourly rate,
     * and approved leave within the period.
     */
    public function calculateForEmployee(User $employee, string $periodStart, string $periodEnd): array
    {
        $attendanceRecords = WorkRecord::query()
            ->attendance()
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', [$periodStart, $periodEnd])
            ->get();

        $totalWorkedMinutes = $attendanceRecords->sum('worked_minutes');
        $totalOvertimeMinutes = $attendanceRecords->sum('overtime_minutes');
        $totalLateMinutes = $attendanceRecords->sum('late_minutes');
        $workDays = $attendanceRecords->count();
        $nightShiftCount = $attendanceRecords->where('is_night_shift', true)->count();

        $approvedLeaveCount = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->where('start_date', '<=', $periodEnd)
            ->where('end_date', '>=', $periodStart)
            ->count();

        $baseSalary = (float) $employee->base_salary;
        $hourlyRate = (float) $employee->hourly_rate;

        // Calculate effective hourly rate
        $effectiveHourlyRate = $hourlyRate > 0
            ? $hourlyRate
            : ($baseSalary > 0 ? $baseSalary / (22 * 8) : 0); // ~22 work days, 8h/day

        // Base amount strictly derived from actual attendance hours
        $baseAmount = ($totalWorkedMinutes / 60) * $effectiveHourlyRate;

        $overtimeAmount = ($totalOvertimeMinutes / 60) * $effectiveHourlyRate * 1.5;

        // Allowance: night shift bonus
        $nightShiftAllowance = $nightShiftCount * 50000; // 50,000 VND per night shift
        $allowanceAmount = $nightShiftAllowance;

        // Deduction: strict penalty for late minutes
        // Employee already loses pay because totalWorkedMinutes is lower.
        // This adds an extra penalty equal to their rate for the late duration.
        $deductionAmount = $totalLateMinutes * ($effectiveHourlyRate / 60);

        $finalAmount = max(0, $baseAmount + $overtimeAmount + $allowanceAmount - $deductionAmount);

        return [
            'base_amount' => round($baseAmount, 2),
            'overtime_amount' => round($overtimeAmount, 2),
            'allowance_amount' => round($allowanceAmount, 2),
            'deduction_amount' => round($deductionAmount, 2),
            'final_amount' => round($finalAmount, 2),
            'snapshot' => [
                'total_worked_minutes' => $totalWorkedMinutes,
                'total_overtime_minutes' => $totalOvertimeMinutes,
                'total_late_minutes' => $totalLateMinutes,
                'work_days' => $workDays,
                'night_shift_count' => $nightShiftCount,
                'approved_leave_count' => $approvedLeaveCount,
                'base_salary' => $baseSalary,
                'hourly_rate' => $hourlyRate,
                'effective_hourly_rate' => round($effectiveHourlyRate, 2),
            ],
        ];
    }
}
