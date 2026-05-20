# WorkforceAI — Backend API

Laravel 13 REST API · PHP 8.3+ · PostgreSQL 14+

## Cấu trúc thư mục

```
backend/
├── app/
│   ├── Exceptions/           # BusinessException, ForbiddenException
│   ├── Http/
│   │   ├── Controllers/      # 9 controllers (Auth, Employee, Attendance, Leave, Scheduling, Payroll, Ticket, AI)
│   │   ├── Middleware/       # EnsureApiAuthenticated
│   │   └── Requests/         # Form validation (phân theo module)
│   ├── Jobs/                 # Scheduled jobs (Weekly Report, Burnout Analysis)
│   ├── Models/               # User, WorkRecord, LeaveRequest, PayrollRecord, SystemRecord
│   ├── Policies/             # UserPolicy
│   ├── Providers/            # AppServiceProvider (Gate + Policy)
│   ├── Services/             # 22 service classes (business logic)
│   └── Support/              # ApiResponse, DBTransaction, DateTimeHelper
├── bootstrap/                # App bootstrap + cache
├── config/                   # Cấu hình Laravel
├── database/
│   ├── factories/            # UserFactory, WorkRecordFactory
│   ├── migrations/           # 9 migrations
│   └── seeders/              # DatabaseSeeder
├── routes/
│   ├── api.php               # 54 API endpoints
│   └── console.php           # Scheduled tasks
├── storage/                  # Logs, cache, sessions
├── tests/
│   ├── Feature/              # 10 integration tests
│   └── Unit/                 # 2 unit tests
└── .env                      # Environment config
```

## Cài đặt

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
```

## Khởi chạy

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

## Database

5 bảng chính:

| Bảng | Mục đích |
|------|----------|
| `users` | Nhân viên & Admin |
| `work_records` | Lịch làm/Ca làm/Chấm công (poly) |
| `leave_requests` | Đơn nghỉ phép |
| `payroll_records` | Bảng lương (poly) |
| `system_records` | Ticket / Audit Log / AI Reports |

## API Endpoints

| Module | Endpoints |
|--------|-----------|
| Health | `GET /api/health` |
| Auth | `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/me` |
| Profile | `PATCH /api/me/profile`, `PATCH /api/me/password` |
| Employees | `GET/POST /api/employees`, `PATCH/DELETE /api/employees/{id}` |
| Leave | `GET/POST /api/leave-requests`, approve/reject/cancel |
| Scheduling | `GET/POST /api/schedule-periods`, slots, registrations, assignments |
| Attendance | `GET /api/attendance`, manual/import/adjust |
| Payroll | `GET/POST /api/payroll-periods`, calculate/publish, items |
| Tickets | `GET/POST /api/tickets`, resolve/status |
| Audit | `GET /api/audit-logs` |
| AI | `POST /api/ai/burnout`, `/ai/scheduler`, `/ai/weekly-report` |

## Tài khoản mặc định (sau khi seed)

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@company.com | password |
| Employee | employee@company.com | password |

## Lệnh hữu ích

```powershell
# Xem routes
php artisan route:list --path=api

# Reset DB
php artisan migrate:fresh --seed

# Xóa cache
php artisan config:clear && php artisan route:clear && php artisan cache:clear

# Chạy tests
php artisan test
```
