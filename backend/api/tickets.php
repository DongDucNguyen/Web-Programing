<?php
/**
 * Tickets & Audit Logs API
 */

function _ticket_with_employee(array $t): array {
    $emp = find_user((int)($t['employee_id'] ?? 0));
    $t['employee'] = $emp ? [
        'id'            => $emp['id'],
        'full_name'     => $emp['full_name'],
        'employee_code' => $emp['employee_code'],
        'department'    => $emp['department'],
    ] : null;
    return $t;
}

// ── Tickets ───────────────────────────────────────────────────

function api_ticket_index(): void {
    $user    = require_auth();
    $isAdmin = $user['role'] === 'ADMIN';

    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(max((int)($_GET['per_page'] ?? 15), 1), 100);
    $status  = $_GET['status'] ?? null;
    $search  = trim($_GET['q'] ?? '');

    $where  = ["sr.record_type = 'TICKET'", "sr.deleted_at IS NULL"];
    $params = [];

    if (!$isAdmin) {
        $where[] = 'sr.employee_id = ?';
        $params[] = (int)$user['id'];
    }
    if ($status) { $where[] = 'sr.status = ?'; $params[] = strtoupper($status); }
    if ($search) {
        $like = '%' . $search . '%';
        $where[] = '(sr.title LIKE ? OR sr.description LIKE ?)';
        array_push($params, $like, $like);
    }

    $whereStr = 'WHERE ' . implode(' AND ', $where);
    $sql = "SELECT sr.* FROM system_records sr {$whereStr} ORDER BY sr.created_at DESC";

    $result = paginate_query($sql, $params, $page, $perPage);
    $result['items'] = array_map('_ticket_with_employee', $result['items']);
    json_success($result, 'Tickets loaded.');
}

function api_ticket_store(): void {
    $user = require_auth();
    $body = get_body();

    $title       = trim($body['title'] ?? '');
    $description = trim($body['description'] ?? '');
    $priority    = strtoupper($body['priority'] ?? 'MEDIUM');

    if (!$title || !$description) json_error('Tiêu đề và mô tả là bắt buộc.', 'VALIDATION_ERROR', 422);
    if (!in_array($priority, ['LOW','MEDIUM','HIGH','URGENT'])) $priority = 'MEDIUM';

    $stmt = db()->prepare("
        INSERT INTO system_records (record_type, employee_id, actor_id, actor_name, title, description, status, priority, action, created_at, updated_at)
        VALUES ('TICKET', ?, ?, ?, ?, ?, 'OPEN', ?, 'ticket.created', NOW(), NOW())
    ");
    $stmt->execute([$user['id'], $user['id'], $user['full_name'] ?? '', $title, $description, $priority]);
    $newId = (int)db()->lastInsertId();

    $ticket = db()->prepare('SELECT * FROM system_records WHERE id = ?');
    $ticket->execute([$newId]);
    $rec = _ticket_with_employee($ticket->fetch());

    audit('ticket.created', (int)$user['id'], $user['full_name'] ?? '', 'system_records', $newId, 'Ticket created', $title);
    json_success(['ticket' => $rec], 'Ticket đã được tạo.', 201);
}

function api_ticket_show(string $id): void {
    $user     = require_auth();
    $ticketId = (int)$id;

    $stmt = db()->prepare("SELECT * FROM system_records WHERE id = ? AND record_type = 'TICKET' AND deleted_at IS NULL");
    $stmt->execute([$ticketId]);
    $ticket = $stmt->fetch();
    if (!$ticket) json_error('Ticket không tồn tại.', 'NOT_FOUND', 404);

    // Nhân viên chỉ xem ticket của mình
    if ($user['role'] !== 'ADMIN' && (int)$ticket['employee_id'] !== (int)$user['id']) {
        json_error('Không có quyền truy cập.', 'FORBIDDEN', 403);
    }

    json_success(['ticket' => _ticket_with_employee($ticket)], 'Ticket loaded.');
}

function api_ticket_update_status(string $id): void {
    $user     = require_auth();
    require_admin($user);
    $ticketId = (int)$id;
    $body     = get_body();

    $stmt = db()->prepare("SELECT * FROM system_records WHERE id = ? AND record_type = 'TICKET' AND deleted_at IS NULL");
    $stmt->execute([$ticketId]);
    $ticket = $stmt->fetch();
    if (!$ticket) json_error('Ticket không tồn tại.', 'NOT_FOUND', 404);

    $status = strtoupper($body['status'] ?? '');
    if (!in_array($status, ['OPEN','IN_PROGRESS','CLOSED'])) json_error('Trạng thái không hợp lệ.', 'INVALID_STATUS', 422);

    db()->prepare("UPDATE system_records SET status=?, updated_at=NOW() WHERE id=?")->execute([$status, $ticketId]);

    $updated = db()->prepare('SELECT * FROM system_records WHERE id = ?');
    $updated->execute([$ticketId]);
    $rec = _ticket_with_employee($updated->fetch());

    audit('ticket.status_updated', (int)$user['id'], $user['full_name'] ?? '', 'system_records', $ticketId, 'Ticket status updated', "Status: {$status}");
    json_success(['ticket' => $rec], 'Trạng thái ticket đã được cập nhật.');
}

function api_ticket_resolve(string $id): void {
    $user     = require_auth();
    require_admin($user);
    $ticketId = (int)$id;
    $body     = get_body();

    $stmt = db()->prepare("SELECT * FROM system_records WHERE id = ? AND record_type = 'TICKET' AND deleted_at IS NULL");
    $stmt->execute([$ticketId]);
    $ticket = $stmt->fetch();
    if (!$ticket) json_error('Ticket không tồn tại.', 'NOT_FOUND', 404);

    $resolution = trim($body['resolution'] ?? '');

    db()->prepare("UPDATE system_records SET status='CLOSED', description=CONCAT(description, '\n\n[Giải quyết]: ', ?), updated_at=NOW() WHERE id=?")->execute([$resolution ?: 'Đã giải quyết.', $ticketId]);

    $updated = db()->prepare('SELECT * FROM system_records WHERE id = ?');
    $updated->execute([$ticketId]);
    $rec = _ticket_with_employee($updated->fetch());

    audit('ticket.resolved', (int)$user['id'], $user['full_name'] ?? '', 'system_records', $ticketId, 'Ticket resolved', $resolution);
    json_success(['ticket' => $rec], 'Ticket đã được giải quyết.');
}

// ── Audit Logs ────────────────────────────────────────────────

function api_audit_logs(): void {
    $user = require_auth();
    require_admin($user);

    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(max((int)($_GET['per_page'] ?? 20), 1), 100);
    $action  = trim($_GET['action'] ?? '');
    $empId   = $_GET['employee_id'] ?? null;
    $dateFrom= $_GET['date_from'] ?? null;
    $dateTo  = $_GET['date_to'] ?? null;

    $where  = ["sr.record_type = 'AUDIT_LOG'"];
    $params = [];

    if ($action) { $where[] = 'sr.action LIKE ?'; $params[] = '%' . $action . '%'; }
    if ($empId)  { $where[] = 'sr.actor_id = ?';  $params[] = (int)$empId; }
    if ($dateFrom) { $where[] = 'DATE(sr.created_at) >= ?'; $params[] = $dateFrom; }
    if ($dateTo)   { $where[] = 'DATE(sr.created_at) <= ?'; $params[] = $dateTo; }

    $whereStr = 'WHERE ' . implode(' AND ', $where);
    $sql = "SELECT sr.* FROM system_records sr {$whereStr} ORDER BY sr.created_at DESC";

    $result = paginate_query($sql, $params, $page, $perPage);
    json_success($result, 'Audit logs loaded.');
}

