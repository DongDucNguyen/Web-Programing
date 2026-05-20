BEGIN;

-- 1. Cập nhật/Thêm 10 records cho bảng `users`
INSERT INTO users (
    email,
    password,
    role,
    status,
    employee_code,
    full_name,
    phone,
    date_of_birth,
    gender,
    department,
    position,
    employment_type,
    base_salary,
    hourly_rate,
    start_date
) VALUES 
    ('employee1@workforce.local', '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq', 'EMPLOYEE', 'ACTIVE', 'EMP011', 'Nguyễn Văn Một', '0901000011', '1995-01-01', 'MALE', 'Sales', 'Sales Executive', 'FULL_TIME', 15000000, 0, '2023-01-01'),
    ('employee2@workforce.local', '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq', 'EMPLOYEE', 'ACTIVE', 'EMP012', 'Trần Thị Hai', '0901000012', '1996-02-02', 'FEMALE', 'Marketing', 'Marketing Specialist', 'FULL_TIME', 14000000, 0, '2023-02-01'),
    ('employee3@workforce.local', '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq', 'EMPLOYEE', 'ACTIVE', 'EMP013', 'Lê Văn Ba', '0901000013', '1997-03-03', 'MALE', 'IT', 'Software Engineer', 'FULL_TIME', 20000000, 0, '2023-03-01'),
    ('employee4@workforce.local', '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq', 'EMPLOYEE', 'ACTIVE', 'EMP014', 'Phạm Thị Bốn', '0901000014', '1998-04-04', 'FEMALE', 'HR', 'HR Specialist', 'FULL_TIME', 13000000, 0, '2023-04-01'),
    ('employee5@workforce.local', '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq', 'EMPLOYEE', 'INACTIVE', 'EMP015', 'Hoàng Văn Năm', '0901000015', '1999-05-05', 'MALE', 'Finance', 'Accountant', 'FULL_TIME', 16000000, 0, '2023-05-01'),
    ('employee6@workforce.local', '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq', 'EMPLOYEE', 'ACTIVE', 'EMP016', 'Vũ Thị Sáu', '0901000016', '1990-06-06', 'FEMALE', 'Sales', 'Sales Manager', 'FULL_TIME', 25000000, 0, '2022-01-01'),
    ('employee7@workforce.local', '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq', 'EMPLOYEE', 'ACTIVE', 'EMP017', 'Đặng Văn Bảy', '0901000017', '1991-07-07', 'MALE', 'Operations', 'Operations Lead', 'FULL_TIME', 22000000, 0, '2022-02-01'),
    ('employee8@workforce.local', '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq', 'EMPLOYEE', 'ACTIVE', 'EMP018', 'Bùi Thị Tám', '0901000018', '1992-08-08', 'FEMALE', 'IT', 'QA Engineer', 'FULL_TIME', 18000000, 0, '2022-03-01'),
    ('employee9@workforce.local', '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq', 'EMPLOYEE', 'ACTIVE', 'EMP019', 'Đỗ Văn Chín', '0901000019', '1993-09-09', 'MALE', 'Warehouse', 'Warehouse Manager', 'FULL_TIME', 17000000, 0, '2022-04-01'),
    ('employee10@workforce.local', '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq', 'EMPLOYEE', 'LOCKED', 'EMP020', 'Ngô Thị Mười', '0901000020', '1994-10-10', 'FEMALE', 'Marketing', 'Designer', 'FULL_TIME', 15000000, 0, '2022-05-01')
ON CONFLICT (email) DO UPDATE SET
    full_name = EXCLUDED.full_name,
    department = EXCLUDED.department,
    position = EXCLUDED.position,
    base_salary = EXCLUDED.base_salary;

-- Helper variables to get real user IDs
DO $$
DECLARE
    emp1 BIGINT;
    emp2 BIGINT;
    emp3 BIGINT;
    emp4 BIGINT;
    emp5 BIGINT;
    emp6 BIGINT;
    emp7 BIGINT;
    emp8 BIGINT;
    emp9 BIGINT;
    emp10 BIGINT;
BEGIN
    SELECT id INTO emp1 FROM users WHERE email = 'employee1@workforce.local';
    SELECT id INTO emp2 FROM users WHERE email = 'employee2@workforce.local';
    SELECT id INTO emp3 FROM users WHERE email = 'employee3@workforce.local';
    SELECT id INTO emp4 FROM users WHERE email = 'employee4@workforce.local';
    SELECT id INTO emp5 FROM users WHERE email = 'employee5@workforce.local';
    SELECT id INTO emp6 FROM users WHERE email = 'employee6@workforce.local';
    SELECT id INTO emp7 FROM users WHERE email = 'employee7@workforce.local';
    SELECT id INTO emp8 FROM users WHERE email = 'employee8@workforce.local';
    SELECT id INTO emp9 FROM users WHERE email = 'employee9@workforce.local';
    SELECT id INTO emp10 FROM users WHERE email = 'employee10@workforce.local';

    -- 2. Cập nhật/Thêm 10 records cho bảng `leave_requests`
    INSERT INTO leave_requests (employee_id, leave_type, start_date, end_date, reason, status)
    VALUES
        (emp1, 'ANNUAL', CURRENT_DATE + 1, CURRENT_DATE + 3, 'Nghỉ phép năm đi du lịch', 'APPROVED'),
        (emp2, 'SICK', CURRENT_DATE - 2, CURRENT_DATE - 1, 'Bệnh cảm cúm', 'APPROVED'),
        (emp3, 'UNPAID', CURRENT_DATE + 5, CURRENT_DATE + 6, 'Việc gia đình', 'PENDING'),
        (emp4, 'ANNUAL', CURRENT_DATE + 10, CURRENT_DATE + 12, 'Về quê', 'PENDING'),
        (emp5, 'SICK', CURRENT_DATE - 5, CURRENT_DATE - 3, 'Sốt xuất huyết', 'APPROVED'),
        (emp6, 'ANNUAL', CURRENT_DATE + 15, CURRENT_DATE + 20, 'Nghỉ hè cùng gia đình', 'APPROVED'),
        (emp7, 'UNPAID', CURRENT_DATE + 2, CURRENT_DATE + 2, 'Công việc cá nhân', 'REJECTED'),
        (emp8, 'SICK', CURRENT_DATE, CURRENT_DATE, 'Đau nửa đầu', 'APPROVED'),
        (emp9, 'ANNUAL', CURRENT_DATE + 8, CURRENT_DATE + 9, 'Đám cưới bạn thân', 'PENDING'),
        (emp10, 'UNPAID', CURRENT_DATE + 4, CURRENT_DATE + 5, 'Chuyển nhà', 'PENDING');

    -- 3. Cập nhật/Thêm 10 records cho bảng `work_records` (ATTENDANCE)
    INSERT INTO work_records (
        record_type, employee_id, work_date, shift_name, check_in_at, check_out_at, worked_minutes, late_minutes, overtime_minutes, record_status, source
    ) VALUES
        ('ATTENDANCE', emp1, CURRENT_DATE - 1, 'Morning Shift', (CURRENT_DATE - 1 + TIME '08:00')::timestamptz, (CURRENT_DATE - 1 + TIME '17:00')::timestamptz, 480, 0, 0, 'PRESENT', 'SYSTEM'),
        ('ATTENDANCE', emp2, CURRENT_DATE - 1, 'Morning Shift', (CURRENT_DATE - 1 + TIME '08:15')::timestamptz, (CURRENT_DATE - 1 + TIME '17:00')::timestamptz, 465, 15, 0, 'LATE', 'SYSTEM'),
        ('ATTENDANCE', emp3, CURRENT_DATE - 1, 'Morning Shift', (CURRENT_DATE - 1 + TIME '08:00')::timestamptz, (CURRENT_DATE - 1 + TIME '18:00')::timestamptz, 540, 0, 60, 'PRESENT', 'SYSTEM'),
        ('ATTENDANCE', emp4, CURRENT_DATE - 1, 'Morning Shift', (CURRENT_DATE - 1 + TIME '08:05')::timestamptz, (CURRENT_DATE - 1 + TIME '17:00')::timestamptz, 475, 5, 0, 'LATE', 'SYSTEM'),
        ('ATTENDANCE', emp6, CURRENT_DATE - 1, 'Morning Shift', (CURRENT_DATE - 1 + TIME '08:00')::timestamptz, (CURRENT_DATE - 1 + TIME '17:00')::timestamptz, 480, 0, 0, 'PRESENT', 'SYSTEM'),
        ('ATTENDANCE', emp7, CURRENT_DATE - 1, 'Morning Shift', (CURRENT_DATE - 1 + TIME '08:30')::timestamptz, (CURRENT_DATE - 1 + TIME '17:00')::timestamptz, 450, 30, 0, 'LATE', 'SYSTEM'),
        ('ATTENDANCE', emp8, CURRENT_DATE - 1, 'Morning Shift', (CURRENT_DATE - 1 + TIME '08:00')::timestamptz, (CURRENT_DATE - 1 + TIME '19:00')::timestamptz, 600, 0, 120, 'PRESENT', 'SYSTEM'),
        ('ATTENDANCE', emp9, CURRENT_DATE - 1, 'Morning Shift', (CURRENT_DATE - 1 + TIME '08:00')::timestamptz, (CURRENT_DATE - 1 + TIME '17:00')::timestamptz, 480, 0, 0, 'PRESENT', 'SYSTEM'),
        ('ATTENDANCE', emp1, CURRENT_DATE - 2, 'Morning Shift', (CURRENT_DATE - 2 + TIME '08:00')::timestamptz, (CURRENT_DATE - 2 + TIME '17:00')::timestamptz, 480, 0, 0, 'PRESENT', 'SYSTEM'),
        ('ATTENDANCE', emp2, CURRENT_DATE - 2, 'Morning Shift', (CURRENT_DATE - 2 + TIME '08:00')::timestamptz, (CURRENT_DATE - 2 + TIME '17:30')::timestamptz, 510, 0, 30, 'PRESENT', 'SYSTEM');

    -- 4. Cập nhật/Thêm 10 records cho bảng `payroll_records`
    INSERT INTO payroll_records (
        record_type, employee_id, name, period_start, period_end, status, base_amount, overtime_amount, deduction_amount, final_amount
    ) VALUES
        ('PAYROLL_ITEM', emp1, 'Lương Tháng 4', '2026-04-01', '2026-04-30', 'PUBLISHED', 15000000, 500000, 100000, 15400000),
        ('PAYROLL_ITEM', emp2, 'Lương Tháng 4', '2026-04-01', '2026-04-30', 'PUBLISHED', 14000000, 0, 200000, 13800000),
        ('PAYROLL_ITEM', emp3, 'Lương Tháng 4', '2026-04-01', '2026-04-30', 'PUBLISHED', 20000000, 1500000, 0, 21500000),
        ('PAYROLL_ITEM', emp4, 'Lương Tháng 4', '2026-04-01', '2026-04-30', 'PUBLISHED', 13000000, 200000, 50000, 13150000),
        ('PAYROLL_ITEM', emp5, 'Lương Tháng 4', '2026-04-01', '2026-04-30', 'PUBLISHED', 16000000, 0, 0, 16000000),
        ('PAYROLL_ITEM', emp6, 'Lương Tháng 4', '2026-04-01', '2026-04-30', 'PUBLISHED', 25000000, 0, 0, 25000000),
        ('PAYROLL_ITEM', emp7, 'Lương Tháng 4', '2026-04-01', '2026-04-30', 'PUBLISHED', 22000000, 800000, 300000, 22500000),
        ('PAYROLL_ITEM', emp8, 'Lương Tháng 4', '2026-04-01', '2026-04-30', 'PUBLISHED', 18000000, 2000000, 0, 20000000),
        ('PAYROLL_ITEM', emp9, 'Lương Tháng 4', '2026-04-01', '2026-04-30', 'PUBLISHED', 17000000, 0, 0, 17000000),
        ('PAYROLL_ITEM', emp10, 'Lương Tháng 4', '2026-04-01', '2026-04-30', 'PUBLISHED', 15000000, 100000, 150000, 14950000);

    -- 5. Cập nhật/Thêm 10 records cho bảng `system_records` (Tickets)
    INSERT INTO system_records (
        record_type, employee_id, related_entity_type, status, title, description, action
    ) VALUES
        ('TICKET', emp1, 'SUPPORT', 'OPEN', 'Máy tính khởi động chậm', 'Máy tính của tôi khởi động mất 15 phút, cần IT kiểm tra', 'CREATE'),
        ('TICKET', emp2, 'SUPPORT', 'IN_PROGRESS', 'Lỗi phần mềm kế toán', 'Không thể đăng nhập vào phần mềm kế toán từ sáng', 'CREATE'),
        ('TICKET', emp3, 'SUPPORT', 'RESOLVED', 'Xin cấp chuột mới', 'Chuột cũ bị hỏng click chuột phải', 'CREATE'),
        ('TICKET', emp4, 'SUPPORT', 'OPEN', 'Mạng wifi yếu ở khu vực HR', 'Khu vực HR sóng wifi chỉ có 1 vạch', 'CREATE'),
        ('TICKET', emp6, 'SUPPORT', 'RESOLVED', 'Cài đặt phần mềm Photoshop', 'Cần cài photoshop để phục vụ công việc design', 'CREATE'),
        ('TICKET', emp7, 'SUPPORT', 'IN_PROGRESS', 'Lỗi máy in tầng 2', 'Máy in tầng 2 bị kẹt giấy không in được', 'CREATE'),
        ('TICKET', emp8, 'SUPPORT', 'OPEN', 'Không nhận được email thông báo', 'Từ qua đến nay tôi không nhận được email nào từ hệ thống', 'CREATE'),
        ('TICKET', emp9, 'SUPPORT', 'RESOLVED', 'Yêu cầu thay ghế ngồi', 'Ghế ngồi bị gãy tựa lưng', 'CREATE'),
        ('TICKET', emp1, 'SUPPORT', 'IN_PROGRESS', 'Quên mật khẩu hệ thống nội bộ', 'Tôi không nhớ mật khẩu hệ thống chấm công', 'CREATE'),
        ('TICKET', emp2, 'SUPPORT', 'OPEN', 'Đăng ký tham gia khóa học', 'Tôi muốn đăng ký khóa học kỹ năng mềm tuần tới', 'CREATE');

END $$;

COMMIT;
