<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\WorkRecord;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AIController extends Controller
{
    /**
     * Generate an AI weekly report by collecting HR data and calling Gemini.
     */
    public function weeklyReport(Request $request): JsonResponse
    {
        $request->validate([
            'week_start' => 'required|date',
            'week_end'   => 'required|date|after_or_equal:week_start',
            'api_key'    => 'required|string',
        ]);

        $start  = $request->input('week_start');
        $end    = $request->input('week_end');
        $apiKey = $request->input('api_key');

        // ── Collect data ──────────────────────────────────────────────────

        $totalEmployees = User::where('role', 'EMPLOYEE')->where('status', 'ACTIVE')->count();

        $attendances = WorkRecord::attendance()
            ->with('employee:id,full_name,department,position')
            ->whereBetween('work_date', [$start, $end])
            ->get(['employee_id', 'work_date', 'worked_minutes', 'late_minutes', 'overtime_minutes', 'record_status']);

        $totalRecords   = $attendances->count();
        $present        = $attendances->where('record_status', 'PRESENT')->count();
        $late           = $attendances->where('late_minutes', '>', 0)->count();
        $overtime       = $attendances->where('overtime_minutes', '>', 0)->count();
        $totalWorked    = $attendances->sum('worked_minutes');
        $totalLate      = $attendances->sum('late_minutes');
        $totalOvertime  = $attendances->sum('overtime_minutes');

        $leaveRequests = LeaveRequest::whereBetween('start_date', [$start, $end])
            ->orWhereBetween('end_date', [$start, $end])
            ->with('employee:id,full_name,department')
            ->get(['id', 'employee_id', 'leave_type', 'status', 'start_date', 'end_date', 'reason']);

        $pendingLeaves   = $leaveRequests->where('status', 'PENDING')->count();
        $approvedLeaves  = $leaveRequests->where('status', 'APPROVED')->count();
        $rejectedLeaves  = $leaveRequests->where('status', 'REJECTED')->count();

        // Department breakdown
        $deptStats = $attendances->groupBy(fn ($r) => optional($r->employee)->department ?? 'Unknown')
            ->map(fn ($g) => [
                'records'   => $g->count(),
                'present'   => $g->where('record_status', 'PRESENT')->count(),
                'late'      => $g->where('late_minutes', '>', 0)->count(),
                'overtime'  => $g->where('overtime_minutes', '>', 0)->count(),
            ]);

        // ── Build prompt ──────────────────────────────────────────────────

        $prompt = <<<PROMPT
Bạn là một chuyên gia phân tích nhân sự (HR Analytics). Hãy viết một báo cáo phân tích nhân sự tuần hoàn chỉnh, rõ ràng, chuyên nghiệp bằng tiếng Việt dựa trên dữ liệu thực tế dưới đây. Định dạng bằng HTML (dùng thẻ h2, h3, p, ul, li, table, strong, em - KHÔNG dùng markdown).

=== DỮ LIỆU NHÂN SỰ TUẦN {$start} ĐẾN {$end} ===

TỔNG QUAN:
- Tổng nhân viên đang hoạt động: {$totalEmployees} người
- Tổng lượt chấm công ghi nhận: {$totalRecords}
- Có mặt đúng giờ: {$present} lượt
- Đi trễ: {$late} lượt
- Làm thêm giờ: {$overtime} lượt
- Tổng giờ làm: {$totalWorked} phút ≈ {$this->toHours($totalWorked)} giờ
- Tổng thời gian trễ: {$totalLate} phút
- Tổng thời gian OT: {$totalOvertime} phút ≈ {$this->toHours($totalOvertime)} giờ

NGHỈ PHÉP:
- Đơn chờ duyệt: {$pendingLeaves}
- Đơn đã duyệt: {$approvedLeaves}
- Đơn bị từ chối: {$rejectedLeaves}

THỐNG KÊ THEO PHÒNG BAN:
{$this->formatDeptStats($deptStats)}

=== YÊU CẦU BÁO CÁO ===
1. Tóm tắt tổng quan tình hình nhân sự tuần
2. Phân tích điểm tích cực và điểm cần cải thiện
3. Nhận xét theo phòng ban (nếu có dữ liệu)
4. Tình hình nghỉ phép
5. Khuyến nghị cụ thể cho ban quản lý
6. Kết luận

Hãy viết đầy đủ, súc tích, mang tính chuyên nghiệp cao.
PROMPT;

        // ── Call Gemini API ───────────────────────────────────────────────

        $geminiUrl = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$apiKey}";

        $response = Http::withoutVerifying()->timeout(60)->post($geminiUrl, [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature'     => 0.7,
                'maxOutputTokens' => 4096,
            ],
        ]);

        if (! $response->successful()) {
            $body = $response->json();
            \Illuminate\Support\Facades\Log::error('Gemini API Error', ['body' => $body, 'status' => $response->status()]);
            $msg  = $body['error']['message'] ?? 'Không thể kết nối Gemini API';

            return ApiResponse::error(
                message: $msg,
                errorCode: 'GEMINI_ERROR',
                status: 502,
            );
        }

        $result = $response->json('candidates.0.content.parts.0.text');

        if (! $result) {
            return ApiResponse::error(
                message: 'Gemini không trả về nội dung. Thử lại sau.',
                errorCode: 'GEMINI_EMPTY_RESPONSE',
            );
        }

        return ApiResponse::success(['result' => $result], 'Báo cáo AI đã được tạo thành công.');
    }

    // ── Private helpers ───────────────────────────────────────────────────

    private function toHours(int $minutes): string
    {
        return number_format($minutes / 60, 1);
    }

    private function formatDeptStats($stats): string
    {
        $lines = [];
        foreach ($stats as $dept => $s) {
            $lines[] = "  - {$dept}: {$s['records']} lượt chấm công, có mặt: {$s['present']}, trễ: {$s['late']}, OT: {$s['overtime']}";
        }

        return implode("\n", $lines) ?: '  (không có dữ liệu)';
    }
}
