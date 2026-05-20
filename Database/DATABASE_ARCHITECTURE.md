# WorkforceAI — Kiến trúc Database

> **Hệ quản trị CSDL**: PostgreSQL 14+  
> **Cập nhật lần cuối**: 2026-05-20  
> **Trạng thái**: Production-ready · 7 bảng · Không phụ thuộc package RBAC ngoài

---

## Mục lục

1. [Tổng quan kiến trúc](#1-tổng-quan-kiến-trúc)
2. [Sơ đồ quan hệ (ERD)](#2-sơ-đồ-quan-hệ-erd)
3. [Chi tiết từng bảng](#3-chi-tiết-từng-bảng)
   - [users](#31-users--nhân-viên--admin)
   - [work_records](#32-work_records--lịch-làm--chấm-công)
   - [leave_requests](#33-leave_requests--đơn-nghỉ-phép)
   - [payroll_records](#34-payroll_records--bảng-lương)
   - [system_records](#35-system_records--ticket--audit--ai-report)
   - [personal_access_tokens](#36-personal_access_tokens--api-auth)
   - [migrations](#37-migrations--system)
4. [Enum Values (Miền giá trị)](#4-enum-values-miền-giá-trị)
5. [Indexes & Constraints](#5-indexes--constraints)
6. [Luồng dữ liệu chính](#6-luồng-dữ-liệu-chính)
7. [Design Patterns](#7-design-patterns)
8. [Lịch sử dọn dẹp](#8-lịch-sử-dọn-dẹp)

---

## 1. Tổng quan kiến trúc

Database WorkforceAI được thiết kế theo nguyên tắc **tối giản, không phụ thuộc**:

- **Phân quyền** lưu trực tiếp vào cột `users.role` — không cần RBAC package hay pivot tables
- **Đa mục đích** qua pattern STI (Single Table Inheritance) — 1 bảng phục vụ nhiều loại dữ liệu
- **Toàn vẹn** đảm bảo bằng FK constraints, CHECK constraints và unique indexes

```
Tổng số bảng: 7  (gọn từ 19 → 9 → 7 qua 2 đợt dọn dẹp)
Driver:        PostgreSQL 14+ trên 127.0.0.1:5432
Auth:          Laravel Sanctum (Bearer token, personal_access_tokens)
RBAC:          users.role column — không cần package ngoài
```

### Phân loại bảng theo chức năng

| Loại | Bảng | Rows hiện tại |
|------|------|--------------|
| **Business Core** | `users` | 12 |
| **Business Core** | `work_records` | 17 |
| **Business Core** | `leave_requests` | 11 |
| **Business Core** | `payroll_records` | 20 |
| **Business Core** | `system_records` | 211 |
| **Auth** | `personal_access_tokens` | 13 |
| **System** | `migrations` | 9 |

---

## 2. Sơ đồ quan hệ (ERD)

```
┌──────────────────────────────────────────────────────────────────┐
│                            users                                  │
│  PK: id  ·  UNIQUE: email, employee_code  ·  SOFT DELETE         │
│  role: ADMIN | EMPLOYEE  (phân quyền trực tiếp, không cần pivot) │
└──┬───────────────────────────────────────────────────────────────┘
   │ FK employee_id (RESTRICT)        │ FK actor/created_by
   │                                   │
┌──▼──────────────────┐  ┌────────────▼───────────────────────────┐
│    work_records      │  │           system_records               │
│  record_type:        │  │  record_type:                          │
│  SCHEDULE_PERIOD     │  │   TICKET    (12 rows)                  │
│  SHIFT_TEMPLATE      │  │   AUDIT    (151 rows)                  │
│  SHIFT_SLOT          │  │   AI_REPORT (48 rows)                  │
│  REGISTRATION        │  └────────────────────────────────────────┘
│  ASSIGNMENT          │
│  ATTENDANCE (17 rows)│  ┌────────────────────────────────────────┐
└──────────────────────┘  │          leave_requests                │
   │ self-ref parent_id   │   ANNUAL/SICK/UNPAID · 11 rows         │
                          └────────────────────────────────────────┘

                          ┌────────────────────────────────────────┐
                          │          payroll_records               │
                          │  PERIOD (1) ──► ITEM × n (19)          │
                          │  self-ref parent_id                    │
                          └────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────┐
│             personal_access_tokens                               │
│  Sanctum Bearer tokens  →  tokenable: users                     │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Chi tiết từng bảng

### 3.1. `users` — Nhân viên & Admin

**Nguồn sự thật** cho cả thông tin nhân viên lẫn phân quyền.  
Cột `role` thay thế hoàn toàn bất kỳ RBAC package nào.

| Cột | Kiểu | Bắt buộc | Mô tả |
|-----|------|----------|-------|
| `id` | BIGINT | ✅ | PK auto-increment |
| `email` | VARCHAR(255) | ✅ | Đăng nhập, UNIQUE |
| `password` | VARCHAR(255) | ✅ | Bcrypt hash |
| `role` | VARCHAR(50) | ✅ | **`ADMIN`** hoặc **`EMPLOYEE`** — dùng cho RBAC |
| `status` | VARCHAR(50) | ✅ | `ACTIVE` / `INACTIVE` / `LOCKED` |
| `employee_code` | VARCHAR(50) | ✅ | Mã nhân viên, UNIQUE |
| `full_name` | VARCHAR(150) | ✅ | Họ tên |
| `phone` | VARCHAR(25) | ❌ | Số điện thoại |
| `date_of_birth` | DATE | ❌ | Ngày sinh |
| `gender` | VARCHAR(20) | ❌ | `MALE` / `FEMALE` / `OTHER` |
| `department` | VARCHAR(100) | ❌ | Phòng ban |
| `position` | VARCHAR(100) | ❌ | Chức vụ |
| `employment_type` | VARCHAR(50) | ✅ | `FULL_TIME` / `PART_TIME` / `CONTRACT` |
| `base_salary` | DECIMAL(14,2) | ✅ | Lương cơ bản (VNĐ), ≥ 0 |
| `hourly_rate` | DECIMAL(14,2) | ✅ | Lương theo giờ, ≥ 0 |
| `start_date` | DATE | ❌ | Ngày vào làm |
| `last_login_at` | TIMESTAMP | ❌ | Lần đăng nhập cuối |
| `email_verified_at` | TIMESTAMP | ❌ | Laravel email verification (chưa dùng) |
| `remember_token` | VARCHAR(100) | ❌ | Laravel web session token (không dùng cho API) |
| `created_at` / `updated_at` | TIMESTAMP | ✅ | Timestamps |
| `deleted_at` | TIMESTAMP | ❌ | **Soft delete** — NULL = đang hoạt động |

**RBAC Logic** (trong `AuthorizationService`):
```php
// Kiểm tra role chỉ đọc users.role column — không cần join bảng nào khác
$isAdmin = $user->role === 'ADMIN';
```

**Indexes**: `users_pkey`, `users_email_unique`, `users_employee_code_unique`

**CHECK constraints**: `base_salary >= 0`, `hourly_rate >= 0`

---

### 3.2. `work_records` — Lịch làm / Chấm công

**Pattern STI**: 1 bảng phục vụ toàn bộ vòng đời lịch làm việc.

**Phân cấp `record_type`**:
```
SCHEDULE_PERIOD  (kỳ lịch tuần)
    └── SHIFT_TEMPLATE  (mẫu ca làm — tái sử dụng)
    └── SHIFT_SLOT      (ca cụ thể cần người)
            ├── REGISTRATION  (nhân viên đăng ký)
            └── ASSIGNMENT    (admin phân công)

ATTENDANCE  (chấm công — độc lập)
```

| Cột | Kiểu | Bắt buộc | Dùng bởi | Mô tả |
|-----|------|----------|----------|-------|
| `id` | BIGINT | ✅ | All | PK |
| `parent_id` | BIGINT FK | ❌ | SLOT, REG, ASSIGN | Self-reference |
| `record_type` | VARCHAR(50) | ✅ | All | Loại record |
| `employee_id` | BIGINT FK | ❌ | REG, ASSIGN, ATTENDANCE | NULL cho PERIOD/SLOT |
| `week_start_date` | DATE | ❌ | PERIOD | Ngày bắt đầu tuần |
| `week_end_date` | DATE | ❌ | PERIOD | Ngày kết thúc tuần |
| `work_date` | DATE | ❌ | SLOT, ATTENDANCE | Ngày làm |
| `shift_name` | VARCHAR(120) | ❌ | SLOT, ATTENDANCE | Tên ca |
| `start_time` / `end_time` | TIME | ❌ | SLOT, ATTENDANCE | Giờ ca |
| `break_minutes` | INT | ✅ | SLOT, ATT | Giờ nghỉ giữa ca (phút), default 0 |
| `required_headcount` | INT | ❌ | SLOT | Số người cần |
| `preference_level` | SMALLINT | ❌ | REG | Mức ưu tiên đăng ký (1-5) |
| `record_status` | VARCHAR(50) | ✅ | All | Trạng thái theo loại |
| `check_in_at` / `check_out_at` | TIMESTAMP | ❌ | ATTENDANCE | Giờ thực tế |
| `worked_minutes` | INT | ❌ | ATTENDANCE | Phút đã làm |
| `late_minutes` | INT | ❌ | ATTENDANCE | Phút đi muộn |
| `overtime_minutes` | INT | ❌ | ATTENDANCE | Phút làm thêm |
| `is_night_shift` | BOOLEAN | ✅ | ATTENDANCE | Ca đêm (+50K VNĐ/ca) |
| `source` | VARCHAR(50) | ❌ | ATTENDANCE | `MANUAL` hoặc `IMPORT` |
| `note` | TEXT | ❌ | All | Ghi chú |
| `meta_json` | JSONB | ❌ | All | Dữ liệu mở rộng |
| `created_by` | BIGINT FK | ❌ | All | Admin tạo |
| `created_at` / `updated_at` | TIMESTAMP | ✅ | | |
| `deleted_at` | TIMESTAMP | ❌ | | Soft delete |

**Status flow theo record_type**:

| record_type | Flow trạng thái |
|-------------|----------------|
| `SCHEDULE_PERIOD` | `DRAFT` → `REGISTRATION_OPEN` → `REVIEWING` → `PUBLISHED` → `LOCKED` |
| `SHIFT_SLOT` | `OPEN` → `FILLED` / `UNDERSTAFFED` / `CANCELLED` |
| `REGISTRATION` | `PENDING` → `ACCEPTED` / `REJECTED` / `WITHDRAWN` |
| `ASSIGNMENT` | `ASSIGNED` → `REMOVED` |
| `ATTENDANCE` | `PRESENT` / `LATE` / `ABSENT` / `HALF_DAY` / `ON_LEAVE` |

---

### 3.3. `leave_requests` — Đơn nghỉ phép

| Cột | Kiểu | Bắt buộc | Mô tả |
|-----|------|----------|-------|
| `id` | BIGINT | ✅ | PK |
| `employee_id` | BIGINT FK | ✅ | Nhân viên xin nghỉ (RESTRICT on delete) |
| `leave_type` | VARCHAR(50) | ✅ | `ANNUAL` / `SICK` / `UNPAID` / `OTHER` |
| `start_date` | DATE | ✅ | Ngày bắt đầu |
| `end_date` | DATE | ✅ | Ngày kết thúc |
| `reason` | TEXT | ✅ | Lý do |
| `status` | VARCHAR(50) | ✅ | `PENDING` → `APPROVED` / `REJECTED` / `CANCELLED` |
| `reviewed_by` | BIGINT FK | ❌ | Admin duyệt (SET NULL on delete) |
| `reviewed_at` | TIMESTAMP | ❌ | Thời điểm xử lý |
| `rejection_reason` | TEXT | ❌ | Lý do từ chối |
| `created_at` / `updated_at` | TIMESTAMP | ✅ | |

**CHECK**: `start_date <= end_date`

---

### 3.4. `payroll_records` — Bảng lương

**Pattern STI**: `PERIOD` (kỳ lương) chứa nhiều `ITEM` (payslip nhân viên).

| Cột | Kiểu | Bắt buộc | Dùng bởi | Mô tả |
|-----|------|----------|----------|-------|
| `id` | BIGINT | ✅ | All | PK |
| `parent_id` | BIGINT FK | ❌ | ITEM | FK → PERIOD (RESTRICT) |
| `record_type` | VARCHAR(30) | ✅ | All | `PERIOD` hoặc `ITEM` |
| `employee_id` | BIGINT FK | ❌ | ITEM | NULL cho PERIOD |
| `name` | VARCHAR(150) | ✅ | All | Tên kỳ lương / tên payslip |
| `period_start` | DATE | ✅ | All | Ngày bắt đầu kỳ |
| `period_end` | DATE | ✅ | All | Ngày kết thúc kỳ |
| `status` | VARCHAR(30) | ✅ | All | Trạng thái (xem bảng dưới) |
| `base_amount` | DECIMAL(14,2) | ✅ | ITEM | Lương cơ bản |
| `overtime_amount` | DECIMAL(14,2) | ✅ | ITEM | Lương overtime (×1.5) |
| `allowance_amount` | DECIMAL(14,2) | ✅ | ITEM | Phụ cấp (ca đêm 50K/ca) |
| `deduction_amount` | DECIMAL(14,2) | ✅ | ITEM | Khấu trừ (đi muộn) |
| `final_amount` | DECIMAL(14,2) | ✅ | ITEM | Thực lĩnh |
| `calculation_snapshot_json` | JSONB | ✅ | ITEM | Snapshot dữ liệu tính lương |
| `published_at` | TIMESTAMP | ❌ | PERIOD | Thời điểm publish |
| `created_by` | BIGINT FK | ❌ | PERIOD | Admin tạo |
| `created_at` / `updated_at` | TIMESTAMP | ✅ | | |

**Status flow**:

| Loại | Trạng thái |
|------|-----------|
| PERIOD | `DRAFT` → `CALCULATED` → `REVIEWING` → `PUBLISHED` → `LOCKED` |
| ITEM | `READY` → `ADJUSTED` → `PUBLISHED` |

**Công thức tính lương**:
```
hourly = hourly_rate > 0 ? hourly_rate : (base_salary / (22 × 8))
base_amount     = (worked_minutes / 60) × hourly
overtime_amount = (overtime_minutes / 60) × hourly × 1.5
allowance_amount = night_shift_count × 50,000 VNĐ
deduction_amount = late_minutes × (hourly / 60)
final_amount    = max(0, base + overtime + allowance - deduction)
```

---

### 3.5. `system_records` — Ticket / Audit / AI Report

**Pattern STI**: 3 chức năng trong 1 bảng.

| Cột | Kiểu | Bắt buộc | Dùng bởi | Mô tả |
|-----|------|----------|----------|-------|
| `id` | BIGINT | ✅ | All | PK |
| `record_type` | VARCHAR(50) | ✅ | All | `TICKET` / `AUDIT` / `AI_REPORT` |
| `employee_id` | BIGINT FK | ❌ | TICKET, AUDIT | Nhân viên liên quan |
| `actor_user_id` | BIGINT FK | ❌ | AUDIT | Người thực hiện hành động |
| `related_entity_type` | VARCHAR(50) | ❌ | All | Tên bảng liên quan (VD: `payroll_records`) |
| `related_entity_id` | BIGINT | ❌ | All | ID entity liên quan |
| `status` | VARCHAR(50) | ✅ | All | Xem bảng trạng thái |
| `title` | VARCHAR(200) | ❌ | TICKET | Tiêu đề |
| `description` | TEXT | ❌ | TICKET | Nội dung |
| `action` | VARCHAR(100) | ❌ | AUDIT | Tên action (VD: `employee.created`) |
| `input_snapshot_json` | JSONB | ❌ | AUDIT, AI | Input data |
| `output_json` | JSONB | ❌ | AI | Kết quả AI |
| `old_value_json` | JSONB | ❌ | AUDIT | Giá trị trước thay đổi |
| `new_value_json` | JSONB | ❌ | AUDIT | Giá trị sau thay đổi |
| `model_name` | VARCHAR(100) | ❌ | AUDIT | PHP class bị thay đổi |
| `handled_by` | BIGINT FK | ❌ | TICKET | Admin xử lý |
| `handled_at` | TIMESTAMP | ❌ | TICKET | Thời điểm xử lý |
| `created_at` / `updated_at` | TIMESTAMP | ✅ | | |

**Status theo record_type**:

| record_type | Luồng |
|-------------|-------|
| `TICKET` | `OPEN` → `IN_PROGRESS` → `RESOLVED` / `REJECTED` → `CLOSED` |
| `AUDIT` | `RECORDED` (bất biến) |
| `AI_REPORT` | `GENERATED` / `FAILED` |

---

### 3.6. `personal_access_tokens` — API Auth

Sanctum Bearer tokens cho API authentication.

| Cột | Mô tả |
|-----|-------|
| `id` | PK |
| `tokenable_type` | Luôn là `App\Models\User` |
| `tokenable_id` | User ID |
| `name` | Tên mô tả token |
| `token` | SHA-256 hash của Bearer token |
| `abilities` | JSON: `["*"]` cho tất cả endpoint |
| `last_used_at` | Lần dùng cuối |
| `expires_at` | Hết hạn (null = không hết hạn) |

---

### 3.7. `migrations` — System

Theo dõi migration đã chạy. 9 records tương đương 9 migration files.

---

## 4. Enum Values (Miền giá trị)

### Users

| Trường | Giá trị |
|--------|--------|
| `role` | `ADMIN`, `EMPLOYEE` |
| `status` | `ACTIVE`, `INACTIVE`, `LOCKED` |
| `gender` | `MALE`, `FEMALE`, `OTHER` |
| `employment_type` | `FULL_TIME`, `PART_TIME`, `CONTRACT` |

### Work Records

| Trường | Giá trị |
|--------|--------|
| `record_type` | `SCHEDULE_PERIOD`, `SHIFT_TEMPLATE`, `SHIFT_SLOT`, `REGISTRATION`, `ASSIGNMENT`, `ATTENDANCE` |
| `record_status` (PERIOD) | `DRAFT`, `REGISTRATION_OPEN`, `REVIEWING`, `PUBLISHED`, `LOCKED` |
| `record_status` (SLOT) | `OPEN`, `FILLED`, `UNDERSTAFFED`, `CANCELLED` |
| `record_status` (REG) | `PENDING`, `ACCEPTED`, `REJECTED`, `WITHDRAWN` |
| `record_status` (ASSIGN) | `ASSIGNED`, `REMOVED` |
| `record_status` (ATT) | `PRESENT`, `LATE`, `ABSENT`, `HALF_DAY`, `ON_LEAVE` |

### Leave Requests

| Trường | Giá trị |
|--------|--------|
| `leave_type` | `ANNUAL`, `SICK`, `UNPAID`, `OTHER` |
| `status` | `PENDING`, `APPROVED`, `REJECTED`, `CANCELLED` |

### Payroll Records

| Trường | Giá trị |
|--------|--------|
| `record_type` | `PERIOD`, `ITEM` |
| `status` (PERIOD) | `DRAFT`, `CALCULATED`, `REVIEWING`, `PUBLISHED`, `LOCKED` |
| `status` (ITEM) | `READY`, `ADJUSTED`, `PUBLISHED` |

### System Records

| Trường | Giá trị |
|--------|--------|
| `record_type` | `TICKET`, `AUDIT`, `AI_REPORT` |
| `status` (TICKET) | `OPEN`, `IN_PROGRESS`, `RESOLVED`, `REJECTED`, `CLOSED` |
| `status` (AUDIT) | `RECORDED` |
| `status` (AI) | `GENERATED`, `FAILED` |

---

## 5. Indexes & Constraints

### Indexes tổng hợp

| Bảng | Index | Loại | Mục đích |
|------|-------|------|---------|
| `users` | `users_email_unique` | UNIQUE | Đăng nhập không trùng |
| `users` | `users_employee_code_unique` | UNIQUE | Mã NV không trùng |
| `work_records` | `(record_type, work_date)` | Composite | Filter chấm công |
| `work_records` | `(record_type, employee_id, work_date)` | Composite | Filter theo người + ngày |
| `work_records` | `(parent_id, record_type)` | Composite | Lấy ca con |
| `work_records` | `(record_status)` | Simple | Filter trạng thái |
| `work_records` | `uq_work_records_type_parent_employee` | UNIQUE | Chống đăng ký trùng |
| `leave_requests` | `(employee_id, start_date, end_date, status)` | Composite | Kiểm tra overlap |
| `leave_requests` | `(status)` | Simple | Filter trạng thái |
| `payroll_records` | `(record_type, status)` | Composite | Lấy kỳ lương |
| `payroll_records` | `(employee_id, record_type)` | Composite | Payslip nhân viên |
| `payroll_records` | `(parent_id)` | Simple | Items của kỳ lương |
| `system_records` | `(record_type, status)` | Composite | Filter ticket |
| `system_records` | `(related_entity_type, related_entity_id)` | Composite | Lookup entity |

### Foreign Keys

| Từ bảng | Cột | → Bảng | Hành vi xóa |
|---------|-----|--------|------------|
| `work_records` | `employee_id` | `users.id` | RESTRICT |
| `work_records` | `parent_id` | `work_records.id` | RESTRICT |
| `work_records` | `created_by` | `users.id` | SET NULL |
| `leave_requests` | `employee_id` | `users.id` | RESTRICT |
| `leave_requests` | `reviewed_by` | `users.id` | SET NULL |
| `payroll_records` | `employee_id` | `users.id` | RESTRICT |
| `payroll_records` | `parent_id` | `payroll_records.id` | RESTRICT |
| `payroll_records` | `created_by` | `users.id` | SET NULL |
| `system_records` | `employee_id` | `users.id` | SET NULL |
| `system_records` | `actor_user_id` | `users.id` | SET NULL |
| `system_records` | `handled_by` | `users.id` | SET NULL |

### CHECK Constraints

| Bảng | Quy tắc |
|------|--------|
| `users` | `base_salary >= 0`, `hourly_rate >= 0` |
| `work_records` | `break_minutes >= 0`, `preference_level BETWEEN 1 AND 5` |
| `work_records` | `worked/late/overtime_minutes >= 0` |
| `work_records` | `week_start_date <= week_end_date`, `start_time <> end_time` |
| `leave_requests` | `start_date <= end_date` |
| `payroll_records` | `period_start <= period_end`, `all amounts >= 0` |

---

## 6. Luồng dữ liệu chính

### Luồng 1: Lập lịch

```
Admin tạo SCHEDULE_PERIOD (DRAFT)
    ↓ open-registration
REGISTRATION_OPEN → Nhân viên tạo REGISTRATION
    ↓ close-registration
REVIEWING → Admin tạo ASSIGNMENT
    ↓ publish
PUBLISHED → Nhân viên xem lịch
```

### Luồng 2: Chấm công

```
Admin nhập thủ công (source=MANUAL) hoặc Import CSV (source=IMPORT)
    ↓ AttendanceCalculationService
worked_minutes = (check_out - check_in) - break_minutes
late_minutes   = max(0, check_in - scheduled_start)
    ↓ Xác định status
worked=0 → ABSENT | worked<240 → HALF_DAY | late>0 → LATE | else → PRESENT
    ↓
Lưu ATTENDANCE record
```

### Luồng 3: Tính lương

```
Admin tạo PayrollPeriod (DRAFT)
    ↓ calculate
PayrollCalculationService đọc ATTENDANCE + LEAVE trong kỳ
Tạo ITEM cho mỗi nhân viên, lưu snapshot
    ↓ review, adjust (ADJUSTED)
Admin publish (nếu không có TICKET OPEN)
    ↓
Nhân viên xem payslip → 48h tạo TICKET nếu sai
```

### Luồng 4: Khiếu nại

```
Nhân viên tạo TICKET (OPEN) → link payroll_record
    ↓
Admin: IN_PROGRESS → RESOLVED/REJECTED
    ↓
CLOSED (sau khi nhân viên xác nhận)
```

---

## 7. Design Patterns

### Pattern 1: RBAC trực tiếp (không cần pivot tables)

```php
// AuthorizationService — đọc thẳng từ users.role
$isAdmin = $user->role === 'ADMIN';
```

Vai trò lưu trong `users.role` — không cần bảng `roles`, `model_has_roles`, hay RBAC package nào. Đây là thiết kế đơn giản nhất khi hệ thống chỉ có 2 roles cố định.

### Pattern 2: Single Table Inheritance (STI)

3 bảng dùng cột `record_type` để phân biệt loại dữ liệu: `work_records`, `payroll_records`, `system_records`. Ưu điểm: ít JOIN, ít bảng, chung FK và timestamps.

### Pattern 3: Self-referential Hierarchy

`work_records.parent_id` và `payroll_records.parent_id` tạo cây phân cấp: `PERIOD → SLOT → REGISTRATION/ASSIGNMENT` và `PERIOD → ITEM`.

### Pattern 4: JSON Snapshot

`calculation_snapshot_json` trong `payroll_records` đóng băng dữ liệu tính lương tại thời điểm publish — payslip không thay đổi dù employee data bị cập nhật sau.

### Pattern 5: Polymorphic Reference

`system_records.related_entity_type + related_entity_id` liên kết với bất kỳ entity nào mà không cần FK cứng.

### Pattern 6: Soft Delete

`users` và `work_records` dùng `deleted_at` — data không bị xóa thực sự, giữ được audit trail và referential integrity.

---

## 8. Lịch sử dọn dẹp

### Đợt 1 — 2026-05-20

Xóa 10 bảng không sử dụng:

| Bảng | Lý do |
|------|-------|
| `sessions` | `SESSION_DRIVER=file` |
| `cache`, `cache_locks` | `CACHE_STORE=file` |
| `jobs`, `job_batches`, `failed_jobs` | `QUEUE_CONNECTION=sync` |
| `password_reset_tokens` | Tính năng không implement |
| `permissions`, `model_has_permissions` | Không dùng fine-grained permissions |
| `role_has_permissions` | Không assign permissions cho role |

### Đợt 2 — 2026-05-20

Gộp role vào `users`, xóa thêm 2 bảng:

| Bảng | Lý do |
|------|-------|
| `roles` | Thay bằng cột `users.role` |
| `model_has_roles` | Thay bằng cột `users.role` |

**Thay đổi code đi kèm**:
- Xóa package `spatie/laravel-permission` khỏi composer
- Bỏ `HasRoles` trait khỏi `User` model
- Đơn giản hóa `AuthorizationService.hasRole()` — đọc thẳng `$user->role`
- Đơn giản hóa `EmployeeService.syncRole()` — chỉ cập nhật cột `users.role`
- Xóa Spatie config (`config/permission.php`)

**Kết quả**: Database 19 bảng → **7 bảng**. Tất cả 46 unit/feature tests vẫn pass.

---

*Tài liệu tạo từ phân tích trực tiếp database và source code. Cập nhật khi có thay đổi schema.*
