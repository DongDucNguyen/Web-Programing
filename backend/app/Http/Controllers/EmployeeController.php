<?php

namespace App\Http\Controllers;

use App\Http\Requests\Employees\LockEmployeeRequest;
use App\Http\Requests\Employees\StoreEmployeeRequest;
use App\Http\Requests\Employees\UpdateEmployeeRequest;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class EmployeeController extends Controller
{
    public function __construct(
        private EmployeeService $employeeService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $employees = $this->employeeService->paginateEmployees($request->user(), $request->all());

        return $this->success([
            'items' => $employees->items(),
            'pagination' => [
                'current_page' => $employees->currentPage(),
                'per_page' => $employees->perPage(),
                'total' => $employees->total(),
                'last_page' => $employees->lastPage(),
            ],
        ], 'Employees loaded successfully.');
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $employee = $this->employeeService->createEmployee($request->user(), $request->validated());

        return $this->created([
            'user' => $employee,
        ], 'Employee created successfully.');
    }

    public function update(UpdateEmployeeRequest $request, User $employee): JsonResponse
    {
        $employee = $this->employeeService->updateEmployee($request->user(), $employee, $request->validated());

        return $this->success([
            'user' => $employee,
        ], 'Employee updated successfully.');
    }

    public function lock(LockEmployeeRequest $request, User $employee): JsonResponse
    {
        $employee = $this->employeeService->lockEmployee(
            $request->user(),
            $employee,
            $request->validated('reason'),
        );

        return $this->success([
            'user' => $employee,
        ], 'Employee account locked successfully.');
    }

    public function unlock(Request $request, User $employee): JsonResponse
    {
        $employee = $this->employeeService->unlockEmployee(
            $request->user(),
            $employee,
            $request->input('reason'),
        );

        return $this->success([
            'user' => $employee,
        ], 'Employee account unlocked successfully.');
    }

    public function destroy(Request $request, User $employee): JsonResponse
    {
        $this->employeeService->deleteEmployee($request->user(), $employee);

        return $this->success(null, 'Employee deleted successfully.');
    }

    public function exportUrl(Request $request): JsonResponse
    {
        if ($request->user()->role !== User::ROLE_ADMIN) {
            abort(403, 'Unauthorized.');
        }

        $url = URL::temporarySignedRoute(
            'employees.export.download',
            now()->addMinutes(5)
        );

        return $this->success(['url' => $url], 'Export URL generated.');
    }

    public function downloadExport(Request $request)
    {
        $csv = $this->employeeService->generateCsvExport();

        return response("\xEF\xBB\xBF" . $csv)
            ->header('Content-Type', 'text/csv; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename=nhan_vien.csv');
    }
}
