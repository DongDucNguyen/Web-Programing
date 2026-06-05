<?php
/**
 * WorkforceAI — Pure PHP API Router
 * Chạy: php -S 127.0.0.1:8000 index.php
 *
 * Mọi request đến /api/* đều được xử lý tại đây.
 */
declare(strict_types=1);

// ── CORS Headers (cho phép frontend gọi từ port 3000) ─────────
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, Accept, X-Requested-With');
header('Content-Type: application/json; charset=UTF-8');

// Xử lý preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ── Bootstrap config ──────────────────────────────────────────
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Strip /api prefix: /api/auth/login → /auth/login
$uri = preg_replace('#^/api#', '', $uri);
$uri = '/' . trim($uri, '/');

// ── Response Helpers ──────────────────────────────────────────
function json_success($data = null, string $message = 'Success', int $status = 200): void {
    http_response_code($status);
    echo json_encode(['success' => true, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit();
}

function json_error(string $message, string $errorCode = '', int $status = 400): void {
    http_response_code($status);
    echo json_encode(['success' => false, 'message' => $message, 'error_code' => $errorCode], JSON_UNESCAPED_UNICODE);
    exit();
}

// ── Database Connection (Singleton PDO) ───────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $cfg = DB_CONFIG;
        try {
            $pdo = new PDO(
                "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['database']};charset={$cfg['charset']}",
                $cfg['username'],
                $cfg['password'],
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (\PDOException $e) {
            json_error('Database connection failed: ' . $e->getMessage(), 'DB_ERROR', 500);
        }
    }
    return $pdo;
}

// ── Request Body Parser ───────────────────────────────────────
function get_body(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw ?: '{}', true) ?? [];
}

// ── Token Authentication ──────────────────────────────────────
function get_auth_user(): ?array {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m)) return null;

    $hashedToken = hash('sha256', $m[1]);
    $stmt = db()->prepare('
        SELECT u.*, t.id AS token_id
        FROM personal_access_tokens t
        JOIN users u ON u.id = t.tokenable_id
        WHERE t.token = ?
          AND (t.expires_at IS NULL OR t.expires_at > NOW())
          AND u.deleted_at IS NULL
        LIMIT 1
    ');
    $stmt->execute([$hashedToken]);
    $user = $stmt->fetch();
    if (!$user) return null;

    // Cập nhật thời gian dùng cuối
    db()->prepare('UPDATE personal_access_tokens SET last_used_at = NOW() WHERE id = ?')
        ->execute([$user['token_id']]);

    return $user;
}

function require_auth(): array {
    $user = get_auth_user();
    if (!$user) json_error('Authentication is required.', 'UNAUTHENTICATED', 401);
    if ($user['status'] === 'LOCKED')   json_error('Your account is locked.', 'ACCOUNT_LOCKED', 403);
    if ($user['status'] === 'INACTIVE') json_error('Your account is inactive.', 'ACCOUNT_INACTIVE', 403);
    return $user;
}

function require_admin(array $user): void {
    if ($user['role'] !== 'ADMIN') {
        json_error('This action requires administrator privileges.', 'FORBIDDEN', 403);
    }
}

// ── Format Helpers ────────────────────────────────────────────
function format_user(array $u): array {
    unset($u['password'], $u['remember_token'], $u['token_id']);
    return $u;
}

function format_employee(array $u): array {
    unset($u['password'], $u['remember_token'], $u['token_id']);
    return $u;
}

function find_user(int $id): ?array {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1');
    $stmt->execute([$id]);
    $u = $stmt->fetch();
    return $u ?: null;
}

// ── Pagination Helper ─────────────────────────────────────────
function paginate_query(string $sql, array $params, int $page, int $perPage): array {
    $page    = max(1, $page);
    $perPage = min(max($perPage, 1), 100);
    $offset  = ($page - 1) * $perPage;

    // Count query (strip ORDER BY và dùng subquery)
    $countSql = "SELECT COUNT(*) FROM ({$sql}) AS _count_query";
    $stmt = db()->prepare($countSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    // Data query
    $stmt = db()->prepare("{$sql} LIMIT {$perPage} OFFSET {$offset}");
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    return [
        'items'      => $items,
        'pagination' => [
            'current_page' => $page,
            'per_page'     => $perPage,
            'total'        => $total,
            'last_page'    => max(1, (int)ceil($total / $perPage)),
        ],
    ];
}

// ── Attendance Calculation (giống Laravel AttendanceCalculationService) ───────
function calculate_attendance(?string $checkIn, ?string $checkOut, ?string $scheduledStart = null, ?string $scheduledEnd = null, int $breakMinutes = 0): array {
    if (!$checkIn || !$checkOut) return ['worked_minutes' => 0, 'late_minutes' => 0, 'overtime_minutes' => 0];

    $inTs  = strtotime($checkIn);
    $outTs = strtotime($checkOut);
    if ($inTs >= $outTs) return ['worked_minutes' => 0, 'late_minutes' => 0, 'overtime_minutes' => 0];

    $totalMinutes  = (int)(($outTs - $inTs) / 60);
    $workedMinutes = max(0, $totalMinutes - $breakMinutes);
    $lateMinutes   = 0;
    $overtimeMinutes = 0;

    if ($scheduledStart && $scheduledEnd) {
        $date        = substr($checkIn, 0, 10); // YYYY-MM-DD
        $startTs     = strtotime("{$date} {$scheduledStart}");
        $endTs       = strtotime("{$date} {$scheduledEnd}");
        if ($endTs <= $startTs) $endTs += 86400; // overnight

        $effectiveIn = ($inTs < $startTs) ? $startTs : $inTs;

        if ($inTs > $startTs) $lateMinutes += (int)(($inTs - $startTs) / 60);

        if ($outTs < $endTs) {
            $lateMinutes     += (int)(($endTs - $outTs) / 60);
            $effectiveOut     = $outTs;
        } else {
            $effectiveOut     = $endTs;
            $overtimeMinutes  = (int)(($outTs - $endTs) / 60);
        }

        $totalMinutes  = max(0, (int)(($effectiveOut - $effectiveIn) / 60));
        $workedMinutes = max(0, $totalMinutes - $breakMinutes);
    }

    return ['worked_minutes' => $workedMinutes, 'late_minutes' => $lateMinutes, 'overtime_minutes' => $overtimeMinutes];
}

function derive_attendance_status(array $calc): string {
    $worked = $calc['worked_minutes'];
    $late   = $calc['late_minutes'];
    if ($worked <= 0)       return 'ABSENT';
    if ($worked < 240)      return 'HALF_DAY';
    if ($late > 0)          return 'LATE';
    return 'PRESENT';
}

// ── Audit Log ─────────────────────────────────────────────────
function audit(string $action, int $actorId, string $actorName, string $entityType = '', ?int $entityId = null, string $title = '', string $description = ''): void {
    try {
        db()->prepare('
            INSERT INTO system_records (record_type, actor_id, actor_name, related_entity_type, related_entity_id, action, title, description, status, created_at, updated_at)
            VALUES ("AUDIT_LOG", ?, ?, ?, ?, ?, ?, ?, "CLOSED", NOW(), NOW())
        ')->execute([$actorId, $actorName, $entityType, $entityId, $action, $title, $description]);
    } catch (\Throwable $e) { /* Ghi lỗi audit không được làm vỡ request chính */ }
}

// ── Health Endpoint ───────────────────────────────────────────
if ($uri === '/health' && $method === 'GET') {
    json_success(['service' => 'backend-pure-php', 'timestamp' => date('c'), 'database' => 'mysql'], 'Service is healthy.');
}

// ── Route Table ───────────────────────────────────────────────
// Format: [METHOD, REGEX_PATTERN, API_FILE, FUNCTION_NAME]
// ⚠ Thứ tự quan trọng: route cụ thể phải đứng trước route có wildcard
$routes = [
    // ── Auth ──────────────────────────────────────────────────
    ['POST',   '#^/auth/login$#',            'auth', 'api_auth_login'],
    ['POST',   '#^/auth/logout$#',           'auth', 'api_auth_logout'],
    ['GET',    '#^/user$#',                  'auth', 'api_auth_user'],
    ['GET',    '#^/me$#',                    'auth', 'api_auth_me'],
    ['PATCH',  '#^/me/profile$#',            'auth', 'api_auth_update_profile'],
    ['PATCH',  '#^/me/password$#',           'auth', 'api_auth_change_password'],

    // ── Employees ─────────────────────────────────────────────
    ['POST',   '#^/employees/export/url$#',           'employees', 'api_emp_export_url'],
    ['GET',    '#^/employees/export/download$#',      'employees', 'api_emp_export_download'],
    ['GET',    '#^/employees$#',                      'employees', 'api_emp_index'],
    ['POST',   '#^/employees$#',                      'employees', 'api_emp_store'],
    ['PATCH',  '#^/employees/(\d+)/lock$#',           'employees', 'api_emp_lock'],
    ['PATCH',  '#^/employees/(\d+)/unlock$#',         'employees', 'api_emp_unlock'],
    ['PATCH',  '#^/employees/(\d+)$#',                'employees', 'api_emp_update'],
    ['DELETE', '#^/employees/(\d+)$#',                'employees', 'api_emp_destroy'],

    // ── Leave Requests ────────────────────────────────────────
    ['GET',    '#^/leave-requests$#',                 'leave', 'api_leave_index'],
    ['POST',   '#^/leave-requests$#',                 'leave', 'api_leave_store'],
    ['PATCH',  '#^/leave-requests/(\d+)$#',           'leave', 'api_leave_update'],
    ['POST',   '#^/leave-requests/(\d+)/cancel$#',    'leave', 'api_leave_cancel'],
    ['POST',   '#^/leave-requests/(\d+)/approve$#',   'leave', 'api_leave_approve'],
    ['POST',   '#^/leave-requests/(\d+)/reject$#',    'leave', 'api_leave_reject'],

    // ── Attendance ────────────────────────────────────────────
    ['GET',    '#^/me/attendance$#',                  'attendance', 'api_att_me'],
    ['GET',    '#^/attendance$#',                     'attendance', 'api_att_index'],
    ['POST',   '#^/attendance/manual$#',              'attendance', 'api_att_manual'],
    ['POST',   '#^/attendance/import$#',              'attendance', 'api_att_import'],
    ['PATCH',  '#^/attendance/(\d+)$#',               'attendance', 'api_att_adjust'],

    // ── Payroll ───────────────────────────────────────────────
    ['GET',    '#^/me/payroll$#',                                    'payroll', 'api_pay_my_payroll'],
    ['GET',    '#^/payroll-periods$#',                               'payroll', 'api_pay_index_periods'],
    ['POST',   '#^/payroll-periods$#',                               'payroll', 'api_pay_store_period'],
    ['DELETE', '#^/payroll-periods/(\d+)$#',                         'payroll', 'api_pay_destroy_period'],
    ['POST',   '#^/payroll-periods/(\d+)/calculate$#',               'payroll', 'api_pay_calculate'],
    ['POST',   '#^/payroll-periods/(\d+)/publish$#',                 'payroll', 'api_pay_publish'],
    ['POST',   '#^/payroll-periods/(\d+)/unpublish$#',               'payroll', 'api_pay_unpublish'],
    ['GET',    '#^/payroll-periods/(\d+)/items$#',                   'payroll', 'api_pay_index_items'],
    ['PATCH',  '#^/payroll-items/(\d+)$#',                           'payroll', 'api_pay_adjust_item'],

    // ── Tickets & Audit ───────────────────────────────────────
    ['GET',    '#^/audit-logs$#',                    'tickets', 'api_audit_logs'],
    ['GET',    '#^/tickets$#',                       'tickets', 'api_ticket_index'],
    ['POST',   '#^/tickets$#',                       'tickets', 'api_ticket_store'],
    ['GET',    '#^/tickets/(\d+)$#',                 'tickets', 'api_ticket_show'],
    ['PATCH',  '#^/tickets/(\d+)/status$#',          'tickets', 'api_ticket_update_status'],
    ['PATCH',  '#^/tickets/(\d+)/resolve$#',         'tickets', 'api_ticket_resolve'],

    // ── AI ────────────────────────────────────────────────────
    ['POST',   '#^/ai/weekly-report$#',              'ai', 'api_ai_weekly_report'],
];

// ── Route Matching & Dispatch ─────────────────────────────────
$matched = false;
foreach ($routes as [$routeMethod, $pattern, $file, $func]) {
    if ($routeMethod !== $method) continue;
    if (!preg_match($pattern, $uri, $matches)) continue;

    $params = array_slice($matches, 1); // Captured groups (IDs từ URL)
    require_once __DIR__ . '/api/' . $file . '.php';
    $func(...$params);
    $matched = true;
    break;
}

if (!$matched) {
    json_error("Route not found: {$method} {$uri}", 'NOT_FOUND', 404);
}

