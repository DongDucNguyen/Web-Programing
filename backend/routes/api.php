<?php

use App\Http\Controllers\AIController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\TicketController;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return ApiResponse::success([
        'service' => 'backend',
        'timestamp' => now()->toIso8601String(),
    ], 'Service is healthy.');
});

Route::get('employees/export/download', [EmployeeController::class, 'downloadExport'])->name('employees.export.download')->middleware('signed');

Route::middleware('api.auth')->get('/user', function (Request $request) {
    return ApiResponse::success([
        'user' => $request->user(),
    ], 'Authenticated user loaded successfully.');
});

Route::prefix('auth')->group(function (): void {
    Route::post('login', [AuthController::class, 'login']);
    Route::middleware('api.auth')->post('logout', [AuthController::class, 'logout']);
});

Route::middleware('api.auth')->group(function (): void {
    // ── Auth / Profile ────────────────────────────
    Route::get('me', [AuthController::class, 'me']);
    Route::patch('me/profile', [AuthController::class, 'updateProfile']);
    Route::patch('me/password', [AuthController::class, 'changePassword']);

    // ── Employees ─────────────────────────────────
    Route::post('employees/export/url', [EmployeeController::class, 'exportUrl']);
    Route::get('employees', [EmployeeController::class, 'index']);
    Route::post('employees', [EmployeeController::class, 'store']);
    Route::patch('employees/{employee}', [EmployeeController::class, 'update']);
    Route::patch('employees/{employee}/lock', [EmployeeController::class, 'lock']);
    Route::patch('employees/{employee}/unlock', [EmployeeController::class, 'unlock']);
    Route::delete('employees/{employee}', [EmployeeController::class, 'destroy']);

    // ── Leave Requests ────────────────────────────
    Route::post('leave-requests', [LeaveController::class, 'store']);
    Route::get('leave-requests', [LeaveController::class, 'index']);
    Route::patch('leave-requests/{leaveRequest}', [LeaveController::class, 'update']);
    Route::post('leave-requests/{leaveRequest}/cancel', [LeaveController::class, 'cancel']);
    Route::post('leave-requests/{leaveRequest}/approve', [LeaveController::class, 'approve']);
    Route::post('leave-requests/{leaveRequest}/reject', [LeaveController::class, 'reject']);

    // ── Attendance (Phase 8) ──────────────────────
    Route::get('attendance', [AttendanceController::class, 'index']);
    Route::get('me/attendance', [AttendanceController::class, 'me']);
    Route::post('attendance/manual', [AttendanceController::class, 'storeManual']);
    Route::post('attendance/import', [AttendanceController::class, 'import']);
    Route::patch('attendance/{attendance}', [AttendanceController::class, 'adjust']);

    // ── Payroll (Phase 9) ─────────────────────────
    Route::post('payroll-periods', [PayrollController::class, 'storePeriod']);
    Route::get('payroll-periods', [PayrollController::class, 'indexPeriods']);
    Route::delete('payroll-periods/{payrollPeriod}', [PayrollController::class, 'destroyPeriod']);
    Route::post('payroll-periods/{payrollPeriod}/calculate', [PayrollController::class, 'calculate']);
    Route::post('payroll-periods/{payrollPeriod}/publish', [PayrollController::class, 'publish']);
    Route::post('payroll-periods/{payrollPeriod}/unpublish', [PayrollController::class, 'unpublish']);
    Route::get('payroll-periods/{payrollPeriod}/items', [PayrollController::class, 'indexItems']);
    Route::patch('payroll-items/{payrollItem}', [PayrollController::class, 'adjustItem']);
    Route::get('me/payroll', [PayrollController::class, 'myPayroll']);

    // ── Tickets & Audit (Phase 10) ────────────────
    Route::post('tickets', [TicketController::class, 'store']);
    Route::get('tickets', [TicketController::class, 'index']);
    Route::get('tickets/{ticket}', [TicketController::class, 'show']);
    Route::patch('tickets/{ticket}/status', [TicketController::class, 'updateStatus']);
    Route::patch('tickets/{ticket}/resolve', [TicketController::class, 'resolve']);
    Route::get('audit-logs', [TicketController::class, 'auditLogs']);

    // ── AI Analytics ──────────────────────────────
    Route::post('ai/weekly-report', [AIController::class, 'weeklyReport']);

});
