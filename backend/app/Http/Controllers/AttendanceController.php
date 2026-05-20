<?php

namespace App\Http\Controllers;

use App\Http\Requests\Attendance\AdjustAttendanceRequest;
use App\Http\Requests\Attendance\ImportAttendanceRequest;
use App\Http\Requests\Attendance\ListAttendanceRequest;
use App\Http\Requests\Attendance\StoreManualAttendanceRequest;
use App\Models\WorkRecord;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(
        private AttendanceService $attendanceService,
    ) {
    }

    public function index(ListAttendanceRequest $request): JsonResponse
    {
        $records = $this->attendanceService->list($request->user(), $request->validated());

        return $this->success([
            'items' => $records->items(),
            'pagination' => [
                'current_page' => $records->currentPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
                'last_page' => $records->lastPage(),
            ],
        ], 'Attendance records loaded successfully.');
    }

    public function me(ListAttendanceRequest $request): JsonResponse
    {
        $records = $this->attendanceService->myAttendance($request->user(), $request->validated());

        return $this->success([
            'items' => $records->items(),
            'pagination' => [
                'current_page' => $records->currentPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
                'last_page' => $records->lastPage(),
            ],
        ], 'Your attendance records loaded successfully.');
    }

    public function storeManual(StoreManualAttendanceRequest $request): JsonResponse
    {
        $record = $this->attendanceService->createManual($request->user(), $request->validated());

        return $this->created([
            'attendance' => $record,
        ], 'Attendance record created successfully.');
    }

    public function import(ImportAttendanceRequest $request): JsonResponse
    {
        $result = $this->attendanceService->import($request->user(), $request->validated('rows'));

        return $this->success($result, sprintf(
            'Import completed: %d imported, %d errors.',
            $result['imported_count'],
            $result['error_count'],
        ));
    }

    public function adjust(AdjustAttendanceRequest $request, WorkRecord $attendance): JsonResponse
    {
        $record = $this->attendanceService->adjust($request->user(), $attendance, $request->validated());

        return $this->success([
            'attendance' => $record,
        ], 'Attendance record adjusted successfully.');
    }
}
