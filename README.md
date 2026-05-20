# 🚀 WorkforceAI — Hệ Thống Quản Lý Nhân Sự Thông Minh (HRMS)

**WorkforceAI** là một hệ thống quản lý nhân sự (HRMS) toàn diện kết hợp công nghệ Trí tuệ Nhân tạo (AI). Dự án được thiết kế để tự động hóa các quy trình nhân sự thủ công, từ quản lý hồ sơ, chấm công, tính lương cho đến việc tự động phân tích và tạo báo cáo nhân sự hàng tuần bằng Google Gemini 2.0.

---

## 🏗️ Kiến Trúc Hệ Thống (Architecture)

Dự án áp dụng kiến trúc **Client - Server (Tách biệt Frontend & Backend)**, giao tiếp hoàn toàn thông qua RESTful API, đảm bảo tính mở rộng và bảo mật cao.

- **Backend (API Server):**
  - **Framework:** Laravel 11.x (PHP 8.5+)
  - **Database:** PostgreSQL 14+
  - **Design Pattern:** Domain-Driven Design (Service Pattern). Các xử lý nghiệp vụ được tách biệt khỏi Controller và đưa vào các Service class (ví dụ: `AttendanceService`, `PayrollService`, `LeaveService`) kế thừa từ `ActionService`.
  - **Bảo mật:** Laravel Sanctum (Token-based Auth), Role-based Access Control (RBAC).
- **Frontend (Client):**
  - **Công nghệ:** Vanilla JavaScript (ES6+), HTML5, CSS3.
  - **Cấu trúc:** Tổ chức theo dạng Single Page Application (SPA) tùy biến, không phụ thuộc vào framework lớn (như React/Vue) giúp tốc độ tải trang cực nhanh.
  - **Giao tiếp API:** Fetch API thông qua lớp `DataService` và `Api`.
- **AI Integration:** Google Gemini 2.0 Flash (thông qua API Key).

---

## ✨ Các Module & Tính Năng Cốt Lõi

### 1. Phân Quyền & Bảo Mật (Auth & Roles)
- Đăng nhập, Đăng xuất, Đổi mật khẩu.
- Quản lý phiên làm việc bằng Bearer Token.
- Hai vai trò (Role) chính: **ADMIN** (Toàn quyền quản trị) và **EMPLOYEE** (Nhân viên).

### 2. Quản Lý Nhân Sự (Employee Management)
- Quản lý hồ sơ nhân viên (Mã NV, Họ tên, Phòng ban, Vị trí, Lương cơ bản, Phụ cấp...).
- Quản lý trạng thái: Hoạt động (ACTIVE), Tạm khóa (LOCKED).
- Tính năng Export/Download danh sách nhân sự.

### 3. Quản Lý Chấm Công (Attendance)
- Ghi nhận giờ vào (Check-in) / giờ ra (Check-out).
- Tự động tính toán số phút làm việc, số phút đi trễ, số phút làm thêm (Overtime).
- Trạng thái tự động: Có mặt (PRESENT), Trễ (LATE), Vắng (ABSENT).
- Admin có quyền điều chỉnh (Adjust) giờ giấc thủ công kèm lý do.

### 4. Quản Lý Nghỉ Phép (Leave Requests)
- Nhân viên tạo đơn xin nghỉ phép (Annual, Sick, Unpaid...).
- Quy trình duyệt (Workflow): Chờ duyệt (PENDING) -> Đã duyệt (APPROVED) hoặc Từ chối (REJECTED).
- Tự động kiểm tra trùng lặp ngày nghỉ và logic ngày hợp lệ.

### 5. Quản Lý Tính Lương (Payroll)
- Tính toán lương tự động dựa trên: Lương cơ bản, số giờ làm việc thực tế, số giờ OT, các khoản trừ/thưởng.
- Quản lý theo kỳ lương (Payroll Periods).
- Xuất phiếu lương (Publish): Nhân viên chỉ có thể xem phiếu lương khi Admin đã "Publish".

### 6. Hỗ Trợ & Khiếu Nại (Tickets)
- Nhân viên tạo Ticket để hỏi đáp, khiếu nại về bảng lương hoặc thông tin nhân sự.
- Admin theo dõi, cập nhật trạng thái (OPEN, IN_PROGRESS) và Đóng (RESOLVE) ticket.

### 7. Nhật Ký Hệ Thống (Audit Logs)
- Ghi vết (tracking) mọi thao tác nhạy cảm trên hệ thống (Sửa chấm công, Đổi trạng thái đơn phép, Tạo kỳ lương...).
- Đảm bảo tính minh bạch, hỗ trợ Admin tra cứu người thực hiện và dữ liệu trước/sau khi thay đổi.

### 8. Báo Cáo Nhân Sự AI (AI Analytics)
- Thu thập dữ liệu thực tế từ Database (tổng nhân sự, tổng số lượt chấm công, số lượt đi trễ, OT, số đơn nghỉ phép...).
- Gửi Prompt tiếng Việt sang **Google Gemini 2.0 Flash** để nhận về Báo cáo tổng quan, phân tích điểm tích cực, hạn chế và đưa ra các khuyến nghị chiến lược cho ban quản trị.

---

## ⚙️ Hướng Dẫn Cài Đặt (Installation)

### Yêu Cầu Cần Thiết
- PHP >= 8.5
- Composer 2.x
- PostgreSQL 14+
- Extension PHP: `pdo_pgsql`, `curl`, `mbstring`, `openssl`.

### Bước 1: Setup Backend (Laravel)
```powershell
cd backend
composer install
copy .env.example .env
php artisan key:generate
```

Cập nhật thông tin cấu hình DB trong file `.env`:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=workforce_ai
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

Chạy Migration & Seeder để khởi tạo dữ liệu mẫu:
```powershell
php artisan migrate:fresh --seed
```

### Bước 2: Khởi Chạy Hệ Thống

Bạn cần mở 2 Terminal để chạy song song Frontend và Backend:

**Terminal 1 (Backend):**
```powershell
cd backend
php artisan serve --host=127.0.0.1 --port=8000
```
> API Server sẽ chạy tại: `http://127.0.0.1:8000`

**Terminal 2 (Frontend):**
```powershell
cd frontend
php -S 127.0.0.1:3000
```
> Truy cập giao diện ứng dụng tại: `http://127.0.0.1:3000`

---

## 🔑 Tài Khoản Mặc Định (Sau khi Seed)

Sử dụng các tài khoản sau để đăng nhập và trải nghiệm hệ thống:

| Vai Trò | Email đăng nhập | Mật khẩu | Chức năng chính |
|---------|-----------------|----------|-----------------|
| **Admin** | `admin@workforce.local` | `password` | Xem tổng quan, Duyệt phép, Tính lương, Cấu hình AI, Xem Audit. |
| **Nhân viên** | `employee1@workforce.local` | `password` | Xem chấm công cá nhân, Xin nghỉ phép, Gửi Ticket, Xem phiếu lương. |

---

## ❗ Xử Lý Lỗi Thường Gặp (Troubleshooting)

1. **Lỗi cURL error 60 (SSL Certificate) khi dùng chức năng AI:**
   - Đã được fix ở mã nguồn bằng cách sử dụng `Http::withoutVerifying()` để tương thích với môi trường Local.
2. **Lỗi CORS Policy (Blocked by CORS):**
   - Lỗi này thường không phải do CORS thực sự, mà do API backend gặp lỗi 500 (Internal Server Error) khiến Laravel không kịp trả về header CORS. Hãy kiểm tra file `backend/storage/logs/laravel.log` để xem nguyên nhân gốc rễ.
3. **Quota Exceeded (Hết hạn mức AI):**
   - API Key Google Gemini bản miễn phí có giới hạn Request/Phút. Nếu gặp lỗi này, hãy chờ khoảng 1 phút rồi thử tạo lại báo cáo.
