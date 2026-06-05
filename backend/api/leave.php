<?php
/**
 * Leave Requests API — Tạo, Xem, Duyệt, Từ chối, Hủy đơn nghỉ phép
 */

function _leave_with_employee(array $leave): array {
    $emp = find_user((int)$leave['employee_id']);
    $leave['employee'] = $emp ? [
        'id'            => $emp['id'],
        'full_name'     => $emp['full_name'],
        'employee_code' => $emp['employee_code'],
        'department'    => $emp['department'],
    ] : null;
    return $leave;
}

function api_leave_index(): void {
    $user    = require_auth();
    $isAdmin = $user['role'] === 'ADMIN';

    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(max((int)($_GET['per_page'] ?? 15), 1), 100);
    $status  = $_GET['status'] ?? null;
    $empId   = $_GET['employee_id'] ?? null;

    $where  = ['lr.deleted_at IS NULL'];
    $params = [];

    // Nhân viên chỉ thấy đơn của chính mình
    if (!$isAdmin) {
        $where[] = 'lr.employee_id = ?';
        $params[] = (int)$user['id'];
    } elseif ($empId) {
        $where[] = 'lr.employee_id = ?';
        $params[] = (int)$empId;
    }

    if ($status) { $where[] = 'lr.status = ?'; $params[] = strtoupper($status); }

    $whereStr = 'WHERE ' . implode(' AND ', $where);
    $sql = "SELECT lr.* FROM leave_requests lr {$whereStr} ORDER BY lr.created_at DESC";

    $result = paginate_query($sql, $params, $page, $perPage);
    $result['items'] = array_map('_leave_with_employee', $result['items']);

    json_success($result, 'Leave requests loaded.');
}

function api_leave_store(): void {
    $user  = require_auth();
    $body  = get_body();
    $isAdmin = $user['role'] === 'ADMIN';

    $leaveType = $body['leave_type'] ?? 'ANNUAL';
    $startDate = $body['start_date'] ?? '';
    $endDate   = $body['end_date'] ?? '';
    $reason    = trim($body['reason'] ?? '');

    if (!$startDate || !$endDate) json_error('Ngày bắt đầu và kết thúc là bắt buộc.', 'VALIDATION_ERROR', 422);
    if ($endDate < $startDate) json_error('Ngày kết thúc phải sau ngày bắt đầu.', 'INVALID_DATE_RANGE', 422);
    if (!$reason) json_error('Lý do nghỉ phép là bắt buộc.', 'VALIDATION_ERROR', 422);

    // Admin có thể tạo đơn cho nhân viên khác
    $empId = $isAdmin && isset($body['employee_id']) ? (int)$body['employee_id'] : (int)$user['id'];

    $emp = find_user($empId);
    if (!$emp) json_error('Nhân viên không tồn tại.', 'NOT_FOUND', 404);

    // Kiểm tra trùng ngày nghỉ
    $dup = db()->prepare("SELECT id FROM leave_requests WHERE employee_id=? AND status NOT IN ('CANCELLED','REJECTED') AND deleted_at IS NULL AND NOT (end_date < ? OR start_date > ?)");
    $dup->execute([$empId, $startDate, $endDate]);
    if ($dup->fetch()) json_error('Đã có đơn nghỉ phép trong khoảng thời gian này.', 'LEAVE_OVERLAP', 422);

    $stmt = db()->prepare('
        INSERT INTO leave_requests (employee_id, leave_type, start_date, end_date, reason, status, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, "PENDING", NOW(), NOW())
    ');
    $stmt->execute([$empId, $leaveType, $startDate, $endDate, $reason]);
    $newId = (int)db()->lastInsertId();

    $leave = db()->prepare('SELECT * FROM leave_requests WHERE id = ?');
    $leave->execute([$newId]);
    $rec = _leave_with_employee($leave->fetch());

    audit('leave.created', (int)$user['id'], $user['full_name'] ?? '', 'leave_requests', $newId, 'Leave request created', "{$emp['full_name']}: {$startDate} → {$endDate}");
    json_success(['leave_request' => $rec], 'Đơn nghỉ phép đã được tạo.', 201);
}

function api_leave_update(string $id): void {
    $user    = require_auth();
    $leaveId = (int)$id;
    $body    = get_body();

    $stmt = db()->prepare('SELECT * FROM leave_requests WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$leaveId]);
    $leave = $stmt->fetch();
    if (!$leave) json_error('Đơn nghỉ phép không tồn tại.', 'NOT_FOUND', 404);

    // Nhân viên chỉ sửa đơn của mình khi PENDING
    if ($user['role'] !== 'ADMIN') {
        if ((int)$leave['employee_id'] !== (int)$user['id']) json_error('Không có quyền truy cập.', 'FORBIDDEN', 403);
        if ($leave['status'] !== 'PENDING') json_error('Chỉ có thể chỉnh sửa đơn đang chờ duyệt.', 'NOT_PENDING', 422);
    }

    $allowed = ['leave_type','start_date','end_date','reason'];
    $sets    = [];
    $params  = [];
    foreach ($allowed as $f) {
        if (isset($body[$f])) { $sets[] = "{$f} = ?"; $params[] = $body[$f]; }
    }
    if (empty($sets)) json_error('Không có dữ liệu để cập nhật.', 'NO_DATA', 422);

    $sets[] = 'updated_at = NOW()';
    $params[] = $leaveId;
    db()->prepare('UPDATE leave_requests SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);

    $updated = db()->prepare('SELECT * FROM leave_requests WHERE id = ?');
    $updated->execute([$leaveId]);
    $rec = _leave_with_employee($updated->fetch());
    json_success(['leave_request' => $rec], 'Đơn nghỉ phép đã được cập nhật.');
}

function api_leave_cancel(string $id): void {
    $user    = require_auth();
    $leaveId = (int)$id;

    $stmt = db()->prepare('SELECT * FROM leave_requests WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$leaveId]);
    $leave = $stmt->fetch();
    if (!$leave) json_error('Đơn nghỉ phép không tồn tại.', 'NOT_FOUND', 404);

    if ($user['role'] !== 'ADMIN' && (int)$leave['employee_id'] !== (int)$user['id']) {
        json_error('Không có quyền hủy đơn này.', 'FORBIDDEN', 403);
    }
    if ($leave['status'] !== 'PENDING') json_error('Chỉ có thể hủy đơn đang chờ duyệt.', 'NOT_PENDING', 422);

    db()->prepare("UPDATE leave_requests SET status='CANCELLED', updated_at=NOW() WHERE id=?")->execute([$leaveId]);
    audit('leave.cancelled', (int)$user['id'], $user['full_name'] ?? '', 'leave_requests', $leaveId, 'Leave cancelled', '');

    $updated = db()->prepare('SELECT * FROM leave_requests WHERE id = ?');
    $updated->execute([$leaveId]);
    json_success(['leave_request' => _leave_with_employee($updated->fetch())], 'Đơn nghỉ phép đã bị hủy.');
}

function api_leave_approve(string $id): void {
    $user    = require_auth();
    require_admin($user);
    $leaveId = (int)$id;

    $stmt = db()->prepare('SELECT * FROM leave_requests WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$leaveId]);
    $leave = $stmt->fetch();
    if (!$leave) json_error('Đơn nghỉ phép không tồn tại.', 'NOT_FOUND', 404);
    if ($leave['status'] !== 'PENDING') json_error('Chỉ có thể duyệt đơn đang chờ duyệt.', 'NOT_PENDING', 422);

    db()->prepare("UPDATE leave_requests SET status='APPROVED', approved_by=?, updated_at=NOW() WHERE id=?")->execute([$user['id'], $leaveId]);
    audit('leave.approved', (int)$user['id'], $user['full_name'] ?? '', 'leave_requests', $leaveId, 'Leave approved', '');

    $updated = db()->prepare('SELECT * FROM leave_requests WHERE id = ?');
    $updated->execute([$leaveId]);
    json_success(['leave_request' => _leave_with_employee($updated->fetch())], 'Đơn nghỉ phép đã được duyệt.');
}

function api_leave_reject(string $id): void {
    $user    = require_auth();
    require_admin($user);
    $leaveId = (int)$id;
    $body    = get_body();

    $stmt = db()->prepare('SELECT * FROM leave_requests WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$leaveId]);
    $leave = $stmt->fetch();
    if (!$leave) json_error('Đơn nghỉ phép không tồn tại.', 'NOT_FOUND', 404);
    if ($leave['status'] !== 'PENDING') json_error('Chỉ có thể từ chối đơn đang chờ duyệt.', 'NOT_PENDING', 422);

    $reason = trim($body['reason'] ?? '');
    if (!$reason) json_error('Lý do từ chối là bắt buộc.', 'REASON_REQUIRED', 422);

    db()->prepare("UPDATE leave_requests SET status='REJECTED', rejection_reason=?, updated_at=NOW() WHERE id=?")->execute([$reason, $leaveId]);
    audit('leave.rejected', (int)$user['id'], $user['full_name'] ?? '', 'leave_requests', $leaveId, 'Leave rejected', $reason);

    $updated = db()->prepare('SELECT * FROM leave_requests WHERE id = ?');
    $updated->execute([$leaveId]);
    json_success(['leave_request' => _leave_with_employee($updated->fetch())], 'Đơn nghỉ phép đã bị từ chối.');
}

