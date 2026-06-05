<?php
/**
 * Attendance API — Index, Manual, Import, Adjust
 */

function _att_with_employee(array $record): array {
    $emp = find_user((int)$record['employee_id']);
    $record['employee'] = $emp ? [
        'id'            => $emp['id'],
        'full_name'     => $emp['full_name'],
        'employee_code' => $emp['employee_code'],
        'department'    => $emp['department'],
        'position'      => $emp['position'],
    ] : null;
    return $record;
}

function api_att_index(): void {
    $user    = require_auth();
    require_admin($user);

    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(max((int)($_GET['per_page'] ?? 20), 1), 100);
    $empId   = $_GET['employee_id'] ?? null;
    $status  = $_GET['status'] ?? null;
    $dateFrom= $_GET['date_from'] ?? null;
    $dateTo  = $_GET['date_to'] ?? null;
    $search  = trim($_GET['q'] ?? '');

    $where  = ["wr.record_type = 'ATTENDANCE'", "wr.deleted_at IS NULL"];
    $params = [];

    if ($empId) { $where[] = 'wr.employee_id = ?'; $params[] = (int)$empId; }
    if ($status) { $where[] = 'wr.record_status = ?'; $params[] = strtoupper($status); }
    if ($dateFrom) { $where[] = 'wr.work_date >= ?'; $params[] = $dateFrom; }
    if ($dateTo)   { $where[] = 'wr.work_date <= ?'; $params[] = $dateTo; }
    if ($search) {
        $like = '%' . $search . '%';
        $where[] = '(u.full_name LIKE ? OR u.employee_code LIKE ? OR wr.note LIKE ?)';
        array_push($params, $like, $like, $like);
    }

    $whereStr = 'WHERE ' . implode(' AND ', $where);
    $sql = "SELECT wr.* FROM work_records wr LEFT JOIN users u ON u.id = wr.employee_id {$whereStr} ORDER BY wr.work_date DESC, wr.id DESC";

    $result = paginate_query($sql, $params, $page, $perPage);
    $result['items'] = array_map('_att_with_employee', $result['items']);

    json_success($result, 'Attendance records loaded.');
}

function api_att_me(): void {
    $user    = require_auth();

    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(max((int)($_GET['per_page'] ?? 15), 1), 100);
    $dateFrom= $_GET['date_from'] ?? null;
    $dateTo  = $_GET['date_to'] ?? null;

    $where  = ["record_type = 'ATTENDANCE'", "employee_id = ?", "deleted_at IS NULL"];
    $params = [(int)$user['id']];

    if ($dateFrom) { $where[] = 'work_date >= ?'; $params[] = $dateFrom; }
    if ($dateTo)   { $where[] = 'work_date <= ?'; $params[] = $dateTo; }

    $whereStr = 'WHERE ' . implode(' AND ', $where);
    $sql = "SELECT * FROM work_records {$whereStr} ORDER BY work_date DESC, id DESC";

    $result = paginate_query($sql, $params, $page, $perPage);
    json_success($result, 'My attendance loaded.');
}

function api_att_manual(): void {
    $user = require_auth();
    require_admin($user);
    $body = get_body();

    $empId      = (int)($body['employee_id'] ?? 0);
    $workDate   = trim($body['work_date'] ?? '');
    $checkInAt  = isset($body['check_in_at'])  && $body['check_in_at']  !== '' ? $body['check_in_at']  : null;
    $checkOutAt = isset($body['check_out_at']) && $body['check_out_at'] !== '' ? $body['check_out_at'] : null;
    $manualStatus = $body['record_status'] ?? null;

    if (!$empId || !$workDate) json_error('employee_id và work_date là bắt buộc.', 'VALIDATION_ERROR', 422);

    $emp = find_user($empId);
    if (!$emp) json_error('Nhân viên không tồn tại.', 'NOT_FOUND', 404);

    // Kiểm tra trùng
    $dup = db()->prepare("SELECT id FROM work_records WHERE record_type='ATTENDANCE' AND employee_id=? AND DATE(work_date)=? AND deleted_at IS NULL");
    $dup->execute([$empId, $workDate]);
    if ($dup->fetch()) json_error("Chấm công ngày {$workDate} đã tồn tại cho nhân viên này.", 'ATTENDANCE_DUPLICATE', 422);

    // Tìm ca phân công (nếu có)
    $assignment = null;
    $asgStmt = db()->prepare("SELECT * FROM work_records WHERE record_type='ASSIGNMENT' AND employee_id=? AND DATE(work_date)=? AND record_status='ASSIGNED' AND deleted_at IS NULL LIMIT 1");
    $asgStmt->execute([$empId, $workDate]);
    $assignment = $asgStmt->fetch() ?: null;

    // Kiểm tra nghỉ phép
    $leaveStmt = db()->prepare("SELECT id FROM leave_requests WHERE employee_id=? AND status='APPROVED' AND start_date<=? AND end_date>=? LIMIT 1");
    $leaveStmt->execute([$empId, $workDate, $workDate]);
    $onLeave = (bool)$leaveStmt->fetch();

    $calc = calculate_attendance(
        $checkInAt, $checkOutAt,
        $assignment['start_time'] ?? null, $assignment['end_time'] ?? null,
        (int)($assignment['break_minutes'] ?? 0)
    );

    $recordStatus = $manualStatus ?: ($onLeave ? 'ON_LEAVE' : derive_attendance_status($calc));

    $stmt = db()->prepare('
        INSERT INTO work_records (record_type, parent_id, employee_id, work_date, shift_name, start_time, end_time, break_minutes, record_status, check_in_at, check_out_at, worked_minutes, late_minutes, overtime_minutes, is_night_shift, source, note, created_by, created_at, updated_at)
        VALUES ("ATTENDANCE", ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "MANUAL", ?, ?, NOW(), NOW())
    ');
    $stmt->execute([
        $assignment['id'] ?? null,
        $empId, $workDate,
        $assignment['shift_name'] ?? ($body['shift_name'] ?? null),
        $assignment['start_time'] ?? null,
        $assignment['end_time']   ?? null,
        $assignment['break_minutes'] ?? 0,
        $recordStatus,
        $checkInAt, $checkOutAt,
        $calc['worked_minutes'], $calc['late_minutes'], $calc['overtime_minutes'],
        (int)($assignment['is_night_shift'] ?? 0),
        trim($body['note'] ?? ''),
        $user['id'],
    ]);

    $newId  = (int)db()->lastInsertId();
    $record = db()->prepare('SELECT * FROM work_records WHERE id = ?');
    $record->execute([$newId]);
    $rec    = _att_with_employee($record->fetch());

    audit('attendance.manual_created', (int)$user['id'], $user['full_name'] ?? '', 'work_records', $newId, 'Manual attendance created', "Created for {$emp['full_name']} on {$workDate}");
    json_success(['attendance' => $rec], 'Chấm công thủ công đã được tạo.', 201);
}

function api_att_import(): void {
    $user = require_auth();
    require_admin($user);
    $body = get_body();
    $rows = $body['rows'] ?? [];

    $imported = [];
    $errors   = [];

    foreach ($rows as $i => $row) {
        try {
            $empId    = (int)($row['employee_id'] ?? 0);
            $workDate = trim($row['work_date'] ?? '');
            $checkIn  = ($row['check_in_at'] ?? null) ?: null;
            $checkOut = ($row['check_out_at'] ?? null) ?: null;

            if (!$empId || !$workDate) {
                $errors[] = ['row' => $i + 1, 'message' => 'Thiếu employee_id hoặc work_date.'];
                continue;
            }

            // Kiểm tra trùng
            $dup = db()->prepare("SELECT id FROM work_records WHERE record_type='ATTENDANCE' AND employee_id=? AND DATE(work_date)=? AND deleted_at IS NULL");
            $dup->execute([$empId, $workDate]);
            if ($dup->fetch()) {
                $errors[] = ['row' => $i + 1, 'message' => "Đã có chấm công ngày {$workDate} cho NV ID {$empId}."];
                continue;
            }

            $calc         = calculate_attendance($checkIn, $checkOut);
            $recordStatus = derive_attendance_status($calc);

            $stmt = db()->prepare('
                INSERT INTO work_records (record_type, employee_id, work_date, record_status, check_in_at, check_out_at, worked_minutes, late_minutes, overtime_minutes, source, created_by, created_at, updated_at)
                VALUES ("ATTENDANCE", ?, ?, ?, ?, ?, ?, ?, ?, "IMPORT", ?, NOW(), NOW())
            ');
            $stmt->execute([$empId, $workDate, $recordStatus, $checkIn, $checkOut, $calc['worked_minutes'], $calc['late_minutes'], $calc['overtime_minutes'], $user['id']]);
            $imported[] = (int)db()->lastInsertId();

        } catch (\Throwable $e) {
            $errors[] = ['row' => $i + 1, 'message' => $e->getMessage()];
        }
    }

    if (count($imported) > 0) {
        audit('attendance.imported', (int)$user['id'], $user['full_name'] ?? '', '', null, 'Attendance imported', count($imported) . ' records imported.');
    }

    json_success([
        'imported_count' => count($imported),
        'error_count'    => count($errors),
        'errors'         => $errors,
    ], 'Import hoàn thành.');
}

function api_att_adjust(string $id): void {
    $user   = require_auth();
    require_admin($user);
    $attId  = (int)$id;
    $body   = get_body();

    $stmt = db()->prepare("SELECT * FROM work_records WHERE id = ? AND record_type = 'ATTENDANCE' AND deleted_at IS NULL");
    $stmt->execute([$attId]);
    $att = $stmt->fetch();

    if (!$att) json_error('Bản ghi chấm công không tồn tại.', 'NOT_FOUND', 404);

    $reason = trim($body['reason'] ?? '');
    if (!$reason) json_error('Lý do điều chỉnh là bắt buộc.', 'ADJUSTMENT_REASON_REQUIRED', 422);

    $checkIn  = $body['check_in_at']  ?? $att['check_in_at'];
    $checkOut = $body['check_out_at'] ?? $att['check_out_at'];

    $calc   = calculate_attendance($checkIn, $checkOut, $att['start_time'], $att['end_time'], (int)($att['break_minutes'] ?? 0));
    $status = $body['record_status'] ?? derive_attendance_status($calc);

    db()->prepare('
        UPDATE work_records SET check_in_at=?, check_out_at=?, worked_minutes=?, late_minutes=?, overtime_minutes=?, record_status=?, note=?, updated_at=NOW() WHERE id=?
    ')->execute([$checkIn, $checkOut, $calc['worked_minutes'], $calc['late_minutes'], $calc['overtime_minutes'], $status, $reason, $attId]);

    $updated = db()->prepare('SELECT * FROM work_records WHERE id = ?');
    $updated->execute([$attId]);
    $rec = _att_with_employee($updated->fetch());

    audit('attendance.adjusted', (int)$user['id'], $user['full_name'] ?? '', 'work_records', $attId, 'Attendance adjusted', "Reason: {$reason}");
    json_success(['attendance' => $rec], 'Chấm công đã được điều chỉnh.');
}

