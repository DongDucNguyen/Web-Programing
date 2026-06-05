<?php
/**
 * Payroll API — Kỳ lương, Tính lương, Publish, Phiếu lương nhân viên
 */

function _pay_with_employee(array $item): array {
    $emp = find_user((int)($item['employee_id'] ?? 0));
    $item['employee'] = $emp ? [
        'id'            => $emp['id'],
        'full_name'     => $emp['full_name'],
        'employee_code' => $emp['employee_code'],
        'department'    => $emp['department'],
        'position'      => $emp['position'],
    ] : null;
    return $item;
}

// ── Payroll Periods (Kỳ lương) ────────────────────────────────

function api_pay_index_periods(): void {
    $user    = require_auth();
    $isAdmin = $user['role'] === 'ADMIN';

    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(max((int)($_GET['per_page'] ?? 15), 1), 100);
    $status  = $_GET['status'] ?? null;
    $search  = trim($_GET['q'] ?? '');

    $where  = ["pr.record_type = 'PERIOD'"];
    $params = [];

    if ($status) { $where[] = 'pr.status = ?'; $params[] = strtoupper($status); }
    if ($search) { $where[] = 'pr.name LIKE ?'; $params[] = '%' . $search . '%'; }

    // Nhân viên chỉ thấy kỳ lương PUBLISHED
    if (!$isAdmin) { $where[] = "pr.status = 'PUBLISHED'"; }

    $whereStr = 'WHERE ' . implode(' AND ', $where);
    $sql = "SELECT pr.*, (SELECT COUNT(*) FROM payroll_records WHERE parent_id = pr.id AND record_type = 'ITEM') AS children_count FROM payroll_records pr {$whereStr} ORDER BY pr.period_start DESC, pr.id DESC";

    $result = paginate_query($sql, $params, $page, $perPage);
    json_success($result, 'Payroll periods loaded.');
}

function api_pay_store_period(): void {
    $user = require_auth();
    require_admin($user);
    $body = get_body();

    $name  = trim($body['name'] ?? '');
    $start = $body['period_start'] ?? '';
    $end   = $body['period_end'] ?? '';

    if (!$name || !$start || !$end) json_error('Tên, ngày bắt đầu và ngày kết thúc là bắt buộc.', 'VALIDATION_ERROR', 422);
    if ($end < $start) json_error('Ngày kết thúc phải sau ngày bắt đầu.', 'INVALID_DATE_RANGE', 422);

    $stmt = db()->prepare("INSERT INTO payroll_records (record_type, name, period_start, period_end, status, created_by, created_at, updated_at) VALUES ('PERIOD', ?, ?, ?, 'DRAFT', ?, NOW(), NOW())");
    $stmt->execute([$name, $start, $end, $user['id']]);
    $newId = (int)db()->lastInsertId();

    $period = db()->prepare('SELECT * FROM payroll_records WHERE id = ?');
    $period->execute([$newId]);
    $rec = $period->fetch();

    audit('payroll.period_created', (int)$user['id'], $user['full_name'] ?? '', 'payroll_records', $newId, 'Payroll period created', $name);
    json_success(['period' => $rec], 'Kỳ lương đã được tạo.', 201);
}

function api_pay_destroy_period(string $id): void {
    $user     = require_auth();
    require_admin($user);
    $periodId = (int)$id;

    $period = db()->prepare("SELECT * FROM payroll_records WHERE id = ? AND record_type = 'PERIOD'");
    $period->execute([$periodId]);
    $p = $period->fetch();

    if (!$p) json_error('Kỳ lương không tồn tại.', 'NOT_FOUND', 404);
    if ($p['status'] === 'PUBLISHED') json_error('Không thể xóa kỳ lương đã được công bố.', 'PERIOD_PUBLISHED', 422);

    // Xóa các phiếu lương con
    db()->prepare("DELETE FROM payroll_records WHERE parent_id = ? AND record_type = 'ITEM'")->execute([$periodId]);
    db()->prepare('DELETE FROM payroll_records WHERE id = ?')->execute([$periodId]);

    audit('payroll.period_deleted', (int)$user['id'], $user['full_name'] ?? '', 'payroll_records', $periodId, 'Payroll period deleted', $p['name']);
    json_success(null, 'Kỳ lương đã bị xóa.');
}

function api_pay_calculate(string $id): void {
    $user     = require_auth();
    require_admin($user);
    $periodId = (int)$id;

    $period = db()->prepare("SELECT * FROM payroll_records WHERE id = ? AND record_type = 'PERIOD'");
    $period->execute([$periodId]);
    $p = $period->fetch();

    if (!$p) json_error('Kỳ lương không tồn tại.', 'NOT_FOUND', 404);
    if (!in_array($p['status'], ['DRAFT','CALCULATED'])) json_error('Chỉ có thể tính lương cho kỳ đang ở trạng thái DRAFT hoặc CALCULATED.', 'INVALID_STATUS', 422);

    // Xóa items cũ (tính lại)
    db()->prepare("DELETE FROM payroll_records WHERE parent_id = ? AND record_type = 'ITEM'")->execute([$periodId]);

    // Lấy tất cả nhân viên ACTIVE
    $empStmt = db()->prepare("SELECT * FROM users WHERE status = 'ACTIVE' AND deleted_at IS NULL");
    $empStmt->execute();
    $employees = $empStmt->fetchAll();

    $totalBase = $totalOT = $totalAllow = $totalDeduct = $totalFinal = 0;

    foreach ($employees as $emp) {
        $item = _calculate_payroll_for_employee($emp, $p['period_start'], $p['period_end']);

        db()->prepare("
            INSERT INTO payroll_records (parent_id, record_type, employee_id, name, period_start, period_end, status, base_amount, overtime_amount, allowance_amount, deduction_amount, final_amount, calculation_snapshot_json, created_by, created_at, updated_at)
            VALUES (?, 'ITEM', ?, ?, ?, ?, 'READY', ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ")->execute([
            $periodId,
            $emp['id'],
            "Phiếu lương - {$emp['full_name']}",
            $p['period_start'], $p['period_end'],
            $item['base_amount'], $item['overtime_amount'],
            $item['allowance_amount'], $item['deduction_amount'],
            $item['final_amount'],
            json_encode($item['snapshot'], JSON_UNESCAPED_UNICODE),
            $user['id'],
        ]);

        $totalBase   += $item['base_amount'];
        $totalOT     += $item['overtime_amount'];
        $totalAllow  += $item['allowance_amount'];
        $totalDeduct += $item['deduction_amount'];
        $totalFinal  += $item['final_amount'];
    }

    db()->prepare("UPDATE payroll_records SET status='CALCULATED', base_amount=?, overtime_amount=?, allowance_amount=?, deduction_amount=?, final_amount=?, updated_at=NOW() WHERE id=?")
        ->execute([$totalBase, $totalOT, $totalAllow, $totalDeduct, $totalFinal, $periodId]);

    $updated = db()->prepare('SELECT * FROM payroll_records WHERE id = ?');
    $updated->execute([$periodId]);
    $rec = $updated->fetch();
    $rec['children_count'] = count($employees);

    audit('payroll.calculated', (int)$user['id'], $user['full_name'] ?? '', 'payroll_records', $periodId, 'Payroll calculated', count($employees) . ' employees.');
    json_success(['period' => $rec], 'Tính lương hoàn thành.');
}

function _calculate_payroll_for_employee(array $emp, string $periodStart, string $periodEnd): array {
    // Lấy các bản ghi chấm công trong kỳ
    $attStmt = db()->prepare("SELECT worked_minutes, overtime_minutes, late_minutes FROM work_records WHERE record_type='ATTENDANCE' AND employee_id=? AND work_date BETWEEN ? AND ? AND deleted_at IS NULL");
    $attStmt->execute([$emp['id'], $periodStart, $periodEnd]);
    $records = $attStmt->fetchAll();

    $totalWorked   = array_sum(array_column($records, 'worked_minutes'));
    $totalOvertime = array_sum(array_column($records, 'overtime_minutes'));
    $totalLate     = array_sum(array_column($records, 'late_minutes'));

    $hourlyRate  = (float)($emp['hourly_rate'] ?: ($emp['base_salary'] / 176)); // 176h/tháng
    $baseSalary  = (float)$emp['base_salary'];

    // Tính các khoản
    $baseAmount     = round(($totalWorked / 60) * $hourlyRate, 2);
    $overtimeAmount = round(($totalOvertime / 60) * $hourlyRate * 1.5, 2);
    $allowanceAmount= 0;
    $deductionAmount= round(($totalLate / 60) * $hourlyRate * 0.5, 2); // Trừ tiền đi trễ
    $finalAmount    = max(0, $baseAmount + $overtimeAmount + $allowanceAmount - $deductionAmount);

    return [
        'base_amount'      => $baseAmount,
        'overtime_amount'  => $overtimeAmount,
        'allowance_amount' => $allowanceAmount,
        'deduction_amount' => $deductionAmount,
        'final_amount'     => $finalAmount,
        'snapshot'         => [
            'employee_id'      => $emp['id'],
            'full_name'        => $emp['full_name'],
            'base_salary'      => $baseSalary,
            'hourly_rate'      => $hourlyRate,
            'total_worked_min' => $totalWorked,
            'total_ot_min'     => $totalOvertime,
            'total_late_min'   => $totalLate,
            'attendance_days'  => count($records),
        ],
    ];
}

function api_pay_publish(string $id): void {
    $user     = require_auth();
    require_admin($user);
    $periodId = (int)$id;

    $period = db()->prepare("SELECT * FROM payroll_records WHERE id = ? AND record_type = 'PERIOD'");
    $period->execute([$periodId]);
    $p = $period->fetch();

    if (!$p) json_error('Kỳ lương không tồn tại.', 'NOT_FOUND', 404);
    if (!in_array($p['status'], ['CALCULATED','REVIEWING'])) json_error('Kỳ lương phải ở trạng thái CALCULATED trước khi công bố.', 'INVALID_STATUS', 422);

    db()->prepare("UPDATE payroll_records SET status='PUBLISHED', published_at=NOW(), updated_at=NOW() WHERE id=?")->execute([$periodId]);
    db()->prepare("UPDATE payroll_records SET status='PUBLISHED', updated_at=NOW() WHERE parent_id=? AND record_type='ITEM'")->execute([$periodId]);

    $updated = db()->prepare('SELECT * FROM payroll_records WHERE id = ?');
    $updated->execute([$periodId]);
    $rec = $updated->fetch();

    audit('payroll.published', (int)$user['id'], $user['full_name'] ?? '', 'payroll_records', $periodId, 'Payroll published', $p['name']);
    json_success(['period' => $rec], 'Kỳ lương đã được công bố.');
}

function api_pay_unpublish(string $id): void {
    $user     = require_auth();
    require_admin($user);
    $periodId = (int)$id;

    $period = db()->prepare("SELECT * FROM payroll_records WHERE id = ? AND record_type = 'PERIOD'");
    $period->execute([$periodId]);
    $p = $period->fetch();

    if (!$p) json_error('Kỳ lương không tồn tại.', 'NOT_FOUND', 404);
    if ($p['status'] !== 'PUBLISHED') json_error('Chỉ có thể thu hồi kỳ lương đã được công bố.', 'NOT_PUBLISHED', 422);

    db()->prepare("UPDATE payroll_records SET status='CALCULATED', published_at=NULL, updated_at=NOW() WHERE id=?")->execute([$periodId]);
    db()->prepare("UPDATE payroll_records SET status='CALCULATED', updated_at=NOW() WHERE parent_id=? AND record_type='ITEM'")->execute([$periodId]);

    $updated = db()->prepare('SELECT * FROM payroll_records WHERE id = ?');
    $updated->execute([$periodId]);
    $rec = $updated->fetch();

    audit('payroll.unpublished', (int)$user['id'], $user['full_name'] ?? '', 'payroll_records', $periodId, 'Payroll unpublished', $p['name']);
    json_success(['period' => $rec], 'Kỳ lương đã được thu hồi.');
}

function api_pay_index_items(string $id): void {
    $user     = require_auth();
    $periodId = (int)$id;

    $period = db()->prepare("SELECT * FROM payroll_records WHERE id = ? AND record_type = 'PERIOD'");
    $period->execute([$periodId]);
    $p = $period->fetch();
    if (!$p) json_error('Kỳ lương không tồn tại.', 'NOT_FOUND', 404);

    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(max((int)($_GET['per_page'] ?? 50), 1), 100);
    $search  = trim($_GET['q'] ?? '');

    $where  = ["pr.parent_id = ?", "pr.record_type = 'ITEM'"];
    $params = [$periodId];

    if ($search) {
        $like = '%' . $search . '%';
        $where[] = '(pr.name LIKE ? OR u.full_name LIKE ? OR u.employee_code LIKE ?)';
        array_push($params, $like, $like, $like);
    }

    $whereStr = 'WHERE ' . implode(' AND ', $where);
    $sql = "SELECT pr.* FROM payroll_records pr LEFT JOIN users u ON u.id = pr.employee_id {$whereStr} ORDER BY pr.employee_id ASC";

    $result = paginate_query($sql, $params, $page, $perPage);
    $result['items'] = array_map('_pay_with_employee', $result['items']);

    json_success($result, 'Payroll items loaded.');
}

function api_pay_adjust_item(string $id): void {
    $user   = require_auth();
    require_admin($user);
    $itemId = (int)$id;
    $body   = get_body();

    $item = db()->prepare("SELECT * FROM payroll_records WHERE id = ? AND record_type = 'ITEM'");
    $item->execute([$itemId]);
    $it = $item->fetch();

    if (!$it) json_error('Phiếu lương không tồn tại.', 'NOT_FOUND', 404);
    if ($it['status'] === 'PUBLISHED') json_error('Không thể điều chỉnh phiếu lương đã công bố.', 'ALREADY_PUBLISHED', 422);

    $reason = trim($body['reason'] ?? '');
    if (!$reason) json_error('Lý do điều chỉnh là bắt buộc.', 'REASON_REQUIRED', 422);

    $base     = isset($body['base_amount'])      ? (float)$body['base_amount']      : (float)$it['base_amount'];
    $ot       = isset($body['overtime_amount'])  ? (float)$body['overtime_amount']  : (float)$it['overtime_amount'];
    $allow    = isset($body['allowance_amount']) ? (float)$body['allowance_amount'] : (float)$it['allowance_amount'];
    $deduct   = isset($body['deduction_amount']) ? (float)$body['deduction_amount'] : (float)$it['deduction_amount'];
    $final    = max(0, $base + $ot + $allow - $deduct);

    db()->prepare("UPDATE payroll_records SET base_amount=?, overtime_amount=?, allowance_amount=?, deduction_amount=?, final_amount=?, status='ADJUSTED', updated_at=NOW() WHERE id=?")
        ->execute([$base, $ot, $allow, $deduct, $final, $itemId]);

    $updated = db()->prepare('SELECT * FROM payroll_records WHERE id = ?');
    $updated->execute([$itemId]);
    $rec = _pay_with_employee($updated->fetch());

    audit('payroll.item_adjusted', (int)$user['id'], $user['full_name'] ?? '', 'payroll_records', $itemId, 'Payroll item adjusted', $reason);
    json_success(['item' => $rec], 'Phiếu lương đã được điều chỉnh.');
}

function api_pay_my_payroll(): void {
    $user    = require_auth();
    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(max((int)($_GET['per_page'] ?? 15), 1), 100);

    $sql = "SELECT pr.*, p.name AS period_name, p.period_start, p.period_end FROM payroll_records pr LEFT JOIN payroll_records p ON p.id = pr.parent_id WHERE pr.record_type = 'ITEM' AND pr.employee_id = ? AND pr.status = 'PUBLISHED' ORDER BY pr.period_start DESC";

    $result = paginate_query($sql, [(int)$user['id']], $page, $perPage);
    json_success($result, 'My payroll loaded.');
}

