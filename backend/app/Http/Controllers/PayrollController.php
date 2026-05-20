<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payroll\AdjustPayrollItemRequest;
use App\Http\Requests\Payroll\ListPayrollItemsRequest;
use App\Http\Requests\Payroll\ListPayrollPeriodsRequest;
use App\Http\Requests\Payroll\StorePayrollPeriodRequest;
use App\Models\PayrollRecord;
use App\Services\PayrollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function __construct(
        private PayrollService $payrollService,
    ) {
    }

    public function storePeriod(StorePayrollPeriodRequest $request): JsonResponse
    {
        $period = $this->payrollService->createPeriod($request->user(), $request->validated());

        return $this->created([
            'payroll_period' => $period,
        ], 'Payroll period created successfully.');
    }

    public function indexPeriods(ListPayrollPeriodsRequest $request): JsonResponse
    {
        $periods = $this->payrollService->listPeriods($request->user(), $request->validated());

        return $this->success([
            'items' => $periods->items(),
            'pagination' => [
                'current_page' => $periods->currentPage(),
                'per_page' => $periods->perPage(),
                'total' => $periods->total(),
                'last_page' => $periods->lastPage(),
            ],
        ], 'Payroll periods loaded successfully.');
    }

    public function destroyPeriod(Request $request, PayrollRecord $payrollPeriod): JsonResponse
    {
        $this->payrollService->deletePeriod($request->user(), $payrollPeriod);

        return $this->success(null, 'Payroll period deleted successfully.');
    }

    public function calculate(Request $request, PayrollRecord $payrollPeriod): JsonResponse
    {
        $period = $this->payrollService->calculate($request->user(), $payrollPeriod);

        return $this->success([
            'payroll_period' => $period,
        ], 'Payroll calculated successfully.');
    }

    public function publish(Request $request, PayrollRecord $payrollPeriod): JsonResponse
    {
        $period = $this->payrollService->publish($request->user(), $payrollPeriod);

        return $this->success([
            'payroll_period' => $period,
        ], 'Payroll period published successfully.');
    }

    public function unpublish(Request $request, PayrollRecord $payrollPeriod): JsonResponse
    {
        $period = $this->payrollService->unpublish($request->user(), $payrollPeriod);

        return $this->success([
            'payroll_period' => $period,
        ], 'Payroll period unpublished successfully.');
    }

    public function indexItems(ListPayrollItemsRequest $request, PayrollRecord $payrollPeriod): JsonResponse
    {
        $items = $this->payrollService->listItems($request->user(), $payrollPeriod, $request->validated());

        return $this->success([
            'items' => $items->items(),
            'pagination' => [
                'current_page' => $items->currentPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
                'last_page' => $items->lastPage(),
            ],
        ], 'Payroll items loaded successfully.');
    }

    public function adjustItem(AdjustPayrollItemRequest $request, PayrollRecord $payrollItem): JsonResponse
    {
        $item = $this->payrollService->adjustItem($request->user(), $payrollItem, $request->validated());

        return $this->success([
            'payroll_item' => $item,
        ], 'Payroll item adjusted successfully.');
    }

    public function myPayroll(Request $request): JsonResponse
    {
        $items = $this->payrollService->myPayroll($request->user(), $request->all());

        return $this->success([
            'items' => $items->items(),
            'pagination' => [
                'current_page' => $items->currentPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
                'last_page' => $items->lastPage(),
            ],
        ], 'Your payroll records loaded successfully.');
    }
}
