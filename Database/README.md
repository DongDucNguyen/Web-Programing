# WorkforceAI — Database

Thư mục này chứa tài liệu kiến trúc và scripts SQL cho PostgreSQL database của WorkforceAI.

## 📄 Tài liệu chính

| File | Mô tả |
|------|-------|
| **[DATABASE_ARCHITECTURE.md](./DATABASE_ARCHITECTURE.md)** | ✅ Tài liệu đầy đủ — ERD, schema, enum, indexes, luồng dữ liệu, design patterns |

## 📁 SQL Scripts (setup thủ công)

| File | Mô tả |
|------|-------|
| `00_create_database.sql` | Tạo database `workforce_ai` |
| `00_run_all.sql` | Chạy tất cả scripts theo thứ tự |
| `01_extensions.sql` | PostgreSQL extensions |
| `02_enums.sql` | ENUM types |
| `03_core_tables.sql` | 5 bảng business chính |
| `04_indexes_and_constraints.sql` | Indexes và CHECK constraints |
| `05_seed_demo_data.sql` | Dữ liệu demo |
| `06_seed_more_data.sql` | Thêm dữ liệu demo |

## 🗄️ Trạng thái hiện tại

**Tổng số bảng: 7** (gọn từ 19 qua 2 đợt dọn dẹp)

| Bảng | Rows | Mô tả |
|------|------|-------|
| `users` | 12 | Nhân viên & Admin — **lưu role trực tiếp** |
| `work_records` | 17 | Lịch làm + Chấm công (STI) |
| `leave_requests` | 11 | Đơn nghỉ phép |
| `payroll_records` | 20 | Bảng lương (1 period + 19 items) |
| `system_records` | 211 | Ticket + Audit Log + AI Report (STI) |
| `personal_access_tokens` | 13 | Sanctum API tokens |
| `migrations` | 9 | Laravel migration tracker |

## 🔐 RBAC — Phân quyền

Không dùng package RBAC ngoài. Role lưu **trực tiếp** trong cột `users.role`:

```sql
-- ADMIN: toàn quyền
-- EMPLOYEE: xem thông tin cá nhân, đăng ký ca, tạo ticket
SELECT role FROM users WHERE id = 1;  -- 'ADMIN' hoặc 'EMPLOYEE'
```

## ⚡ Kết nối

```
Host:     127.0.0.1:5432
Database: workforce_ai
User:     postgres
```

## 🔄 Reset & Seed

```powershell
cd backend
php artisan migrate:fresh --seed
# → admin@company.com / password
# → employee@company.com / password
```
