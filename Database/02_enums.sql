DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'user_role_enum') THEN
        CREATE TYPE user_role_enum AS ENUM ('ADMIN', 'EMPLOYEE');
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'user_status_enum') THEN
        CREATE TYPE user_status_enum AS ENUM ('ACTIVE', 'INACTIVE', 'LOCKED');
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'gender_enum') THEN
        CREATE TYPE gender_enum AS ENUM ('MALE', 'FEMALE', 'OTHER');
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'employment_type_enum') THEN
        CREATE TYPE employment_type_enum AS ENUM ('FULL_TIME', 'PART_TIME', 'CONTRACT');
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'work_record_type_enum') THEN
        CREATE TYPE work_record_type_enum AS ENUM (
            'SCHEDULE_PERIOD',
            'SHIFT_TEMPLATE',
            'SHIFT_SLOT',
            'REGISTRATION',
            'ASSIGNMENT',
            'ATTENDANCE'
        );
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'work_record_status_enum') THEN
        CREATE TYPE work_record_status_enum AS ENUM (
            'DRAFT',
            'REGISTRATION_OPEN',
            'REVIEWING',
            'PUBLISHED',
            'LOCKED',
            'OPEN',
            'FILLED',
            'UNDERSTAFFED',
            'CANCELLED',
            'PENDING',
            'ACCEPTED',
            'REJECTED',
            'WITHDRAWN',
            'ASSIGNED',
            'REMOVED',
            'PRESENT',
            'LATE',
            'ABSENT',
            'HALF_DAY',
            'ON_LEAVE'
        );
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'leave_type_enum') THEN
        CREATE TYPE leave_type_enum AS ENUM ('ANNUAL', 'SICK', 'UNPAID', 'OTHER');
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'leave_status_enum') THEN
        CREATE TYPE leave_status_enum AS ENUM ('PENDING', 'APPROVED', 'REJECTED', 'CANCELLED');
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'payroll_record_type_enum') THEN
        CREATE TYPE payroll_record_type_enum AS ENUM ('PERIOD', 'ITEM');
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'payroll_status_enum') THEN
        CREATE TYPE payroll_status_enum AS ENUM (
            'DRAFT',
            'CALCULATED',
            'REVIEWING',
            'PUBLISHED',
            'LOCKED',
            'READY',
            'ADJUSTED'
        );
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'system_record_type_enum') THEN
        CREATE TYPE system_record_type_enum AS ENUM ('TICKET', 'AUDIT', 'AI_REPORT');
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'system_record_status_enum') THEN
        CREATE TYPE system_record_status_enum AS ENUM (
            'OPEN',
            'IN_PROGRESS',
            'RESOLVED',
            'REJECTED',
            'CLOSED',
            'RECORDED',
            'GENERATED',
            'FAILED'
        );
    END IF;
END
$$;
