<?php
/**
 * Auth API — Login, Logout, Profile, Password
 */

function api_auth_login(): void {
    $body     = get_body();
    $email    = strtolower(trim($body['email'] ?? ''));
    $password = $body['password'] ?? '';

    if (!$email || !$password) {
        json_error('Email và mật khẩu là bắt buộc.', 'VALIDATION_ERROR', 422);
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE LOWER(email) = ? AND deleted_at IS NULL LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        json_error('Email hoặc mật khẩu không đúng.', 'INVALID_CREDENTIALS', 401);
    }
    if ($user['status'] === 'LOCKED')   json_error('Tài khoản của bạn đã bị khóa.', 'ACCOUNT_LOCKED', 403);
    if ($user['status'] === 'INACTIVE') json_error('Tài khoản của bạn không hoạt động.', 'ACCOUNT_INACTIVE', 403);

    // Cập nhật last_login_at
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);

    // Tạo token ngẫu nhiên 64 ký tự hex (32 bytes)
    $plainToken  = bin2hex(random_bytes(32));
    $hashedToken = hash('sha256', $plainToken);
    $expiresAt   = date('Y-m-d H:i:s', strtotime('+24 hours'));

    db()->prepare('
        INSERT INTO personal_access_tokens (tokenable_type, tokenable_id, name, token, abilities, expires_at, created_at, updated_at)
        VALUES ("App\\Models\\User", ?, "api-client", ?, ?, ?, NOW(), NOW())
    ')->execute([
        $user['id'],
        $hashedToken,
        $user['role'] === 'ADMIN' ? '["*"]' : '["employee"]',
        $expiresAt,
    ]);

    audit('auth.login', (int)$user['id'], $user['full_name'] ?? $user['email'], 'users', (int)$user['id'], 'User logged in', 'Token issued.');

    json_success([
        'token'     => $plainToken,
        'token_type'=> 'Bearer',
        'abilities' => $user['role'] === 'ADMIN' ? ['*'] : ['employee'],
        'user'      => format_user($user),
    ], 'Đăng nhập thành công.');
}

function api_auth_logout(): void {
    $user = require_auth();

    $headers     = getallheaders();
    $authHeader  = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m);
    $hashedToken = hash('sha256', $m[1] ?? '');

    db()->prepare('DELETE FROM personal_access_tokens WHERE token = ?')->execute([$hashedToken]);
    audit('auth.logout', (int)$user['id'], $user['full_name'] ?? '', 'users', (int)$user['id'], 'User logged out', 'Token revoked.');

    json_success(null, 'Đăng xuất thành công.');
}

function api_auth_user(): void {
    $user = require_auth();
    json_success(['user' => format_user($user)], 'Authenticated user loaded successfully.');
}

function api_auth_me(): void {
    $user = require_auth();
    json_success(['user' => format_user($user)], 'Profile loaded successfully.');
}

function api_auth_update_profile(): void {
    $user = require_auth();
    $body = get_body();

    $sets   = [];
    $params = [];

    if (isset($body['full_name']) && trim($body['full_name']) !== '') {
        $sets[] = 'full_name = ?'; $params[] = trim($body['full_name']);
    }
    if (isset($body['phone'])) {
        $sets[] = 'phone = ?'; $params[] = trim($body['phone']);
    }
    if (isset($body['date_of_birth'])) {
        $sets[] = 'date_of_birth = ?'; $params[] = $body['date_of_birth'];
    }
    if (isset($body['gender']) && in_array($body['gender'], ['MALE','FEMALE','OTHER'])) {
        $sets[] = 'gender = ?'; $params[] = $body['gender'];
    }

    if (empty($sets)) json_error('Không có dữ liệu để cập nhật.', 'NO_DATA', 422);

    $sets[]   = 'updated_at = NOW()';
    $params[] = $user['id'];

    db()->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);

    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $updated = $stmt->fetch();

    audit('users.profile_updated', (int)$user['id'], $user['full_name'] ?? '', 'users', (int)$user['id'], 'Profile updated', 'User updated profile.');
    json_success(['user' => format_user($updated)], 'Cập nhật hồ sơ thành công.');
}

function api_auth_change_password(): void {
    $user = require_auth();
    $body = get_body();

    $currentPwd  = $body['current_password'] ?? '';
    $newPwd      = $body['password'] ?? '';
    $confirmPwd  = $body['password_confirmation'] ?? '';

    if (!$currentPwd || !$newPwd) json_error('Mật khẩu hiện tại và mật khẩu mới là bắt buộc.', 'VALIDATION_ERROR', 422);
    if (!password_verify($currentPwd, $user['password'])) json_error('Mật khẩu hiện tại không đúng.', 'CURRENT_PASSWORD_INVALID', 422);
    if ($newPwd === $currentPwd) json_error('Mật khẩu mới phải khác mật khẩu hiện tại.', 'PASSWORD_REUSE', 422);
    if (strlen($newPwd) < 8)   json_error('Mật khẩu mới phải có ít nhất 8 ký tự.', 'PASSWORD_TOO_SHORT', 422);
    if ($newPwd !== $confirmPwd) json_error('Xác nhận mật khẩu không khớp.', 'PASSWORD_MISMATCH', 422);

    $hashed = password_hash($newPwd, PASSWORD_BCRYPT, ['cost' => 12]);
    db()->prepare('UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?')->execute([$hashed, $user['id']]);
    // Thu hồi tất cả token
    db()->prepare('DELETE FROM personal_access_tokens WHERE tokenable_id = ?')->execute([$user['id']]);

    audit('users.password_changed', (int)$user['id'], $user['full_name'] ?? '', 'users', (int)$user['id'], 'Password changed', 'All tokens revoked.');
    json_success(null, 'Đổi mật khẩu thành công. Vui lòng đăng nhập lại.');
}

