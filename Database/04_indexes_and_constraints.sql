CREATE OR REPLACE FUNCTION set_updated_at()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_users_set_updated_at ON users;
CREATE TRIGGER trg_users_set_updated_at
BEFORE UPDATE ON users
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();

DROP TRIGGER IF EXISTS trg_work_records_set_updated_at ON work_records;
CREATE TRIGGER trg_work_records_set_updated_at
BEFORE UPDATE ON work_records
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();

DROP TRIGGER IF EXISTS trg_leave_requests_set_updated_at ON leave_requests;
CREATE TRIGGER trg_leave_requests_set_updated_at
BEFORE UPDATE ON leave_requests
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();

DROP TRIGGER IF EXISTS trg_payroll_records_set_updated_at ON payroll_records;
CREATE TRIGGER trg_payroll_records_set_updated_at
BEFORE UPDATE ON payroll_records
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();

DROP TRIGGER IF EXISTS trg_system_records_set_updated_at ON system_records;
CREATE TRIGGER trg_system_records_set_updated_at
BEFORE UPDATE ON system_records
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();

ALTER TABLE work_records DROP CONSTRAINT IF EXISTS work_records_status_matches_type_ck;
ALTER TABLE work_records
ADD CONSTRAINT work_records_status_matches_type_ck CHECK (
    (record_type = 'SCHEDULE_PERIOD' AND record_status = ANY (
        ARRAY[
            'DRAFT'::work_record_status_enum,
            'REGISTRATION_OPEN'::work_record_status_enum,
            'REVIEWING'::work_record_status_enum,
            'PUBLISHED'::work_record_status_enum,
            'LOCKED'::work_record_status_enum
        ]
    ))
    OR (record_type = 'SHIFT_TEMPLATE' AND record_status = ANY (
        ARRAY[
            'DRAFT'::work_record_status_enum,
            'OPEN'::work_record_status_enum,
            'LOCKED'::work_record_status_enum
        ]
    ))
    OR (record_type = 'SHIFT_SLOT' AND record_status = ANY (
        ARRAY[
            'OPEN'::work_record_status_enum,
            'FILLED'::work_record_status_enum,
            'UNDERSTAFFED'::work_record_status_enum,
            'CANCELLED'::work_record_status_enum
        ]
    ))
    OR (record_type = 'REGISTRATION' AND record_status = ANY (
        ARRAY[
            'PENDING'::work_record_status_enum,
            'ACCEPTED'::work_record_status_enum,
            'REJECTED'::work_record_status_enum,
            'WITHDRAWN'::work_record_status_enum
        ]
    ))
    OR (record_type = 'ASSIGNMENT' AND record_status = ANY (
        ARRAY[
            'ASSIGNED'::work_record_status_enum,
            'REMOVED'::work_record_status_enum
        ]
    ))
    OR (record_type = 'ATTENDANCE' AND record_status = ANY (
        ARRAY[
            'PRESENT'::work_record_status_enum,
            'LATE'::work_record_status_enum,
            'ABSENT'::work_record_status_enum,
            'HALF_DAY'::work_record_status_enum,
            'ON_LEAVE'::work_record_status_enum
        ]
    ))
);

ALTER TABLE work_records DROP CONSTRAINT IF EXISTS work_records_shape_ck;
ALTER TABLE work_records
ADD CONSTRAINT work_records_shape_ck CHECK (
    (record_type = 'SCHEDULE_PERIOD' AND employee_id IS NULL AND week_start_date IS NOT NULL AND week_end_date IS NOT NULL)
    OR (record_type = 'SHIFT_TEMPLATE' AND parent_id IS NULL AND employee_id IS NULL AND shift_name IS NOT NULL AND start_time IS NOT NULL AND end_time IS NOT NULL)
    OR (record_type = 'SHIFT_SLOT' AND parent_id IS NOT NULL AND work_date IS NOT NULL AND shift_name IS NOT NULL AND start_time IS NOT NULL AND end_time IS NOT NULL AND required_headcount IS NOT NULL)
    OR (record_type = 'REGISTRATION' AND parent_id IS NOT NULL AND employee_id IS NOT NULL AND work_date IS NOT NULL)
    OR (record_type = 'ASSIGNMENT' AND parent_id IS NOT NULL AND employee_id IS NOT NULL AND work_date IS NOT NULL)
    OR (record_type = 'ATTENDANCE' AND parent_id IS NOT NULL AND employee_id IS NOT NULL AND work_date IS NOT NULL)
);

ALTER TABLE leave_requests DROP CONSTRAINT IF EXISTS leave_requests_review_consistency_ck;
ALTER TABLE leave_requests
ADD CONSTRAINT leave_requests_review_consistency_ck CHECK (
    (status = 'PENDING' AND reviewed_by IS NULL AND reviewed_at IS NULL AND rejection_reason IS NULL)
    OR (status = 'APPROVED' AND reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL)
    OR (status = 'REJECTED' AND reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL AND rejection_reason IS NOT NULL)
    OR (status = 'CANCELLED')
);

ALTER TABLE payroll_records DROP CONSTRAINT IF EXISTS payroll_records_status_matches_type_ck;
ALTER TABLE payroll_records
ADD CONSTRAINT payroll_records_status_matches_type_ck CHECK (
    (record_type = 'PERIOD' AND employee_id IS NULL AND parent_id IS NULL AND status = ANY (
        ARRAY[
            'DRAFT'::payroll_status_enum,
            'CALCULATED'::payroll_status_enum,
            'REVIEWING'::payroll_status_enum,
            'PUBLISHED'::payroll_status_enum,
            'LOCKED'::payroll_status_enum
        ]
    ))
    OR (record_type = 'ITEM' AND employee_id IS NOT NULL AND parent_id IS NOT NULL AND status = ANY (
        ARRAY[
            'DRAFT'::payroll_status_enum,
            'READY'::payroll_status_enum,
            'PUBLISHED'::payroll_status_enum,
            'ADJUSTED'::payroll_status_enum
        ]
    ))
);

ALTER TABLE system_records DROP CONSTRAINT IF EXISTS system_records_shape_ck;
ALTER TABLE system_records
ADD CONSTRAINT system_records_shape_ck CHECK (
    (record_type = 'TICKET' AND status = ANY (
        ARRAY[
            'OPEN'::system_record_status_enum,
            'IN_PROGRESS'::system_record_status_enum,
            'RESOLVED'::system_record_status_enum,
            'REJECTED'::system_record_status_enum,
            'CLOSED'::system_record_status_enum
        ]
    ) AND title IS NOT NULL AND description IS NOT NULL)
    OR (record_type = 'AUDIT' AND status = 'RECORDED' AND action IS NOT NULL AND actor_user_id IS NOT NULL)
    OR (record_type = 'AI_REPORT' AND status = ANY (
        ARRAY[
            'GENERATED'::system_record_status_enum,
            'FAILED'::system_record_status_enum
        ]
    ) AND model_name IS NOT NULL)
);

ALTER TABLE leave_requests DROP CONSTRAINT IF EXISTS leave_requests_no_overlap_excl;
ALTER TABLE leave_requests
ADD CONSTRAINT leave_requests_no_overlap_excl
EXCLUDE USING gist (
    employee_id WITH =,
    daterange(start_date, end_date, '[]') WITH &&
)
WHERE (status IN ('PENDING', 'APPROVED'));

CREATE INDEX IF NOT EXISTS idx_users_status
    ON users (status);

CREATE INDEX IF NOT EXISTS idx_work_records_record_type_work_date
    ON work_records (record_type, work_date);

CREATE INDEX IF NOT EXISTS idx_work_records_record_type_employee_work_date
    ON work_records (record_type, employee_id, work_date);

CREATE INDEX IF NOT EXISTS idx_work_records_parent_id
    ON work_records (parent_id);

CREATE INDEX IF NOT EXISTS idx_work_records_record_status
    ON work_records (record_status);

CREATE INDEX IF NOT EXISTS idx_work_records_employee_id
    ON work_records (employee_id);

CREATE INDEX IF NOT EXISTS idx_leave_requests_employee_date_status
    ON leave_requests (employee_id, start_date, end_date, status);

CREATE INDEX IF NOT EXISTS idx_leave_requests_status
    ON leave_requests (status);

CREATE INDEX IF NOT EXISTS idx_payroll_records_record_type_period
    ON payroll_records (record_type, period_start, period_end);

CREATE INDEX IF NOT EXISTS idx_payroll_records_parent_id
    ON payroll_records (parent_id);

CREATE INDEX IF NOT EXISTS idx_payroll_records_status
    ON payroll_records (status);

CREATE INDEX IF NOT EXISTS idx_system_records_record_type_related_entity
    ON system_records (record_type, related_entity_type, related_entity_id);

CREATE INDEX IF NOT EXISTS idx_system_records_status
    ON system_records (status);

CREATE UNIQUE INDEX IF NOT EXISTS uq_work_records_schedule_period_week
    ON work_records (week_start_date)
    WHERE record_type = 'SCHEDULE_PERIOD' AND deleted_at IS NULL;

CREATE UNIQUE INDEX IF NOT EXISTS uq_work_records_shift_template_name
    ON work_records (shift_name)
    WHERE record_type = 'SHIFT_TEMPLATE' AND deleted_at IS NULL;

CREATE UNIQUE INDEX IF NOT EXISTS uq_work_records_shift_slot_per_period
    ON work_records (parent_id, work_date, shift_name)
    WHERE record_type = 'SHIFT_SLOT' AND deleted_at IS NULL;

CREATE UNIQUE INDEX IF NOT EXISTS uq_work_records_registration_per_employee_slot
    ON work_records (parent_id, employee_id)
    WHERE record_type = 'REGISTRATION' AND deleted_at IS NULL;

CREATE UNIQUE INDEX IF NOT EXISTS uq_work_records_assignment_per_employee_slot
    ON work_records (parent_id, employee_id)
    WHERE record_type = 'ASSIGNMENT' AND deleted_at IS NULL;

CREATE UNIQUE INDEX IF NOT EXISTS uq_work_records_attendance_per_assignment
    ON work_records (parent_id)
    WHERE record_type = 'ATTENDANCE' AND deleted_at IS NULL;

CREATE UNIQUE INDEX IF NOT EXISTS uq_payroll_period_per_range
    ON payroll_records (period_start, period_end)
    WHERE record_type = 'PERIOD';

CREATE UNIQUE INDEX IF NOT EXISTS uq_payroll_item_per_employee_period
    ON payroll_records (parent_id, employee_id)
    WHERE record_type = 'ITEM';
