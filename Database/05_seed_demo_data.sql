BEGIN;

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
    start_date,
    last_login_at
) VALUES
    (
        'admin@workforce.local',
        '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq',
        'ADMIN',
        'ACTIVE',
        'ADM001',
        'System Admin',
        '0900000001',
        DATE '1990-01-10',
        'OTHER',
        'Operations',
        'HR Manager',
        'FULL_TIME',
        25000000,
        0,
        DATE '2022-01-03',
        CURRENT_TIMESTAMP - INTERVAL '2 hours'
    ),
    (
        'an.nguyen@workforce.local',
        '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq',
        'EMPLOYEE',
        'ACTIVE',
        'EMP001',
        'An Nguyen',
        '0900000002',
        DATE '1998-04-11',
        'FEMALE',
        'Operations',
        'Cashier',
        'FULL_TIME',
        12000000,
        0,
        DATE '2024-03-01',
        CURRENT_TIMESTAMP - INTERVAL '1 day'
    ),
    (
        'binh.tran@workforce.local',
        '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq',
        'EMPLOYEE',
        'ACTIVE',
        'EMP002',
        'Binh Tran',
        '0900000003',
        DATE '1997-09-22',
        'MALE',
        'Operations',
        'Server',
        'FULL_TIME',
        11500000,
        0,
        DATE '2024-03-01',
        CURRENT_TIMESTAMP - INTERVAL '8 hours'
    ),
    (
        'chi.le@workforce.local',
        '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq',
        'EMPLOYEE',
        'ACTIVE',
        'EMP003',
        'Chi Le',
        '0900000004',
        DATE '2000-06-15',
        'FEMALE',
        'Kitchen',
        'Kitchen Staff',
        'PART_TIME',
        0,
        50000,
        DATE '2024-05-15',
        NULL
    ),
    (
        'dung.pham@workforce.local',
        '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq',
        'EMPLOYEE',
        'ACTIVE',
        'EMP004',
        'Dung Pham',
        '0900000005',
        DATE '1996-11-30',
        'MALE',
        'Warehouse',
        'Stock Clerk',
        'FULL_TIME',
        11000000,
        0,
        DATE '2023-11-10',
        NULL
    ),
    (
        'giang.hoang@workforce.local',
        '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq',
        'EMPLOYEE',
        'ACTIVE',
        'EMP005',
        'Giang Hoang',
        '0900000006',
        DATE '1999-02-09',
        'FEMALE',
        'Operations',
        'Barista',
        'CONTRACT',
        8000000,
        0,
        DATE '2025-01-15',
        NULL
    ),
    (
        'huy.vu@workforce.local',
        '$2y$10$sAODsBASgxMJI0M.cElyVuQglIOaHd8LTmpRW5q0CyDiWIK9bAzMq',
        'EMPLOYEE',
        'ACTIVE',
        'EMP006',
        'Huy Vu',
        '0900000007',
        DATE '2001-12-18',
        'MALE',
        'Operations',
        'Support Staff',
        'PART_TIME',
        0,
        50000,
        DATE '2025-03-20',
        NULL
    )
ON CONFLICT (email) DO UPDATE SET
    password = EXCLUDED.password,
    role = EXCLUDED.role,
    status = EXCLUDED.status,
    employee_code = EXCLUDED.employee_code,
    full_name = EXCLUDED.full_name,
    phone = EXCLUDED.phone,
    date_of_birth = EXCLUDED.date_of_birth,
    gender = EXCLUDED.gender,
    department = EXCLUDED.department,
    position = EXCLUDED.position,
    employment_type = EXCLUDED.employment_type,
    base_salary = EXCLUDED.base_salary,
    hourly_rate = EXCLUDED.hourly_rate,
    start_date = EXCLUDED.start_date,
    last_login_at = EXCLUDED.last_login_at,
    deleted_at = NULL;

DO $$
DECLARE
    admin_id BIGINT;
    an_id BIGINT;
    binh_id BIGINT;
    chi_id BIGINT;
    dung_id BIGINT;
    giang_id BIGINT;
    huy_id BIGINT;
    approved_leave_id BIGINT;
    pending_leave_id BIGINT;
    schedule_period_id BIGINT;
    morning_template_id BIGINT;
    afternoon_template_id BIGINT;
    night_template_id BIGINT;
    slot_mon_morning_id BIGINT;
    slot_mon_afternoon_id BIGINT;
    slot_tue_morning_id BIGINT;
    slot_wed_night_id BIGINT;
    assignment_an_id BIGINT;
    assignment_binh_id BIGINT;
    assignment_chi_id BIGINT;
    assignment_dung_id BIGINT;
    assignment_giang_id BIGINT;
    payroll_period_id BIGINT;
    payroll_item_an_id BIGINT;
    payroll_item_binh_id BIGINT;
    payroll_item_chi_id BIGINT;
    demo_week_start DATE := date_trunc('week', CURRENT_DATE)::date + 7;
    demo_week_end DATE := date_trunc('week', CURRENT_DATE)::date + 13;
    payroll_start DATE := (date_trunc('month', CURRENT_DATE)::date - INTERVAL '1 month')::date;
    payroll_end DATE := (date_trunc('month', CURRENT_DATE)::date - INTERVAL '1 day')::date;
BEGIN
    SELECT id INTO admin_id FROM users WHERE email = 'admin@workforce.local';
    SELECT id INTO an_id FROM users WHERE email = 'an.nguyen@workforce.local';
    SELECT id INTO binh_id FROM users WHERE email = 'binh.tran@workforce.local';
    SELECT id INTO chi_id FROM users WHERE email = 'chi.le@workforce.local';
    SELECT id INTO dung_id FROM users WHERE email = 'dung.pham@workforce.local';
    SELECT id INTO giang_id FROM users WHERE email = 'giang.hoang@workforce.local';
    SELECT id INTO huy_id FROM users WHERE email = 'huy.vu@workforce.local';

    SELECT id
    INTO schedule_period_id
    FROM work_records
    WHERE record_type = 'SCHEDULE_PERIOD'
      AND week_start_date = demo_week_start
      AND deleted_at IS NULL
    LIMIT 1;

    IF schedule_period_id IS NULL THEN
        INSERT INTO work_records (
            record_type,
            week_start_date,
            week_end_date,
            record_status,
            source,
            note,
            meta_json,
            created_by
        ) VALUES (
            'SCHEDULE_PERIOD',
            demo_week_start,
            demo_week_end,
            'PUBLISHED',
            'SEED',
            'Demo schedule period for phase 3',
            jsonb_build_object(
                'registration_open_at', (demo_week_start - INTERVAL '7 days'),
                'registration_close_at', (demo_week_start - INTERVAL '2 days'),
                'published_at', CURRENT_TIMESTAMP
            ),
            admin_id
        )
        RETURNING id INTO schedule_period_id;
    ELSE
        UPDATE work_records
        SET week_end_date = demo_week_end,
            record_status = 'PUBLISHED',
            source = 'SEED',
            note = 'Demo schedule period for phase 3',
            meta_json = jsonb_build_object(
                'registration_open_at', (demo_week_start - INTERVAL '7 days'),
                'registration_close_at', (demo_week_start - INTERVAL '2 days'),
                'published_at', CURRENT_TIMESTAMP
            ),
            created_by = admin_id,
            deleted_at = NULL
        WHERE id = schedule_period_id;
    END IF;

    SELECT id INTO morning_template_id
    FROM work_records
    WHERE record_type = 'SHIFT_TEMPLATE'
      AND shift_name = 'Morning Shift'
      AND deleted_at IS NULL
    LIMIT 1;

    IF morning_template_id IS NULL THEN
        INSERT INTO work_records (
            record_type,
            shift_name,
            start_time,
            end_time,
            break_minutes,
            record_status,
            is_night_shift,
            source,
            note,
            meta_json,
            created_by
        ) VALUES (
            'SHIFT_TEMPLATE',
            'Morning Shift',
            TIME '08:00',
            TIME '12:00',
            15,
            'DRAFT',
            FALSE,
            'SEED',
            'Reusable demo template',
            jsonb_build_object('template_code', 'TMP-MORNING'),
            admin_id
        )
        RETURNING id INTO morning_template_id;
    END IF;

    SELECT id INTO afternoon_template_id
    FROM work_records
    WHERE record_type = 'SHIFT_TEMPLATE'
      AND shift_name = 'Afternoon Shift'
      AND deleted_at IS NULL
    LIMIT 1;

    IF afternoon_template_id IS NULL THEN
        INSERT INTO work_records (
            record_type,
            shift_name,
            start_time,
            end_time,
            break_minutes,
            record_status,
            is_night_shift,
            source,
            note,
            meta_json,
            created_by
        ) VALUES (
            'SHIFT_TEMPLATE',
            'Afternoon Shift',
            TIME '13:00',
            TIME '17:00',
            15,
            'DRAFT',
            FALSE,
            'SEED',
            'Reusable demo template',
            jsonb_build_object('template_code', 'TMP-AFTERNOON'),
            admin_id
        )
        RETURNING id INTO afternoon_template_id;
    END IF;

    SELECT id INTO night_template_id
    FROM work_records
    WHERE record_type = 'SHIFT_TEMPLATE'
      AND shift_name = 'Night Shift'
      AND deleted_at IS NULL
    LIMIT 1;

    IF night_template_id IS NULL THEN
        INSERT INTO work_records (
            record_type,
            shift_name,
            start_time,
            end_time,
            break_minutes,
            record_status,
            is_night_shift,
            source,
            note,
            meta_json,
            created_by
        ) VALUES (
            'SHIFT_TEMPLATE',
            'Night Shift',
            TIME '22:00',
            TIME '06:00',
            30,
            'DRAFT',
            TRUE,
            'SEED',
            'Reusable demo template',
            jsonb_build_object('template_code', 'TMP-NIGHT'),
            admin_id
        )
        RETURNING id INTO night_template_id;
    END IF;

    SELECT id INTO slot_mon_morning_id
    FROM work_records
    WHERE record_type = 'SHIFT_SLOT'
      AND parent_id = schedule_period_id
      AND work_date = demo_week_start
      AND shift_name = 'Morning Shift'
      AND deleted_at IS NULL
    LIMIT 1;

    IF slot_mon_morning_id IS NULL THEN
        INSERT INTO work_records (
            parent_id,
            record_type,
            work_date,
            shift_name,
            start_time,
            end_time,
            break_minutes,
            required_headcount,
            record_status,
            is_night_shift,
            source,
            meta_json,
            created_by
        ) VALUES (
            schedule_period_id,
            'SHIFT_SLOT',
            demo_week_start,
            'Morning Shift',
            TIME '08:00',
            TIME '12:00',
            15,
            2,
            'FILLED',
            FALSE,
            'SEED',
            jsonb_build_object('template_id', morning_template_id),
            admin_id
        )
        RETURNING id INTO slot_mon_morning_id;
    END IF;

    SELECT id INTO slot_mon_afternoon_id
    FROM work_records
    WHERE record_type = 'SHIFT_SLOT'
      AND parent_id = schedule_period_id
      AND work_date = demo_week_start
      AND shift_name = 'Afternoon Shift'
      AND deleted_at IS NULL
    LIMIT 1;

    IF slot_mon_afternoon_id IS NULL THEN
        INSERT INTO work_records (
            parent_id,
            record_type,
            work_date,
            shift_name,
            start_time,
            end_time,
            break_minutes,
            required_headcount,
            record_status,
            is_night_shift,
            source,
            meta_json,
            created_by
        ) VALUES (
            schedule_period_id,
            'SHIFT_SLOT',
            demo_week_start,
            'Afternoon Shift',
            TIME '13:00',
            TIME '17:00',
            15,
            2,
            'UNDERSTAFFED',
            FALSE,
            'SEED',
            jsonb_build_object('template_id', afternoon_template_id),
            admin_id
        )
        RETURNING id INTO slot_mon_afternoon_id;
    END IF;

    SELECT id INTO slot_tue_morning_id
    FROM work_records
    WHERE record_type = 'SHIFT_SLOT'
      AND parent_id = schedule_period_id
      AND work_date = demo_week_start + 1
      AND shift_name = 'Morning Shift'
      AND deleted_at IS NULL
    LIMIT 1;

    IF slot_tue_morning_id IS NULL THEN
        INSERT INTO work_records (
            parent_id,
            record_type,
            work_date,
            shift_name,
            start_time,
            end_time,
            break_minutes,
            required_headcount,
            record_status,
            is_night_shift,
            source,
            meta_json,
            created_by
        ) VALUES (
            schedule_period_id,
            'SHIFT_SLOT',
            demo_week_start + 1,
            'Morning Shift',
            TIME '08:00',
            TIME '12:00',
            15,
            1,
            'FILLED',
            FALSE,
            'SEED',
            jsonb_build_object('template_id', morning_template_id),
            admin_id
        )
        RETURNING id INTO slot_tue_morning_id;
    END IF;

    SELECT id INTO slot_wed_night_id
    FROM work_records
    WHERE record_type = 'SHIFT_SLOT'
      AND parent_id = schedule_period_id
      AND work_date = demo_week_start + 2
      AND shift_name = 'Night Shift'
      AND deleted_at IS NULL
    LIMIT 1;

    IF slot_wed_night_id IS NULL THEN
        INSERT INTO work_records (
            parent_id,
            record_type,
            work_date,
            shift_name,
            start_time,
            end_time,
            break_minutes,
            required_headcount,
            record_status,
            is_night_shift,
            source,
            meta_json,
            created_by
        ) VALUES (
            schedule_period_id,
            'SHIFT_SLOT',
            demo_week_start + 2,
            'Night Shift',
            TIME '22:00',
            TIME '06:00',
            30,
            1,
            'UNDERSTAFFED',
            TRUE,
            'SEED',
            jsonb_build_object('template_id', night_template_id),
            admin_id
        )
        RETURNING id INTO slot_wed_night_id;
    END IF;

    INSERT INTO work_records (
        parent_id,
        record_type,
        employee_id,
        work_date,
        preference_level,
        record_status,
        source,
        meta_json,
        created_by
    )
    VALUES
        (slot_mon_morning_id, 'REGISTRATION', an_id, demo_week_start, 5, 'ACCEPTED', 'SEED', jsonb_build_object('channel', 'employee_portal'), admin_id),
        (slot_mon_morning_id, 'REGISTRATION', binh_id, demo_week_start, 4, 'ACCEPTED', 'SEED', jsonb_build_object('channel', 'employee_portal'), admin_id),
        (slot_mon_afternoon_id, 'REGISTRATION', chi_id, demo_week_start, 5, 'PENDING', 'SEED', jsonb_build_object('channel', 'employee_portal'), admin_id),
        (slot_tue_morning_id, 'REGISTRATION', dung_id, demo_week_start + 1, 4, 'ACCEPTED', 'SEED', jsonb_build_object('channel', 'employee_portal'), admin_id),
        (slot_wed_night_id, 'REGISTRATION', giang_id, demo_week_start + 2, 3, 'ACCEPTED', 'SEED', jsonb_build_object('channel', 'employee_portal'), admin_id)
    ON CONFLICT DO NOTHING;

    SELECT id INTO assignment_an_id
    FROM work_records
    WHERE record_type = 'ASSIGNMENT'
      AND parent_id = slot_mon_morning_id
      AND employee_id = an_id
      AND deleted_at IS NULL
    LIMIT 1;

    IF assignment_an_id IS NULL THEN
        INSERT INTO work_records (
            parent_id,
            record_type,
            employee_id,
            work_date,
            shift_name,
            start_time,
            end_time,
            break_minutes,
            record_status,
            source,
            meta_json,
            created_by
        ) VALUES (
            slot_mon_morning_id,
            'ASSIGNMENT',
            an_id,
            demo_week_start,
            'Morning Shift',
            TIME '08:00',
            TIME '12:00',
            15,
            'ASSIGNED',
            'SEED',
            jsonb_build_object('assigned_at', CURRENT_TIMESTAMP),
            admin_id
        )
        RETURNING id INTO assignment_an_id;
    END IF;

    SELECT id INTO assignment_binh_id
    FROM work_records
    WHERE record_type = 'ASSIGNMENT'
      AND parent_id = slot_mon_morning_id
      AND employee_id = binh_id
      AND deleted_at IS NULL
    LIMIT 1;

    IF assignment_binh_id IS NULL THEN
        INSERT INTO work_records (
            parent_id,
            record_type,
            employee_id,
            work_date,
            shift_name,
            start_time,
            end_time,
            break_minutes,
            record_status,
            source,
            meta_json,
            created_by
        ) VALUES (
            slot_mon_morning_id,
            'ASSIGNMENT',
            binh_id,
            demo_week_start,
            'Morning Shift',
            TIME '08:00',
            TIME '12:00',
            15,
            'ASSIGNED',
            'SEED',
            jsonb_build_object('assigned_at', CURRENT_TIMESTAMP),
            admin_id
        )
        RETURNING id INTO assignment_binh_id;
    END IF;

    SELECT id INTO assignment_chi_id
    FROM work_records
    WHERE record_type = 'ASSIGNMENT'
      AND parent_id = slot_mon_afternoon_id
      AND employee_id = chi_id
      AND deleted_at IS NULL
    LIMIT 1;

    IF assignment_chi_id IS NULL THEN
        INSERT INTO work_records (
            parent_id,
            record_type,
            employee_id,
            work_date,
            shift_name,
            start_time,
            end_time,
            break_minutes,
            record_status,
            source,
            meta_json,
            created_by
        ) VALUES (
            slot_mon_afternoon_id,
            'ASSIGNMENT',
            chi_id,
            demo_week_start,
            'Afternoon Shift',
            TIME '13:00',
            TIME '17:00',
            15,
            'ASSIGNED',
            'SEED',
            jsonb_build_object('assigned_at', CURRENT_TIMESTAMP),
            admin_id
        )
        RETURNING id INTO assignment_chi_id;
    END IF;

    SELECT id INTO assignment_dung_id
    FROM work_records
    WHERE record_type = 'ASSIGNMENT'
      AND parent_id = slot_tue_morning_id
      AND employee_id = dung_id
      AND deleted_at IS NULL
    LIMIT 1;

    IF assignment_dung_id IS NULL THEN
        INSERT INTO work_records (
            parent_id,
            record_type,
            employee_id,
            work_date,
            shift_name,
            start_time,
            end_time,
            break_minutes,
            record_status,
            source,
            meta_json,
            created_by
        ) VALUES (
            slot_tue_morning_id,
            'ASSIGNMENT',
            dung_id,
            demo_week_start + 1,
            'Morning Shift',
            TIME '08:00',
            TIME '12:00',
            15,
            'ASSIGNED',
            'SEED',
            jsonb_build_object('assigned_at', CURRENT_TIMESTAMP),
            admin_id
        )
        RETURNING id INTO assignment_dung_id;
    END IF;

    SELECT id INTO assignment_giang_id
    FROM work_records
    WHERE record_type = 'ASSIGNMENT'
      AND parent_id = slot_wed_night_id
      AND employee_id = giang_id
      AND deleted_at IS NULL
    LIMIT 1;

    IF assignment_giang_id IS NULL THEN
        INSERT INTO work_records (
            parent_id,
            record_type,
            employee_id,
            work_date,
            shift_name,
            start_time,
            end_time,
            break_minutes,
            record_status,
            source,
            meta_json,
            created_by
        ) VALUES (
            slot_wed_night_id,
            'ASSIGNMENT',
            giang_id,
            demo_week_start + 2,
            'Night Shift',
            TIME '22:00',
            TIME '06:00',
            30,
            'REMOVED',
            'SEED',
            jsonb_build_object(
                'assigned_at', CURRENT_TIMESTAMP - INTERVAL '1 day',
                'removed_at', CURRENT_TIMESTAMP,
                'removal_reason', 'AUTO_REMOVED_DUE_TO_APPROVED_LEAVE'
            ),
            admin_id
        )
        RETURNING id INTO assignment_giang_id;
    END IF;

    INSERT INTO work_records (
        parent_id,
        record_type,
        employee_id,
        work_date,
        shift_name,
        check_in_at,
        check_out_at,
        worked_minutes,
        late_minutes,
        overtime_minutes,
        record_status,
        source,
        meta_json,
        created_by
    )
    VALUES
        (
            assignment_an_id,
            'ATTENDANCE',
            an_id,
            demo_week_start,
            'Morning Shift',
            (demo_week_start + TIME '08:02')::timestamptz,
            (demo_week_start + TIME '12:10')::timestamptz,
            233,
            2,
            10,
            'PRESENT',
            'SEED',
            jsonb_build_object('capture_method', 'manual_import'),
            admin_id
        ),
        (
            assignment_binh_id,
            'ATTENDANCE',
            binh_id,
            demo_week_start,
            'Morning Shift',
            (demo_week_start + TIME '08:15')::timestamptz,
            (demo_week_start + TIME '12:00')::timestamptz,
            210,
            15,
            0,
            'LATE',
            'SEED',
            jsonb_build_object('capture_method', 'manual_import'),
            admin_id
        ),
        (
            assignment_dung_id,
            'ATTENDANCE',
            dung_id,
            demo_week_start + 1,
            'Morning Shift',
            NULL,
            NULL,
            0,
            0,
            0,
            'ABSENT',
            'SEED',
            jsonb_build_object('capture_method', 'manual_import'),
            admin_id
        )
    ON CONFLICT DO NOTHING;

    SELECT id
    INTO approved_leave_id
    FROM leave_requests
    WHERE employee_id = giang_id
      AND leave_type = 'SICK'
      AND start_date = demo_week_start + 2
      AND end_date = demo_week_start + 2
    LIMIT 1;

    IF approved_leave_id IS NULL THEN
        INSERT INTO leave_requests (
            employee_id,
            leave_type,
            start_date,
            end_date,
            reason,
            status,
            reviewed_by,
            reviewed_at,
            rejection_reason
        ) VALUES (
            giang_id,
            'SICK',
            demo_week_start + 2,
            demo_week_start + 2,
            'Medical appointment',
            'APPROVED',
            admin_id,
            CURRENT_TIMESTAMP,
            NULL
        )
        RETURNING id INTO approved_leave_id;
    END IF;

    SELECT id
    INTO pending_leave_id
    FROM leave_requests
    WHERE employee_id = huy_id
      AND leave_type = 'ANNUAL'
      AND start_date = demo_week_start + 4
      AND end_date = demo_week_start + 4
    LIMIT 1;

    IF pending_leave_id IS NULL THEN
        INSERT INTO leave_requests (
            employee_id,
            leave_type,
            start_date,
            end_date,
            reason,
            status
        ) VALUES (
            huy_id,
            'ANNUAL',
            demo_week_start + 4,
            demo_week_start + 4,
            'Family event',
            'PENDING'
        )
        RETURNING id INTO pending_leave_id;
    END IF;

    SELECT id
    INTO payroll_period_id
    FROM payroll_records
    WHERE record_type = 'PERIOD'
      AND period_start = payroll_start
      AND period_end = payroll_end
    LIMIT 1;

    IF payroll_period_id IS NULL THEN
        INSERT INTO payroll_records (
            record_type,
            name,
            period_start,
            period_end,
            status,
            base_amount,
            overtime_amount,
            allowance_amount,
            deduction_amount,
            final_amount,
            calculation_snapshot_json,
            published_at,
            created_by
        ) VALUES (
            'PERIOD',
            to_char(payroll_start, 'YYYY-MM') || ' Payroll',
            payroll_start,
            payroll_end,
            'PUBLISHED',
            0,
            0,
            0,
            0,
            0,
            jsonb_build_object('generated_by', 'seed_script'),
            CURRENT_TIMESTAMP - INTERVAL '1 day',
            admin_id
        )
        RETURNING id INTO payroll_period_id;
    END IF;

    SELECT id
    INTO payroll_item_an_id
    FROM payroll_records
    WHERE record_type = 'ITEM'
      AND parent_id = payroll_period_id
      AND employee_id = an_id
    LIMIT 1;

    IF payroll_item_an_id IS NULL THEN
        INSERT INTO payroll_records (
            parent_id,
            record_type,
            employee_id,
            name,
            period_start,
            period_end,
            status,
            base_amount,
            overtime_amount,
            allowance_amount,
            deduction_amount,
            final_amount,
            calculation_snapshot_json,
            published_at,
            created_by
        ) VALUES (
            payroll_period_id,
            'ITEM',
            an_id,
            'Payroll - An Nguyen',
            payroll_start,
            payroll_end,
            'PUBLISHED',
            12000000,
            350000,
            500000,
            150000,
            12700000,
            jsonb_build_object('worked_days', 26, 'overtime_hours', 7),
            CURRENT_TIMESTAMP - INTERVAL '1 day',
            admin_id
        )
        RETURNING id INTO payroll_item_an_id;
    END IF;

    SELECT id
    INTO payroll_item_binh_id
    FROM payroll_records
    WHERE record_type = 'ITEM'
      AND parent_id = payroll_period_id
      AND employee_id = binh_id
    LIMIT 1;

    IF payroll_item_binh_id IS NULL THEN
        INSERT INTO payroll_records (
            parent_id,
            record_type,
            employee_id,
            name,
            period_start,
            period_end,
            status,
            base_amount,
            overtime_amount,
            allowance_amount,
            deduction_amount,
            final_amount,
            calculation_snapshot_json,
            published_at,
            created_by
        ) VALUES (
            payroll_period_id,
            'ITEM',
            binh_id,
            'Payroll - Binh Tran',
            payroll_start,
            payroll_end,
            'PUBLISHED',
            11500000,
            220000,
            350000,
            100000,
            11970000,
            jsonb_build_object('worked_days', 26, 'overtime_hours', 4),
            CURRENT_TIMESTAMP - INTERVAL '1 day',
            admin_id
        )
        RETURNING id INTO payroll_item_binh_id;
    END IF;

    SELECT id
    INTO payroll_item_chi_id
    FROM payroll_records
    WHERE record_type = 'ITEM'
      AND parent_id = payroll_period_id
      AND employee_id = chi_id
    LIMIT 1;

    IF payroll_item_chi_id IS NULL THEN
        INSERT INTO payroll_records (
            parent_id,
            record_type,
            employee_id,
            name,
            period_start,
            period_end,
            status,
            base_amount,
            overtime_amount,
            allowance_amount,
            deduction_amount,
            final_amount,
            calculation_snapshot_json,
            published_at,
            created_by
        ) VALUES (
            payroll_period_id,
            'ITEM',
            chi_id,
            'Payroll - Chi Le',
            payroll_start,
            payroll_end,
            'PUBLISHED',
            0,
            180000,
            200000,
            0,
            4380000,
            jsonb_build_object('worked_hours', 80, 'hourly_rate', 50000),
            CURRENT_TIMESTAMP - INTERVAL '1 day',
            admin_id
        )
        RETURNING id INTO payroll_item_chi_id;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM system_records
        WHERE record_type = 'TICKET'
          AND employee_id = an_id
          AND related_entity_type = 'payroll_records'
          AND related_entity_id = payroll_item_an_id
          AND title = 'Payroll overtime mismatch'
    ) THEN
        INSERT INTO system_records (
            record_type,
            employee_id,
            related_entity_type,
            related_entity_id,
            status,
            title,
            description,
            input_snapshot_json
        ) VALUES (
            'TICKET',
            an_id,
            'payroll_records',
            payroll_item_an_id,
            'OPEN',
            'Payroll overtime mismatch',
            'Employee requests a review of overtime minutes on the published payroll item.',
            jsonb_build_object('source', 'payroll_portal', 'submitted_at', CURRENT_TIMESTAMP)
        );
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM system_records
        WHERE record_type = 'AUDIT'
          AND action = 'LEAVE_REQUEST_APPROVED'
          AND related_entity_type = 'leave_requests'
          AND related_entity_id = approved_leave_id
    ) THEN
        INSERT INTO system_records (
            record_type,
            employee_id,
            actor_user_id,
            related_entity_type,
            related_entity_id,
            status,
            action,
            old_value_json,
            new_value_json,
            description
        ) VALUES (
            'AUDIT',
            giang_id,
            admin_id,
            'leave_requests',
            approved_leave_id,
            'RECORDED',
            'LEAVE_REQUEST_APPROVED',
            jsonb_build_object('status', 'PENDING'),
            jsonb_build_object('status', 'APPROVED'),
            'Approved sick leave and removed conflicting assignment.'
        );
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM system_records
        WHERE record_type = 'AI_REPORT'
          AND related_entity_type = 'work_records'
          AND related_entity_id = schedule_period_id
          AND model_name = 'gpt-4.1-mini'
    ) THEN
        INSERT INTO system_records (
            record_type,
            related_entity_type,
            related_entity_id,
            status,
            title,
            description,
            input_snapshot_json,
            output_json,
            model_name
        ) VALUES (
            'AI_REPORT',
            'work_records',
            schedule_period_id,
            'GENERATED',
            'Weekly staffing recommendation',
            'AI suggested one more employee for the Wednesday night shift.',
            jsonb_build_object('schedule_period_id', schedule_period_id),
            jsonb_build_object('recommendation', 'Add one backup employee to the Wednesday night shift'),
            'gpt-4.1-mini'
        );
    END IF;
END
$$;

COMMIT;
