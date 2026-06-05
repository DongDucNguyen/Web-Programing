<?php
/**
 * WorkforceAI — Cài đặt Database tự động (All-in-One)
 * Chạy: C:\xampp\php\php.exe setup_database.php
 * 
 * Script này tự động kết nối MySQL và tạo toàn bộ CSDL, bảng, dữ liệu mẫu.
 */

echo "\n";
echo "====================================================\n";
echo "  WorkforceAI — Tạo Database MySQL & Seed Data\n";
echo "====================================================\n\n";

$host     = '127.0.0.1';
$port     = 3306;
$username = 'root';
$password = ''; // Thay đổi nếu máy tính cài mật khẩu MySQL khác

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
    echo "✅ Kết nối MySQL thành công!\n";
    echo "   MySQL/MariaDB version: {$version}\n\n";
} catch (PDOException $e) {
    echo "❌ Không thể kết nối MySQL!\n";
    echo "   Lỗi: " . $e->getMessage() . "\n";
    echo "\n📌 Kiểm tra:\n";
    echo "   - XAMPP đã bật MySQL chưa?\n";
    echo "   - Port {$port} có đúng không?\n";
    exit(1);
}

// ── TOÀN BỘ LỆNH SQL ĐƯỢC LƯU TRỰC TIẾP Ở ĐÂY ──────────────────
$sql = <<<'SQL'
CREATE DATABASE IF NOT EXISTS `workforce_ai` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `workforce_ai`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `personal_access_tokens`;
DROP TABLE IF EXISTS `system_records`;
DROP TABLE IF EXISTS `payroll_records`;
DROP TABLE IF EXISTS `leave_requests`;
DROP TABLE IF EXISTS `work_records`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
    `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name`       VARCHAR(255)    NOT NULL DEFAULT '',
    `email`           VARCHAR(255)    NOT NULL,
    `password`        VARCHAR(255)    NOT NULL,
    `employee_code`   VARCHAR(50)     DEFAULT NULL,
    `phone`           VARCHAR(20)     DEFAULT NULL,
    `date_of_birth`   DATE            DEFAULT NULL,
    `gender`          ENUM('MALE','FEMALE','OTHER') DEFAULT NULL,
    `department`      VARCHAR(100)    DEFAULT NULL,
    `position`        VARCHAR(100)    DEFAULT NULL,
    `employment_type` ENUM('FULL_TIME','PART_TIME','CONTRACT') NOT NULL DEFAULT 'FULL_TIME',
    `base_salary`     DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
    `hourly_rate`     DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
    `start_date`      DATE            DEFAULT NULL,
    `role`            ENUM('ADMIN','EMPLOYEE') NOT NULL DEFAULT 'EMPLOYEE',
    `status`          ENUM('ACTIVE','INACTIVE','LOCKED') NOT NULL DEFAULT 'ACTIVE',
    `last_login_at`   DATETIME        DEFAULT NULL,
    `deleted_at`      DATETIME        DEFAULT NULL,
    `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `personal_access_tokens` (
    `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tokenable_type` VARCHAR(255)    NOT NULL,
    `tokenable_id`   BIGINT UNSIGNED NOT NULL,
    `name`           VARCHAR(255)    NOT NULL,
    `token`          VARCHAR(64)     NOT NULL,
    `abilities`      TEXT            DEFAULT NULL,
    `last_used_at`   DATETIME        DEFAULT NULL,
    `expires_at`     DATETIME        DEFAULT NULL,
    `created_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `work_records` (
    `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `parent_id`         BIGINT UNSIGNED DEFAULT NULL,
    `record_type`       ENUM('SCHEDULE_PERIOD','SHIFT_TEMPLATE','SHIFT_SLOT','REGISTRATION','ASSIGNMENT','ATTENDANCE') NOT NULL,
    `employee_id`       BIGINT UNSIGNED DEFAULT NULL,
    `week_start_date`   DATE            DEFAULT NULL,
    `week_end_date`     DATE            DEFAULT NULL,
    `work_date`         DATE            DEFAULT NULL,
    `shift_name`        VARCHAR(100)    DEFAULT NULL,
    `start_time`        TIME            DEFAULT NULL,
    `end_time`          TIME            DEFAULT NULL,
    `break_minutes`     INT             NOT NULL DEFAULT 0,
    `required_headcount` INT            NOT NULL DEFAULT 1,
    `preference_level`  INT             NOT NULL DEFAULT 0,
    `record_status`     VARCHAR(50)     DEFAULT NULL,
    `check_in_at`       DATETIME        DEFAULT NULL,
    `check_out_at`      DATETIME        DEFAULT NULL,
    `worked_minutes`    INT             NOT NULL DEFAULT 0,
    `late_minutes`      INT             NOT NULL DEFAULT 0,
    `overtime_minutes`  INT             NOT NULL DEFAULT 0,
    `is_night_shift`    TINYINT(1)      NOT NULL DEFAULT 0,
    `source`            VARCHAR(50)     DEFAULT NULL,
    `note`              TEXT            DEFAULT NULL,
    `meta_json`         JSON            DEFAULT NULL,
    `created_by`        BIGINT UNSIGNED DEFAULT NULL,
    `deleted_at`        DATETIME        DEFAULT NULL,
    `created_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `leave_requests` (
    `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `employee_id`      BIGINT UNSIGNED NOT NULL,
    `leave_type`       ENUM('ANNUAL','SICK','UNPAID','OTHER') NOT NULL DEFAULT 'ANNUAL',
    `start_date`       DATE            NOT NULL,
    `end_date`         DATE            NOT NULL,
    `reason`           TEXT            DEFAULT NULL,
    `status`           ENUM('PENDING','APPROVED','REJECTED','CANCELLED') NOT NULL DEFAULT 'PENDING',
    `approved_by`      BIGINT UNSIGNED DEFAULT NULL,
    `rejection_reason` TEXT            DEFAULT NULL,
    `deleted_at`       DATETIME        DEFAULT NULL,
    `created_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payroll_records` (
    `id`                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `parent_id`                 BIGINT UNSIGNED DEFAULT NULL,
    `record_type`               ENUM('PERIOD','ITEM') NOT NULL,
    `employee_id`               BIGINT UNSIGNED DEFAULT NULL,
    `name`                      VARCHAR(255)    DEFAULT NULL,
    `period_start`              DATE            DEFAULT NULL,
    `period_end`                DATE            DEFAULT NULL,
    `status`                    VARCHAR(50)     NOT NULL DEFAULT 'DRAFT',
    `base_amount`               DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
    `overtime_amount`           DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
    `allowance_amount`          DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
    `deduction_amount`          DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
    `final_amount`              DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
    `calculation_snapshot_json` JSON            DEFAULT NULL,
    `published_at`              DATETIME        DEFAULT NULL,
    `created_by`                BIGINT UNSIGNED DEFAULT NULL,
    `created_at`                DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`                DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `system_records` (
    `id`                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `record_type`         ENUM('TICKET','AUDIT_LOG') NOT NULL,
    `parent_id`           BIGINT UNSIGNED DEFAULT NULL,
    `employee_id`         BIGINT UNSIGNED DEFAULT NULL,
    `actor_id`            BIGINT UNSIGNED DEFAULT NULL,
    `actor_name`          VARCHAR(255)    DEFAULT NULL,
    `related_entity_type` VARCHAR(100)    DEFAULT NULL,
    `related_entity_id`   BIGINT UNSIGNED DEFAULT NULL,
    `action`              VARCHAR(100)    DEFAULT NULL,
    `title`               VARCHAR(255)    DEFAULT NULL,
    `description`         TEXT            DEFAULT NULL,
    `status`              VARCHAR(50)     NOT NULL DEFAULT 'OPEN',
    `priority`            VARCHAR(50)     NOT NULL DEFAULT 'MEDIUM',
    `old_values`          JSON            DEFAULT NULL,
    `new_values`          JSON            DEFAULT NULL,
    `input_data`          JSON            DEFAULT NULL,
    `output_data`         JSON            DEFAULT NULL,
    `model_name`          VARCHAR(255)    DEFAULT NULL,
    `deleted_at`          DATETIME        DEFAULT NULL,
    `created_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`full_name`, `email`, `password`, `employee_code`, `phone`, `gender`, `department`, `position`, `employment_type`, `base_salary`, `hourly_rate`, `start_date`, `role`, `status`) VALUES
('System Administrator', 'admin@workforce.local', '$2y$12$oSL8mFTis0uA5hLSE8HwGumsCzHlsMW2sB7CaQdxRZT6VsXJfHM4K', 'EMP-001', '0901234567', 'MALE', 'Management', 'System Administrator', 'FULL_TIME', 50000000.00, 200000.00, '2023-01-01', 'ADMIN', 'ACTIVE'),
('Nguyễn Văn An', 'employee1@workforce.local', '$2y$12$oSL8mFTis0uA5hLSE8HwGumsCzHlsMW2sB7CaQdxRZT6VsXJfHM4K', 'EMP-002', '0912345678', 'MALE', 'Engineering', 'Software Developer', 'FULL_TIME', 18000000.00, 95000.00, '2023-03-01', 'EMPLOYEE', 'ACTIVE'),
('Trần Thị Bình', 'employee2@workforce.local', '$2y$12$oSL8mFTis0uA5hLSE8HwGumsCzHlsMW2sB7CaQdxRZT6VsXJfHM4K', 'EMP-003', '0923456789', 'FEMALE', 'Marketing', 'Marketing Specialist', 'FULL_TIME', 14000000.00, 75000.00, '2023-04-15', 'EMPLOYEE', 'ACTIVE'),
('Lê Văn Cường', 'employee3@workforce.local', '$2y$12$oSL8mFTis0uA5hLSE8HwGumsCzHlsMW2sB7CaQdxRZT6VsXJfHM4K', 'EMP-004', '0934567890', 'MALE', 'Engineering', 'Backend Developer', 'FULL_TIME', 20000000.00, 105000.00, '2022-10-01', 'EMPLOYEE', 'ACTIVE'),
('Phạm Thị Dung', 'employee4@workforce.local', '$2y$12$oSL8mFTis0uA5hLSE8HwGumsCzHlsMW2sB7CaQdxRZT6VsXJfHM4K', 'EMP-005', '0945678901', 'FEMALE', 'HR', 'HR Specialist', 'FULL_TIME', 12000000.00, 65000.00, '2023-06-01', 'EMPLOYEE', 'ACTIVE'),
('Hoàng Minh Đức', 'employee5@workforce.local', '$2y$12$oSL8mFTis0uA5hLSE8HwGumsCzHlsMW2sB7CaQdxRZT6VsXJfHM4K', 'EMP-006', '0956789012', 'MALE', 'Engineering', 'DevOps Engineer', 'FULL_TIME', 22000000.00, 115000.00, '2022-07-15', 'EMPLOYEE', 'ACTIVE'),
('Võ Thị Hoa', 'employee6@workforce.local', '$2y$12$oSL8mFTis0uA5hLSE8HwGumsCzHlsMW2sB7CaQdxRZT6VsXJfHM4K', 'EMP-007', '0967890123', 'FEMALE', 'Marketing', 'Content Creator', 'PART_TIME', 8000000.00, 50000.00, '2024-01-10', 'EMPLOYEE', 'ACTIVE');

INSERT INTO `work_records` (`record_type`, `employee_id`, `work_date`, `record_status`, `check_in_at`, `check_out_at`, `worked_minutes`, `late_minutes`, `overtime_minutes`, `source`, `created_by`) VALUES
('ATTENDANCE', 2, CURDATE() - INTERVAL 1 DAY, 'PRESENT', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 08:00:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 17:30:00'), 510, 0, 30, 'MANUAL', 1),
('ATTENDANCE', 2, CURDATE() - INTERVAL 2 DAY, 'LATE', CONCAT(CURDATE() - INTERVAL 2 DAY, ' 08:45:00'), CONCAT(CURDATE() - INTERVAL 2 DAY, ' 17:00:00'), 435, 45, 0, 'MANUAL', 1),
('ATTENDANCE', 2, CURDATE() - INTERVAL 3 DAY, 'PRESENT', CONCAT(CURDATE() - INTERVAL 3 DAY, ' 07:55:00'), CONCAT(CURDATE() - INTERVAL 3 DAY, ' 17:05:00'), 480, 0, 5, 'MANUAL', 1),
('ATTENDANCE', 3, CURDATE() - INTERVAL 1 DAY, 'PRESENT', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 08:02:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 17:00:00'), 478, 2, 0, 'MANUAL', 1),
('ATTENDANCE', 3, CURDATE() - INTERVAL 2 DAY, 'PRESENT', CONCAT(CURDATE() - INTERVAL 2 DAY, ' 08:00:00'), CONCAT(CURDATE() - INTERVAL 2 DAY, ' 18:00:00'), 540, 0, 60, 'MANUAL', 1),
('ATTENDANCE', 4, CURDATE() - INTERVAL 1 DAY, 'PRESENT', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 07:50:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 17:30:00'), 520, 0, 30, 'MANUAL', 1),
('ATTENDANCE', 4, CURDATE() - INTERVAL 2 DAY, 'LATE', CONCAT(CURDATE() - INTERVAL 2 DAY, ' 09:15:00'), CONCAT(CURDATE() - INTERVAL 2 DAY, ' 17:00:00'), 465, 75, 0, 'MANUAL', 1),
('ATTENDANCE', 5, CURDATE() - INTERVAL 1 DAY, 'HALF_DAY', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 08:00:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 12:00:00'), 240, 0, 0, 'MANUAL', 1);

INSERT INTO `leave_requests` (`employee_id`, `leave_type`, `start_date`, `end_date`, `reason`, `status`) VALUES
(3, 'ANNUAL', CURDATE() + INTERVAL 3 DAY, CURDATE() + INTERVAL 5 DAY, 'Nghỉ phép năm - kế hoạch gia đình', 'PENDING'),
(5, 'SICK', CURDATE() - INTERVAL 5 DAY, CURDATE() - INTERVAL 4 DAY, 'Ốm sốt, có giấy bác sĩ', 'APPROVED'),
(6, 'ANNUAL', CURDATE() + INTERVAL 10 DAY, CURDATE() + INTERVAL 12 DAY, 'Du lịch nghỉ hè', 'PENDING'),
(4, 'UNPAID', CURDATE() - INTERVAL 10 DAY, CURDATE() - INTERVAL 10 DAY, 'Việc cá nhân đột xuất', 'APPROVED');

INSERT INTO `system_records` (`record_type`, `employee_id`, `actor_id`, `actor_name`, `title`, `description`, `status`, `priority`, `action`) VALUES
('TICKET', 2, 2, 'Nguyễn Văn An', 'Sai thông tin chấm công ngày hôm qua', 'Hệ thống ghi check-in lúc 8:45 nhưng thực tế tôi đến lúc 8:00.', 'OPEN', 'HIGH', 'ticket.created'),
('TICKET', 3, 3, 'Trần Thị Bình', 'Phiếu lương tháng 5 chưa hiển thị', 'Tôi không thấy phiếu lương tháng 5 trong hệ thống.', 'IN_PROGRESS', 'MEDIUM', 'ticket.created'),
('TICKET', 5, 5, 'Phạm Thị Dung', 'Xin cập nhật thông tin liên hệ', 'Nhờ admin cập nhật số điện thoại mới.', 'CLOSED', 'LOW', 'ticket.created');

INSERT INTO `system_records` (`record_type`, `actor_id`, `actor_name`, `related_entity_type`, `related_entity_id`, `action`, `title`, `description`, `status`) VALUES
('AUDIT_LOG', 1, 'System Administrator', 'users', 2, 'employees.created', 'Nhân viên được tạo', 'Tạo tài khoản cho Nguyễn Văn An', 'CLOSED'),
('AUDIT_LOG', 1, 'System Administrator', 'users', 3, 'employees.created', 'Nhân viên được tạo', 'Tạo tài khoản cho Trần Thị Bình', 'CLOSED'),
('AUDIT_LOG', 1, 'System Administrator', 'leave_requests', 2, 'leave.approved', 'Đơn nghỉ phép được duyệt', 'Admin duyệt đơn nghỉ ốm của Phạm Thị Dung', 'CLOSED');

SQL;

echo "⚙️  Đang chạy các lệnh tạo bảng và thêm dữ liệu mẫu...\n";

// Phân tách các lệnh bằng dấu ';'
// Lưu ý: Dữ liệu mẫu chứa dấu ; bên trong nội dung (ví dụ json hay text) có thể bị cắt sai nếu regex quá đơn giản
// Nhưng trong trường hợp này ta dùng script đơn giản với dữ liệu ta kiểm soát:
$statements = array_filter(array_map('trim', explode(";\n", $sql)));

$errors = 0;
foreach ($statements as $stmt) {
    if (empty($stmt)) continue;
    try {
        $pdo->exec($stmt);
    } catch (PDOException $e) {
        $errors++;
        echo "   ⚠️ Lỗi tại: " . substr(trim($stmt), 0, 50) . "...\n";
        echo "      -> " . $e->getMessage() . "\n";
    }
}

echo "\n";
if ($errors === 0) {
    echo "====================================================\n";
    echo "  ✅ HOÀN THÀNH! DATABASE ĐÃ SẴN SÀNG.\n";
    echo "====================================================\n";
    echo "\n  Bạn có thể đăng nhập bằng tài khoản:\n";
    echo "    Email: admin@workforce.local\n";
    echo "    Pass : password\n\n";
} else {
    echo "⚠️  Hoàn thành nhưng có {$errors} lỗi. Vui lòng kiểm tra log ở trên.\n\n";
}
