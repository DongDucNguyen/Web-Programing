<?php
/**
 * AI Weekly Report — Gọi Google Gemini API
 * Giống hệt AIController Laravel nhưng bằng PHP thuần
 */

function api_ai_weekly_report(): void {
    $user = require_auth();
    $body = get_body();

    $start  = $body['week_start'] ?? '';
    $end    = $body['week_end'] ?? '';
    $apiKey = trim($body['api_key'] ?? '');

    if (!$start || !$end) json_error('week_start và week_end là bắt buộc.', 'VALIDATION_ERROR', 422);
    if (!$apiKey)         json_error('api_key là bắt buộc.', 'VALIDATION_ERROR', 422);
    if ($end < $start)    json_error('week_end phải sau week_start.', 'INVALID_DATE_RANGE', 422);

    // ── Thu thập dữ liệu từ database ──────────────────────────
    $totalEmp = db()->query("SELECT COUNT(*) FROM users WHERE role='EMPLOYEE' AND status='ACTIVE' AND deleted_at IS NULL")->fetchColumn();

    $attStmt = db()->prepare("
        SELECT wr.employee_id, wr.worked_minutes, wr.late_minutes, wr.overtime_minutes, wr.record_status, u.department
        FROM work_records wr
        LEFT JOIN users u ON u.id = wr.employee_id
        WHERE wr.record_type='ATTENDANCE' AND wr.work_date BETWEEN ? AND ? AND wr.deleted_at IS NULL
    ");
    $attStmt->execute([$start, $end]);
    $attendances = $attStmt->fetchAll();

    $totalRecords  = count($attendances);
    $present       = count(array_filter($attendances, fn($r) => $r['record_status'] === 'PRESENT'));
    $late          = count(array_filter($attendances, fn($r) => $r['late_minutes'] > 0));
    $overtime      = count(array_filter($attendances, fn($r) => $r['overtime_minutes'] > 0));
    $totalWorked   = array_sum(array_column($attendances, 'worked_minutes'));
    $totalLate     = array_sum(array_column($attendances, 'late_minutes'));
    $totalOvertime = array_sum(array_column($attendances, 'overtime_minutes'));

    // Thống kê theo phòng ban
    $deptStats = [];
    foreach ($attendances as $r) {
        $dept = $r['department'] ?: 'Chưa phân phòng';
        if (!isset($deptStats[$dept])) $deptStats[$dept] = ['records' => 0, 'present' => 0, 'late' => 0, 'overtime' => 0];
        $deptStats[$dept]['records']++;
        if ($r['record_status'] === 'PRESENT') $deptStats[$dept]['present']++;
        if ($r['late_minutes'] > 0) $deptStats[$dept]['late']++;
        if ($r['overtime_minutes'] > 0) $deptStats[$dept]['overtime']++;
    }

    $leaveStmt = db()->prepare("SELECT status FROM leave_requests WHERE deleted_at IS NULL AND (start_date BETWEEN ? AND ? OR end_date BETWEEN ? AND ?)");
    $leaveStmt->execute([$start, $end, $start, $end]);
    $leaves      = $leaveStmt->fetchAll();
    $pendingLeave = count(array_filter($leaves, fn($l) => $l['status'] === 'PENDING'));
    $approvedLeave= count(array_filter($leaves, fn($l) => $l['status'] === 'APPROVED'));
    $rejectedLeave= count(array_filter($leaves, fn($l) => $l['status'] === 'REJECTED'));

    // Format dept stats thành text
    $deptText = '';
    foreach ($deptStats as $dept => $s) {
        $deptText .= "  - {$dept}: {$s['records']} lượt chấm công, có mặt: {$s['present']}, trễ: {$s['late']}, OT: {$s['overtime']}\n";
    }
    if (!$deptText) $deptText = '  (không có dữ liệu)';

    $workedHours   = number_format($totalWorked / 60, 1);
    $overtimeHours = number_format($totalOvertime / 60, 1);

    // ── Build prompt tiếng Việt ────────────────────────────────
    $prompt = <<<PROMPT
Bạn là một chuyên gia phân tích nhân sự (HR Analytics). Hãy viết một báo cáo phân tích nhân sự tuần hoàn chỉnh, rõ ràng, chuyên nghiệp bằng tiếng Việt dựa trên dữ liệu thực tế dưới đây. Định dạng bằng HTML (dùng thẻ h2, h3, p, ul, li, table, strong, em - KHÔNG dùng markdown).

=== DỮ LIỆU NHÂN SỰ TUẦN {$start} ĐẾN {$end} ===

TỔNG QUAN:
- Tổng nhân viên đang hoạt động: {$totalEmp} người
- Tổng lượt chấm công ghi nhận: {$totalRecords}
- Có mặt đúng giờ: {$present} lượt
- Đi trễ: {$late} lượt
- Làm thêm giờ: {$overtime} lượt
- Tổng giờ làm: {$totalWorked} phút ≈ {$workedHours} giờ
- Tổng thời gian trễ: {$totalLate} phút
- Tổng thời gian OT: {$totalOvertime} phút ≈ {$overtimeHours} giờ

NGHỈ PHÉP:
- Đơn chờ duyệt: {$pendingLeave}
- Đơn đã duyệt: {$approvedLeave}
- Đơn bị từ chối: {$rejectedLeave}

THỐNG KÊ THEO PHÒNG BAN:
{$deptText}

=== YÊU CẦU BÁO CÁO ===
1. Tóm tắt tổng quan tình hình nhân sự tuần
2. Phân tích điểm tích cực và điểm cần cải thiện
3. Nhận xét theo phòng ban (nếu có dữ liệu)
4. Tình hình nghỉ phép
5. Khuyến nghị cụ thể cho ban quản lý
6. Kết luận

Hãy viết đầy đủ, súc tích, mang tính chuyên nghiệp cao.
PROMPT;

    // ── Gọi Gemini API ─────────────────────────────────────────
    $geminiUrl = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$apiKey}";
    $payload   = json_encode([
        'contents'        => [['parts' => [['text' => $prompt]]]],
        'generationConfig'=> ['temperature' => 0.7, 'maxOutputTokens' => 4096],
    ]);

    $ch = curl_init($geminiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_SSL_VERIFYPEER => false, // Cho môi trường local
    ]);
    $response   = curl_exec($ch);
    $httpCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError  = curl_error($ch);
    curl_close($ch);

    if ($curlError) json_error('Lỗi kết nối Gemini: ' . $curlError, 'CURL_ERROR', 502);

    $json = json_decode($response, true);

    if ($httpCode !== 200) {
        $msg = $json['error']['message'] ?? 'Không thể kết nối Gemini API';
        json_error($msg, 'GEMINI_ERROR', 502);
    }

    $result = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!$result) json_error('Gemini không trả về nội dung. Thử lại sau.', 'GEMINI_EMPTY', 500);

    json_success(['result' => $result], 'Báo cáo AI đã được tạo thành công.');
}

