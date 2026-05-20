<?php

namespace App\Http\Controllers;

use App\Http\Requests\Leave\CancelLeaveRequest;
use App\Http\Requests\Leave\ListLeaveRequestsRequest;
use App\Http\Requests\Leave\RejectLeaveRequest;
use App\Http\Requests\Leave\StoreLeaveRequest;
use App\Http\Requests\Leave\UpdateLeaveRequest;
use App\Models\LeaveRequest as LeaveRequestModel;
use App\Services\LeaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function __construct(
        private LeaveService $leaveService,
    ) {
    }

    public function store(StoreLeaveRequest $request): JsonResponse
    {
        $leaveRequest = $this->leaveService->create($request->user(), $request->validated());

        return $this->created([
            'leave_request' => $leaveRequest,
        ], 'Leave request created successfully.');
    }

    public function index(ListLeaveRequestsRequest $request): JsonResponse
    {
        $leaveRequests = $this->leaveService->list($request->user(), $request->validated());

        return $this->success([
            'items' => $leaveRequests->items(),
            'pagination' => [
                'current_page' => $leaveRequests->currentPage(),
                'per_page' => $leaveRequests->perPage(),
                'total' => $leaveRequests->total(),
                'last_page' => $leaveRequests->lastPage(),
            ],
        ], 'Leave requests loaded successfully.');
    }

    public function update(UpdateLeaveRequest $request, LeaveRequestModel $leaveRequest): JsonResponse
    {
        $leaveRequest = $this->leaveService->update($request->user(), $leaveRequest, $request->validated());

        return $this->success([
            'leave_request' => $leaveRequest,
        ], 'Leave request updated successfully.');
    }

    public function cancel(CancelLeaveRequest $request, LeaveRequestModel $leaveRequest): JsonResponse
    {
        $leaveRequest = $this->leaveService->cancel(
            $request->user(),
            $leaveRequest,
            $request->validated('reason'),
        );

        return $this->success([
            'leave_request' => $leaveRequest,
        ], 'Leave request cancelled successfully.');
    }

    public function approve(Request $request, LeaveRequestModel $leaveRequest): JsonResponse
    {
        $result = $this->leaveService->approve($request->user(), $leaveRequest);

        return $this->success($result, 'Leave request approved successfully.');
    }

    public function reject(RejectLeaveRequest $request, LeaveRequestModel $leaveRequest): JsonResponse
    {
        $leaveRequest = $this->leaveService->reject(
            $request->user(),
            $leaveRequest,
            $request->validated('reason'),
        );

        return $this->success([
            'leave_request' => $leaveRequest,
        ], 'Leave request rejected successfully.');
    }
}
