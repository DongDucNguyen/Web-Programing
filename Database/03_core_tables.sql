CREATE TABLE IF NOT EXISTS users (
    id BIGSERIAL PRIMARY KEY,
    email CITEXT NOT NULL,
    password TEXT NOT NULL,
    role user_role_enum NOT NULL DEFAULT 'EMPLOYEE',
    status user_status_enum NOT NULL DEFAULT 'ACTIVE',
    employee_code VARCHAR(50) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(25),
    date_of_birth DATE,
    gender gender_enum,
    department VARCHAR(100),
    position VARCHAR(100),
    employment_type employment_type_enum NOT NULL DEFAULT 'FULL_TIME',
    base_salary NUMERIC(14, 2) NOT NULL DEFAULT 0,
    hourly_rate NUMERIC(14, 2) NOT NULL DEFAULT 0,
    start_date DATE,
    last_login_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMPTZ,
    CONSTRAINT users_email_unique UNIQUE (email),
    CONSTRAINT users_employee_code_unique UNIQUE (employee_code),
    CONSTRAINT users_base_salary_non_negative_ck CHECK (base_salary >= 0),
    CONSTRAINT users_hourly_rate_non_negative_ck CHECK (hourly_rate >= 0)
);

CREATE TABLE IF NOT EXISTS work_records (
    id BIGSERIAL PRIMARY KEY,
    parent_id BIGINT REFERENCES work_records (id) ON DELETE RESTRICT,
    record_type work_record_type_enum NOT NULL,
    employee_id BIGINT REFERENCES users (id) ON DELETE RESTRICT,
    week_start_date DATE,
    week_end_date DATE,
    work_date DATE,
    shift_name VARCHAR(120),
    start_time TIME,
    end_time TIME,
    break_minutes INTEGER NOT NULL DEFAULT 0,
    required_headcount INTEGER,
    preference_level SMALLINT,
    record_status work_record_status_enum NOT NULL,
    check_in_at TIMESTAMPTZ,
    check_out_at TIMESTAMPTZ,
    worked_minutes INTEGER,
    late_minutes INTEGER,
    overtime_minutes INTEGER,
    is_night_shift BOOLEAN NOT NULL DEFAULT FALSE,
    source VARCHAR(50),
    note TEXT,
    meta_json JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_by BIGINT REFERENCES users (id) ON DELETE SET NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMPTZ,
    CONSTRAINT work_records_break_minutes_non_negative_ck CHECK (break_minutes >= 0),
    CONSTRAINT work_records_required_headcount_positive_ck CHECK (required_headcount IS NULL OR required_headcount > 0),
    CONSTRAINT work_records_preference_level_range_ck CHECK (preference_level IS NULL OR preference_level BETWEEN 1 AND 5),
    CONSTRAINT work_records_worked_minutes_non_negative_ck CHECK (worked_minutes IS NULL OR worked_minutes >= 0),
    CONSTRAINT work_records_late_minutes_non_negative_ck CHECK (late_minutes IS NULL OR late_minutes >= 0),
    CONSTRAINT work_records_overtime_minutes_non_negative_ck CHECK (overtime_minutes IS NULL OR overtime_minutes >= 0),
    CONSTRAINT work_records_week_range_valid_ck CHECK (
        week_start_date IS NULL
        OR week_end_date IS NULL
        OR week_start_date <= week_end_date
    ),
    CONSTRAINT work_records_shift_time_not_equal_ck CHECK (
        start_time IS NULL
        OR end_time IS NULL
        OR start_time <> end_time
    )
);

CREATE TABLE IF NOT EXISTS leave_requests (
    id BIGSERIAL PRIMARY KEY,
    employee_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    leave_type leave_type_enum NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason TEXT NOT NULL,
    status leave_status_enum NOT NULL DEFAULT 'PENDING',
    reviewed_by BIGINT REFERENCES users (id) ON DELETE SET NULL,
    reviewed_at TIMESTAMPTZ,
    rejection_reason TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT leave_requests_date_range_valid_ck CHECK (start_date <= end_date)
);

CREATE TABLE IF NOT EXISTS payroll_records (
    id BIGSERIAL PRIMARY KEY,
    parent_id BIGINT REFERENCES payroll_records (id) ON DELETE RESTRICT,
    record_type payroll_record_type_enum NOT NULL,
    employee_id BIGINT REFERENCES users (id) ON DELETE RESTRICT,
    name VARCHAR(150) NOT NULL,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    status payroll_status_enum NOT NULL,
    base_amount NUMERIC(14, 2) NOT NULL DEFAULT 0,
    overtime_amount NUMERIC(14, 2) NOT NULL DEFAULT 0,
    allowance_amount NUMERIC(14, 2) NOT NULL DEFAULT 0,
    deduction_amount NUMERIC(14, 2) NOT NULL DEFAULT 0,
    final_amount NUMERIC(14, 2) NOT NULL DEFAULT 0,
    calculation_snapshot_json JSONB NOT NULL DEFAULT '{}'::jsonb,
    published_at TIMESTAMPTZ,
    created_by BIGINT REFERENCES users (id) ON DELETE SET NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT payroll_records_date_range_valid_ck CHECK (period_start <= period_end),
    CONSTRAINT payroll_records_base_amount_non_negative_ck CHECK (base_amount >= 0),
    CONSTRAINT payroll_records_overtime_amount_non_negative_ck CHECK (overtime_amount >= 0),
    CONSTRAINT payroll_records_allowance_amount_non_negative_ck CHECK (allowance_amount >= 0),
    CONSTRAINT payroll_records_deduction_amount_non_negative_ck CHECK (deduction_amount >= 0),
    CONSTRAINT payroll_records_final_amount_non_negative_ck CHECK (final_amount >= 0)
);

CREATE TABLE IF NOT EXISTS system_records (
    id BIGSERIAL PRIMARY KEY,
    record_type system_record_type_enum NOT NULL,
    employee_id BIGINT REFERENCES users (id) ON DELETE SET NULL,
    actor_user_id BIGINT REFERENCES users (id) ON DELETE SET NULL,
    related_entity_type VARCHAR(50),
    related_entity_id BIGINT,
    status system_record_status_enum NOT NULL,
    title VARCHAR(200),
    description TEXT,
    action VARCHAR(100),
    input_snapshot_json JSONB NOT NULL DEFAULT '{}'::jsonb,
    output_json JSONB NOT NULL DEFAULT '{}'::jsonb,
    old_value_json JSONB NOT NULL DEFAULT '{}'::jsonb,
    new_value_json JSONB NOT NULL DEFAULT '{}'::jsonb,
    model_name VARCHAR(100),
    handled_by BIGINT REFERENCES users (id) ON DELETE SET NULL,
    handled_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
