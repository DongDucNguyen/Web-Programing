<?php
/**
 * Employees API — CRUD, Lock/Unlock, Export
 */

function api_emp_index(): void {
    $user    = require_auth();
    require_admin($user);

    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(max((int)($_GET['per_page'] ?? 15), 1), 100);
    $search  = trim($_GET['q'] ?? '');
    $status  = $_GET['status'] ?? '';
    $role    = $_GET['role'] ?? '';
    $dept    = $_GET['department'] ?? '';

    $where  = ['u.deleted_at IS NULL'];
    $params = [];

    if ($search) {
        $like = '%' . $search . '%';
        $where[]  = '(u.full_name LIKE ? OR u.email LIKE ? OR u.employee_code LIKE ? OR u.department LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }
    if ($status) { $where[] = 'u.status = ?'; $params[] = strtoupper($status); }
    if ($role)   { $where[] = 'u.role = ?';   $params[] = strtoupper($role); }
    if ($dept)   { $where[] = 'u.department = ?'; $params[] = $dept; }

    $whereStr = 'WHERE ' . implode(' AND ', $where);
    $sql = "SELECT u.id, u.full_name, u.email, u.employee_code, u.phone, u.date_of_birth, u.gender, u.department, u.position, u.employment_type, u.base_salary, u.hourly_rate, u.start_date, u.role, u.status, u.last_login_at, u.created_at, u.updated_at FROM users u {$whereStr} ORDER BY u.id ASC";

    $result = paginate_query($sql, $params, $page, $perPage);
    json_success($result, 'Employees loaded successfully.');
}

function api_emp_store(): void {
    $user = require_auth();
    require_admin($user);
    $body = get_body();

    $email = strtolower(trim($body['email'] ?? ''));
    if (!$email) json_error('Email là bắt buộc.', 'VALIDATION_ERROR', 422);

    // Kiểm tra email trùng
    $stmt = db()->prepare('SELECT id FROM users WHERE LOWER(email) = ? AND deleted_at IS NULL');
    $stmt->execute([$email]);
    if ($stmt->fetch()) json_error('Email đã tồn tại trong hệ thống.', 'EMAIL_DUPLICATE', 422);

    $password = $body['password'] ?? 'password';
    $code     = $body['employee_code'] ?? ('EMP-' . str_pad((string)(time() % 100000), 5, '0', STR_PAD_LEFT));

    $stmt = db()->prepare('
        INSERT INTO users (full_name, email, password, employee_code, phone, date_of_birth, gender, department, position, employment_type, base_salary, hourly_rate, start_date, role, status, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ');
    $stmt->execute([
        trim($body['full_name'] ?? ''),
        $email,
        password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
        $code,
        $body['phone'] ?? null,
        $body['date_of_birth'] ?? null,
        $body['gender'] ?? null,
        $body['department'] ?? null,
        $body['position'] ?? null,
        $body['employment_type'] ?? 'FULL_TIME',
        (float)($body['base_salary'] ?? 0),
        (float)($body['hourly_rate'] ?? 0),
        $body['start_date'] ?? null,
        $body['role'] ?? 'EMPLOYEE',
        $body['status'] ?? 'ACTIVE',
    ]);

    $newId = (int)db()->lastInsertId();
    $emp   = find_user($newId);
    audit('employees.created', (int)$user['id'], $user['full_name'] ?? '', 'users', $newId, 'Employee created', "Created: {$email}");

    json_success(['employee' => format_employee($emp ?? [])], 'Nhân viên đã được tạo thành công.', 201);
}

function api_emp_update(string $id): void {
    $user  = require_auth();
    require_admin($user);
    $empId = (int)$id;
    $body  = get_body();

    $emp = find_user($empId);
    if (!$emp) json_error('Nhân viên không tồn tại.', 'NOT_FOUND', 404);

    $allowed = ['full_name','phone','date_of_birth','gender','department','position','employment_type','base_salary','hourly_rate','start_date','role','status'];
    $sets    = [];
    $params  = [];

    foreach ($allowed as $field) {
        if (!array_key_exists($field, $body)) continue;
        $sets[]   = "{$field} = ?";
        $val      = $body[$field];
        if (in_array($field, ['base_salary','hourly_rate'])) $val = (float)$val;
        $params[] = ($val === '') ? null : $val;
    }

    if (empty($sets)) json_error('Không có dữ liệu để cập nhật.', 'NO_DATA', 422);

    $sets[]   = 'updated_at = NOW()';
    $params[] = $empId;
    db()->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);

    $updated = find_user($empId);
    audit('employees.updated', (int)$user['id'], $user['full_name'] ?? '', 'users', $empId, 'Employee updated', "Updated employee ID {$empId}");

    json_success(['employee' => format_employee($updated ?? [])], 'Thông tin nhân viên đã được cập nhật.');
}

function api_emp_lock(string $id): void {
    $user  = require_auth();
    require_admin($user);
    $empId = (int)$id;

    $emp = find_user($empId);
    if (!$emp) json_error('Nhân viên không tồn tại.', 'NOT_FOUND', 404);

    db()->prepare('UPDATE users SET status = "LOCKED", updated_at = NOW() WHERE id = ?')->execute([$empId]);
    audit('employees.locked', (int)$user['id'], $user['full_name'] ?? '', 'users', $empId, 'Employee locked', "Locked: {$emp['email']}");

    $updated = find_user($empId);
    json_success(['employee' => format_employee($updated ?? [])], 'Tài khoản nhân viên đã bị khóa.');
}

function api_emp_unlock(string $id): void {
    $user  = require_auth();
    require_admin($user);
    $empId = (int)$id;

    $emp = find_user($empId);
    if (!$emp) json_error('Nhân viên không tồn tại.', 'NOT_FOUND', 404);

    db()->prepare('UPDATE users SET status = "ACTIVE", updated_at = NOW() WHERE id = ?')->execute([$empId]);
    audit('employees.unlocked', (int)$user['id'], $user['full_name'] ?? '', 'users', $empId, 'Employee unlocked', "Unlocked: {$emp['email']}");

    $updated = find_user($empId);
    json_success(['employee' => format_employee($updated ?? [])], 'Tài khoản nhân viên đã được mở khóa.');
}

function api_emp_destroy(string $id): void {
    $user  = require_auth();
    require_admin($user);
    $empId = (int)$id;

    if ($empId === (int)$user['id']) json_error('Không thể xóa tài khoản của chính mình.', 'SELF_DELETE', 422);

    $emp = find_user($empId);
    if (!$emp) json_error('Nhân viên không tồn tại.', 'NOT_FOUND', 404);

    // Soft delete
    db()->prepare('UPDATE users SET deleted_at = NOW(), updated_at = NOW() WHERE id = ?')->execute([$empId]);
    // Thu hồi tokens
    db()->prepare('DELETE FROM personal_access_tokens WHERE tokenable_id = ?')->execute([$empId]);

    audit('employees.deleted', (int)$user['id'], $user['full_name'] ?? '', 'users', $empId, 'Employee deleted', "Deleted: {$emp['email']}");
    json_success(null, 'Nhân viên đã bị xóa thành công.');
}

function api_emp_export_url(): void {
    $user = require_auth();
    require_admin($user);
    // Trả về URL đơn giản để download
    $url = 'http://127.0.0.1:8000/api/employees/export/download?token=' . urlencode($user['id'] . '_export');
    json_success(['url' => $url], 'Export URL generated.');
}

function api_emp_export_download(): void {
    // Export CSV đơn giản
    $stmt = db()->prepare('SELECT id, employee_code, full_name, email, department, position, role, status, base_salary, created_at FROM users WHERE deleted_at IS NULL ORDER BY id');
    $stmt->execute();
    $rows = $stmt->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="employees_' . date('Ymd') . '.csv"');

    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM for Excel
    fputcsv($out, ['ID', 'Mã NV', 'Họ tên', 'Email', 'Phòng ban', 'Vị trí', 'Vai trò', 'Trạng thái', 'Lương cơ bản', 'Ngày tạo']);
    foreach ($rows as $row) {
        fputcsv($out, array_values($row));
    }
    fclose($out);
    exit();
}

