# KẾ HOẠCH TRIỂN KHAI HỆ THỐNG

## AI-POWERED HR MANAGEMENT SYSTEM

## 1. Mục tiêu tài liệu

Tài liệu này mô tả chi tiết kế hoạch triển khai hệ thống quản lý nhân sự có hỗ trợ AI dựa trên đặc tả tại `System_Demonstration.md`. Trọng tâm của tài liệu là hướng dẫn đội phát triển triển khai hệ thống theo từng bước cụ thể, có thứ tự rõ ràng, có đầu ra mong đợi và có tiêu chí hoàn thành cho từng giai đoạn.

Tài liệu giả định:

- Backend chính được xây bằng PHP.
- Có thể dùng thêm Python để xử lý các chức năng AI.
- Hệ thống triển khai theo hướng API-first.
- Database bị giới hạn tối đa `5 bảng`, nên logic nghiệp vụ phải được kiểm soát chặt ở backend.

---

## 2. Định hướng công nghệ đề xuất

Để kế hoạch có tính khả thi cao, nên chốt stack triển khai ngay từ đầu như sau:

### 2.1. Backend chính

- Ngôn ngữ: `PHP 8.3+`
- Framework: `Laravel 11`
- Authentication: `Laravel Sanctum` hoặc JWT
- ORM: `Eloquent ORM`
- Queue: `Laravel Queue`
- Scheduler: `Laravel Task Scheduler`

Lý do chọn Laravel:

- Có sẵn migration, validation, policy, job queue, scheduler, event, mail.
- Phù hợp để triển khai nhanh hệ thống nghiệp vụ nhiều trạng thái.
- Dễ tổ chức code theo service layer và dễ viết test.

### 2.2. Database

- `PostgreSQL`

Lý do chọn PostgreSQL:

- Hỗ trợ `JSONB` tốt, rất phù hợp với mô hình 5 bảng gộp.
- Dễ tạo index cho các cột trạng thái, ngày tháng và dữ liệu bán cấu trúc.
- Phù hợp với các truy vấn đối chiếu lịch, nghỉ phép, chấm công, lương.

### 2.3. Dịch vụ AI

- Ngôn ngữ: `Python 3.11+`
- Framework: `FastAPI`
- Validation schema: `Pydantic`
- Gọi mô hình AI: SDK/API của nhà cung cấp mô hình

Lý do tách AI sang Python:

- Dễ xử lý dữ liệu phân tích và schema hóa input/output.
- Dễ tích hợp thư viện AI, thống kê hoặc data processing nếu mở rộng sau này.
- Giúp backend PHP tập trung vào nghiệp vụ chính.

### 2.4. Hạ tầng phụ trợ

- `Redis` cho queue, cache và job xử lý nền.
- `Nginx` làm reverse proxy.
- `Docker Compose` cho môi trường local.
- `Postman` hoặc `Bruno` để test API.

---

## 3. Kiến trúc triển khai đề xuất

### 3.1. Mô hình tổng thể

Hệ thống nên được tách thành 3 khối chính:

1. Frontend
2. PHP Backend API
3. Python AI Service

Luồng hoạt động cơ bản:

1. Frontend gọi API vào Laravel backend.
2. Laravel xử lý xác thực, phân quyền, nghiệp vụ, database.
3. Khi cần AI, Laravel đóng gói dữ liệu đã làm sạch.
4. Laravel gọi AI service Python qua HTTP nội bộ hoặc queue.
5. AI service trả kết quả chuẩn hóa về Laravel.
6. Laravel lưu kết quả vào `system_records` dưới loại `AI_REPORT`.

### 3.2. Nguyên tắc phân tách trách nhiệm

PHP backend chịu trách nhiệm:

- Quản lý tài khoản và RBAC.
- Quản lý lịch, nghỉ phép, chấm công, lương, khiếu nại.
- Kiểm tra trạng thái và ràng buộc nghiệp vụ.
- Ghi audit log.
- Tích hợp với AI service.

Python AI service chịu trách nhiệm:

- Chuẩn hóa input chuyên biệt cho AI.
- Gọi API mô hình.
- Kiểm tra schema output.
- Sinh báo cáo, dự báo, gợi ý.

Không để Python service ghi trực tiếp vào database chính. Mọi ghi dữ liệu chính thức vẫn đi qua Laravel backend.

---

## 4. Cấu trúc repository đề xuất

Nếu làm trong một repo, nên tổ chức như sau:

```text
project-root/
├─ backend/
│  ├─ app/
│  │  ├─ Http/
│  │  │  ├─ Controllers/
│  │  │  ├─ Requests/
│  │  │  └─ Middleware/
│  │  ├─ Models/
│  │  ├─ Policies/
│  │  ├─ Services/
│  │  ├─ Repositories/
│  │  ├─ Jobs/
│  │  ├─ Actions/
│  │  └─ Support/
│  ├─ database/
│  │  ├─ migrations/
│  │  ├─ seeders/
│  │  └─ factories/
│  ├─ routes/
│  │  └─ api.php
│  ├─ tests/
│  └─ composer.json
├─ ai-service/
│  ├─ app/
│  │  ├─ api/
│  │  ├─ schemas/
│  │  ├─ services/
│  │  ├─ prompts/
│  │  ├─ workers/
│  │  └─ main.py
│  ├─ requirements.txt
│  └─ README.md
├─ infra/
│  ├─ docker/
│  └─ nginx/
├─ docs/
└─ docker-compose.yml
```

---

## 5. Định nghĩa 5 bảng sẽ triển khai

Trước khi bắt tay code, đội phát triển phải chốt rằng database thực tế chỉ có 5 bảng sau:

1. `users`
2. `work_records`
3. `leave_requests`
4. `payroll_records`
5. `system_records`

### 5.1. Quy ước dữ liệu quan trọng

#### Bảng `users`

Dùng cho:

- Tài khoản đăng nhập
- Hồ sơ nhân viên

#### Bảng `work_records`

Dùng cho:

- `SCHEDULE_PERIOD`
- `SHIFT_TEMPLATE`
- `SHIFT_SLOT`
- `REGISTRATION`
- `ASSIGNMENT`
- `ATTENDANCE`

#### Bảng `leave_requests`

Dùng cho:

- Đơn nghỉ phép và quy trình duyệt nghỉ

#### Bảng `payroll_records`

Dùng cho:

- `PERIOD`
- `ITEM`

#### Bảng `system_records`

Dùng cho:

- `TICKET`
- `AUDIT`
- `AI_REPORT`

### 5.2. Nguyên tắc khi code với mô hình gộp

- Không query `work_records` hoặc `system_records` mà không lọc `record_type`.
- Mọi service phải biết rõ nó đang thao tác với loại bản ghi nào.
- Với dữ liệu phụ như `registration_open_at`, `removal_reason`, `input_snapshot_json`, dùng `JSONB`.
- Tất cả rule trạng thái phải nằm ở service layer, không phụ thuộc vào frontend.

---

## 6. Lộ trình triển khai tổng thể

Kế hoạch nên chia thành 12 giai đoạn để kiểm soát rủi ro tốt hơn:

1. Chốt yêu cầu và phân rã nghiệp vụ
2. Khởi tạo môi trường và project
3. Thiết kế database và migration
4. Xây nền tảng backend chung
5. Xây xác thực và phân quyền
6. Xây quản lý lịch làm việc
7. Xây nghỉ phép
8. Xây chấm công
9. Xây tính lương
10. Xây khiếu nại và audit
11. Xây AI service và tích hợp AI
12. Kiểm thử tích hợp, tối ưu và triển khai production

Phần tiếp theo mô tả chi tiết từng giai đoạn.

---

## 7. Giai đoạn 1: Chốt yêu cầu và phân rã nghiệp vụ

### Mục tiêu

Biến tài liệu mô tả hệ thống thành backlog kỹ thuật đủ rõ để bắt đầu code.

### Công việc cần làm

1. Đọc và review toàn bộ `System_Demonstration.md`.
2. Chốt phạm vi của bản MVP.
3. Liệt kê user stories cho 2 vai trò:
   - Employee
   - Admin
4. Tách nghiệp vụ thành module:
   - Auth/User
   - Scheduling
   - Leave
   - Attendance
   - Payroll
   - Ticket/Audit
   - AI Analytics
5. Chốt state machine cho từng module.
6. Chốt quy tắc dữ liệu của 5 bảng.
7. Liệt kê các endpoint cần có ở bản đầu.
8. Xác định các luồng giao thoa quan trọng:
   - Nghỉ phép ảnh hưởng lịch
   - Chấm công ảnh hưởng lương
   - Ticket khóa publish lương
   - AI chỉ đọc dữ liệu, không ghi trực tiếp nghiệp vụ

### Tài liệu đầu ra

- Danh sách user stories
- Danh sách API dự kiến
- Bảng mapping nghiệp vụ sang 5 bảng
- Danh sách enum bắt buộc

### Tiêu chí hoàn thành

- Team đã thống nhất phạm vi MVP.
- Không còn mơ hồ về vai trò của từng bảng.
- Có backlog đủ rõ để vào giai đoạn code.

---

## 8. Giai đoạn 2: Khởi tạo môi trường và project

### Mục tiêu

Thiết lập bộ khung phát triển thống nhất cho backend PHP, AI service Python và database.

### Công việc backend PHP

1. Tạo project Laravel:

```bash
composer create-project laravel/laravel backend
```

2. Cấu hình `.env`:

- Database PostgreSQL
- Redis
- Queue connection
- Mail config
- Timezone `Asia/Ho_Chi_Minh`

3. Cài các package cần thiết:

- Sanctum hoặc JWT
- Laravel IDE helper nếu cần
- Package log hoặc permission nếu đội muốn dùng

4. Cấu hình:

- `config/app.php`
- `config/database.php`
- `config/queue.php`
- `config/cors.php`

5. Tạo cấu trúc thư mục service:

- `app/Services`
- `app/Repositories`
- `app/Actions`
- `app/Jobs`

### Công việc AI service

1. Tạo project FastAPI.
2. Tạo file `requirements.txt`.
3. Cài:

- `fastapi`
- `uvicorn`
- `pydantic`
- SDK của mô hình AI
- `httpx`

4. Tạo endpoint health check:

- `GET /health`

### Công việc hạ tầng

1. Tạo `docker-compose.yml` gồm:
   - `nginx`
   - `php-fpm`
   - `postgres`
   - `redis`
   - `ai-service`
2. Tạo cấu hình Nginx cho API backend.
3. Tạo script chạy local.

### Tài liệu đầu ra

- Backend chạy được local
- AI service chạy được local
- PostgreSQL và Redis kết nối thành công

### Tiêu chí hoàn thành

- `php artisan serve` hoặc môi trường Docker chạy được
- `python` AI service trả health check thành công
- Backend và AI service có thể ping qua mạng nội bộ

---

## 9. Giai đoạn 3: Thiết kế database và migration

### Mục tiêu

Triển khai xong schema 5 bảng, enum, index và seed dữ liệu cơ bản.

### Thứ tự migration khuyến nghị

1. `users`
2. `work_records`
3. `leave_requests`
4. `payroll_records`
5. `system_records`

### Công việc chi tiết

1. Tạo migration cho bảng `users`.
2. Tạo migration cho bảng `work_records` với các cột:
   - `record_type`
   - `parent_id`
   - `employee_id`
   - `record_status`
   - `meta_json`
3. Tạo migration cho `leave_requests`.
4. Tạo migration cho `payroll_records`.
5. Tạo migration cho `system_records`.
6. Tạo index cho các cột:
   - `email`
   - `employee_code`
   - `record_type`
   - `work_date`
   - `employee_id`
   - `parent_id`
   - `status`
7. Tạo enum hoặc constant map trong code cho toàn bộ trạng thái.
8. Tạo seeder:
   - 1 admin
   - 5 đến 10 employee demo
   - shift template demo

### Model cần tạo ở Laravel

- `User`
- `WorkRecord`
- `LeaveRequest`
- `PayrollRecord`
- `SystemRecord`

### Lưu ý kỹ thuật

- `work_records.meta_json` và `system_records.output_json` nên dùng `jsonb`.
- Nên cast các trường JSON trong Eloquent model.
- Vì bảng bị gộp, nên viết scope trong model như:
   - `scopeSchedulePeriods()`
   - `scopeShiftSlots()`
   - `scopeAssignments()`
   - `scopeAttendance()`
   - `scopeTickets()`
   - `scopeAiReports()`

### Tài liệu đầu ra

- File migration hoàn chỉnh
- Seeder dữ liệu demo
- Model và scope cơ bản

### Tiêu chí hoàn thành

- Chạy `php artisan migrate` thành công
- Chạy `php artisan db:seed` thành công
- Query thử được từng loại record theo `record_type`

---

## 10. Giai đoạn 4: Xây nền tảng backend chung

### Mục tiêu

Xây phần khung để mọi module về sau dùng chung, tránh code chắp vá.

### Công việc cần làm

1. Thiết kế chuẩn response API:
   - success response
   - validation error
   - business error
   - unauthorized

2. Tạo lớp exception dùng chung:
   - `BusinessException`
   - `ForbiddenException`
   - `ValidationException` theo Laravel

3. Tạo base service hoặc action pattern.
4. Tạo middleware xác thực.
5. Tạo policy cho phân quyền theo vai trò.
6. Tạo helper cho audit log.
7. Tạo helper cho transaction wrapper.
8. Tạo helper chuẩn hóa timezone và parse datetime.

### File/thành phần nên có

- `app/Support/ApiResponse.php`
- `app/Exceptions/BusinessException.php`
- `app/Services/AuditService.php`
- `app/Services/AuthorizationService.php`
- `app/Support/DBTransaction.php`

### Tiêu chí hoàn thành

- Mọi API mới có format response thống nhất.
- Có sẵn hàm ghi audit log để các module dùng lại.
- Có nền tảng xử lý lỗi nghiệp vụ rõ ràng.

---

## 11. Giai đoạn 5: Xây xác thực và phân quyền

### Mục tiêu

Hoàn thiện đăng nhập, xem hồ sơ cá nhân, quản lý người dùng và RBAC.

### Chức năng phải hoàn thành

- Đăng nhập
- Đăng xuất
- Lấy thông tin người dùng hiện tại
- Đổi mật khẩu
- Admin tạo tài khoản nhân viên
- Admin khóa tài khoản
- Employee cập nhật hồ sơ cá nhân

### API cần làm

- `POST /auth/login`
- `POST /auth/logout`
- `GET /me`
- `PATCH /me/profile`
- `PATCH /me/password`
- `GET /employees`
- `POST /employees`
- `PATCH /employees/{id}`
- `PATCH /employees/{id}/lock`

### Công việc code chi tiết

1. Tạo `AuthController`.
2. Tạo request validation cho login, đổi mật khẩu, tạo user.
3. Tạo `AuthService`.
4. Tạo policy để:
   - Employee chỉ xem/sửa chính mình
   - Admin xem và quản lý toàn bộ nhân viên
5. Ghi audit log cho:
   - tạo user
   - khóa user
   - đổi trạng thái tài khoản

### Tiêu chí hoàn thành

- Đăng nhập trả token hợp lệ
- Role kiểm soát đúng quyền truy cập API
- Admin tạo được nhân viên mới
- Employee không truy cập được hồ sơ người khác

---

## 12. Giai đoạn 6: Xây phân hệ quản lý lịch làm việc

### Mục tiêu

Triển khai luồng từ tạo kỳ lịch, tạo slot, đăng ký ca, review và publish lịch.

### Thành phần dữ liệu dùng

Tất cả nằm trong `work_records`:

- `SCHEDULE_PERIOD`
- `SHIFT_TEMPLATE`
- `SHIFT_SLOT`
- `REGISTRATION`
- `ASSIGNMENT`

### API cần làm

- `POST /schedule-periods`
- `GET /schedule-periods`
- `POST /schedule-periods/{id}/open-registration`
- `POST /schedule-periods/{id}/close-registration`
- `POST /schedule-periods/{id}/publish`
- `GET /schedule-slots`
- `POST /schedule-slots/{id}/register`
- `DELETE /schedule-registrations/{id}`
- `POST /schedule-slots/{id}/assign`
- `DELETE /schedule-assignments/{id}`

### Công việc code chi tiết

1. Tạo `SchedulingController`.
2. Tạo `SchedulingService`.
3. Tạo logic tạo `SCHEDULE_PERIOD`.
4. Tạo logic sinh `SHIFT_SLOT` từ `SHIFT_TEMPLATE`.
5. Tạo logic mở và đóng cổng đăng ký.
6. Tạo logic để employee đăng ký ca.
7. Tạo logic để admin phân công chính thức.
8. Tạo logic publish lịch.
9. Tạo validation:
   - Không đăng ký ngoài thời gian
   - Không đăng ký ca trùng
   - Không đăng ký ca trùng ngày nghỉ `PENDING` hoặc `APPROVED`
   - Không assign quá giờ tối đa tuần

### Service nội bộ nên tách

- `SchedulePeriodService`
- `ShiftTemplateService`
- `ShiftSlotService`
- `RegistrationService`
- `AssignmentService`
- `ScheduleValidationService`

### Logic quan trọng phải dùng transaction

- Publish lịch
- Gán ca hàng loạt
- Gỡ ca hàng loạt

### Tiêu chí hoàn thành

- Admin tạo được kỳ lịch mới
- Employee đăng ký ca được
- Admin assign và publish lịch được
- Hệ thống chặn đúng ca trùng và vi phạm quy tắc giờ làm

---

## 13. Giai đoạn 7: Xây phân hệ nghỉ phép

### Mục tiêu

Hoàn thiện quy trình xin nghỉ và đồng bộ tác động sang lịch làm.

### API cần làm

- `POST /leave-requests`
- `GET /leave-requests`
- `PATCH /leave-requests/{id}`
- `POST /leave-requests/{id}/cancel`
- `POST /leave-requests/{id}/approve`
- `POST /leave-requests/{id}/reject`

### Công việc code chi tiết

1. Tạo `LeaveController`.
2. Tạo `LeaveService`.
3. Tạo rule:
   - `start_date <= end_date`
   - Không trùng với đơn nghỉ đang mở
   - Employee chỉ sửa hoặc hủy khi `PENDING`
4. Tạo luồng duyệt nghỉ:
   - Approve
   - Reject
5. Khi approve:
   - Tìm tất cả `ASSIGNMENT` trong `work_records` bị ảnh hưởng
   - Chuyển trạng thái sang `REMOVED`
   - Ghi `removal_reason` vào `meta_json`
   - Cập nhật `SHIFT_SLOT` thành `UNDERSTAFFED` nếu thiếu người
   - Ghi audit log

### Service nội bộ nên tách

- `LeaveValidationService`
- `LeaveApprovalService`
- `LeaveImpactService`

### Tiêu chí hoàn thành

- Employee tạo đơn nghỉ được
- Admin duyệt hoặc từ chối được
- Khi duyệt nghỉ, lịch phân công liên quan được cập nhật đúng
- Hệ thống lưu log đầy đủ

---

## 14. Giai đoạn 8: Xây phân hệ chấm công

### Mục tiêu

Ghi nhận giờ công thực tế và tạo dữ liệu đầu vào cho tính lương.

### Thành phần dữ liệu dùng

Trong `work_records`, dùng `record_type = ATTENDANCE`.

### API cần làm

- `POST /attendance/import`
- `POST /attendance/manual`
- `GET /attendance`
- `PATCH /attendance/{id}`
- `GET /me/attendance`

### Công việc code chi tiết

1. Tạo `AttendanceController`.
2. Tạo `AttendanceService`.
3. Cho phép 2 cách nhập dữ liệu:
   - Admin nhập tay
   - Import CSV
4. Tính:
   - `worked_minutes`
   - `late_minutes`
   - `overtime_minutes`
5. Tạo logic map attendance với assignment.
6. Nếu ngày đó có nghỉ phép `APPROVED`, trạng thái attendance nên là `ON_LEAVE`.
7. Nếu admin chỉnh tay dữ liệu chấm công:
   - Bắt buộc nhập lý do
   - Ghi audit log

### File/thành phần nên có

- `AttendanceImportService`
- `AttendanceCalculationService`
- `AttendanceAdjustmentService`

### Tiêu chí hoàn thành

- Import được dữ liệu chấm công
- Hiển thị được bảng công cá nhân
- Điều chỉnh giờ công có lưu vết

---

## 15. Giai đoạn 9: Xây phân hệ tính lương

### Mục tiêu

Tính lương theo kỳ và cho phép publish phiếu lương đúng quy tắc nghiệp vụ.

### Thành phần dữ liệu dùng

Trong `payroll_records`:

- `PERIOD`
- `ITEM`

### API cần làm

- `POST /payroll-periods`
- `GET /payroll-periods`
- `POST /payroll-periods/{id}/calculate`
- `POST /payroll-periods/{id}/publish`
- `GET /payroll-periods/{id}/items`
- `PATCH /payroll-items/{id}`
- `GET /me/payroll`

### Công việc code chi tiết

1. Tạo `PayrollController`.
2. Tạo `PayrollService`.
3. Tạo logic sinh `PERIOD`.
4. Tạo logic tính lương từ:
   - Attendance
   - Base salary hoặc hourly rate
   - Overtime
   - Allowance
   - Deduction
5. Sinh bản ghi `ITEM` cho từng nhân viên.
6. Lưu `calculation_snapshot_json`.
7. Trước khi publish:
   - Kiểm tra ticket liên quan có đang `OPEN` hoặc `IN_PROGRESS` không
8. Nếu admin chỉnh tay lương:
   - Bắt buộc nhập lý do
   - Ghi audit log

### Service nội bộ nên tách

- `PayrollCalculationService`
- `PayrollValidationService`
- `PayrollPublishService`

### Tiêu chí hoàn thành

- Tạo được kỳ lương
- Tính được phiếu lương cho từng nhân viên
- Không publish được nếu còn ticket chưa xử lý
- Employee xem được phiếu lương sau khi publish

---

## 16. Giai đoạn 10: Xây khiếu nại và audit

### Mục tiêu

Cho phép nhân viên tạo ticket khiếu nại, admin xử lý và toàn hệ thống có khả năng truy vết.

### Thành phần dữ liệu dùng

Trong `system_records`:

- `TICKET`
- `AUDIT`

### API cần làm

- `POST /tickets`
- `GET /tickets`
- `GET /tickets/{id}`
- `PATCH /tickets/{id}/status`
- `PATCH /tickets/{id}/resolve`
- `GET /audit-logs`

### Công việc code chi tiết

1. Tạo `TicketController`.
2. Tạo `TicketService`.
3. Tạo rule:
   - Ticket lương chỉ mở trong 48 giờ sau publish
   - Employee chỉ xem ticket của mình
4. Tạo luồng trạng thái:
   - `OPEN`
   - `IN_PROGRESS`
   - `RESOLVED`
   - `REJECTED`
   - `CLOSED`
5. Khi xử lý ticket:
   - Nếu có chỉnh công hoặc lương, phải gọi service chuyên dụng
   - Tự động tạo `AUDIT`
6. Tạo trang hoặc API xem audit log cho admin.

### Audit nên được ghi ở đâu

Mọi hành động sau phải tạo `system_records` loại `AUDIT`:

- tạo user
- khóa user
- approve/reject leave
- assign/remove ca
- chỉnh attendance
- calculate/publish payroll
- chỉnh payroll item
- resolve ticket

### Tiêu chí hoàn thành

- Employee tạo được ticket
- Admin xử lý được ticket
- Các thay đổi quan trọng đều có log

---

## 17. Giai đoạn 11: Xây AI service và tích hợp AI

### Mục tiêu

Triển khai 3 tính năng AI theo hướng tách biệt, an toàn và dễ mở rộng.

### 17.1. Chức năng AI phải hỗ trợ

1. Burnout Prediction
2. Smart Scheduler Suggestion
3. Generative Weekly Report

### 17.2. Kiến trúc tích hợp khuyến nghị

Laravel backend:

- Chuẩn bị dữ liệu
- Gọi AI service
- Nhận kết quả
- Validate schema
- Lưu `AI_REPORT`

FastAPI AI service:

- Nhận input JSON
- Làm sạch dữ liệu
- Đóng gói prompt
- Gọi mô hình AI
- Parse kết quả
- Trả JSON chuẩn

### 17.3. Endpoint AI service nên có

- `POST /ai/burnout`
- `POST /ai/scheduler`
- `POST /ai/weekly-report`
- `GET /health`

### 17.4. Công việc code phía Python

1. Tạo schema input/output bằng Pydantic.
2. Tạo service gọi nhà cung cấp AI.
3. Tạo prompt template riêng cho từng module.
4. Validate output trước khi trả về.
5. Nếu mô hình trả thiếu trường, phải báo lỗi có kiểm soát.

### 17.5. Công việc code phía Laravel

1. Tạo `AIController`.
2. Tạo `AIIntegrationService`.
3. Tạo HTTP client gọi FastAPI service.
4. Tạo job queue cho các tác vụ AI chạy nền:
   - Weekly report
   - Burnout batch analysis
5. Lưu input và output vào `system_records` với `record_type = AI_REPORT`.

### 17.6. Chi tiết từng module AI

#### Burnout Prediction

Input cần lấy:

- tổng giờ làm 30 ngày
- số ca đêm
- số giờ tăng ca
- số ngày nghỉ ốm
- tần suất đi muộn

Laravel cần làm:

- query dữ liệu từ `work_records` và `leave_requests`
- ẩn thông tin nhạy cảm
- gửi danh sách nhân viên kèm chỉ số

Python cần làm:

- nhận chỉ số
- sinh mức rủi ro `LOW`, `MEDIUM`, `HIGH`
- trả lý do và gợi ý

#### Smart Scheduler

Input cần lấy:

- danh sách `SHIFT_SLOT`
- đăng ký `REGISTRATION`
- assignment hiện tại
- đơn nghỉ phép
- giới hạn giờ làm tuần

Laravel cần làm:

- đóng gói dữ liệu tuần
- gọi AI khi admin yêu cầu gợi ý
- validate gợi ý trước khi áp dụng

Python cần làm:

- sinh đề xuất phân công
- đánh dấu ca còn thiếu người
- giải thích ngắn gọn

#### Generative Weekly Report

Input cần lấy:

- tổng giờ làm
- tỷ lệ thiếu ca
- chi phí lương
- tỷ lệ đi muộn
- số ticket phát sinh

Laravel cần làm:

- gom dữ liệu tuần theo KPI
- đẩy sang AI service bằng job nền

Python cần làm:

- tạo báo cáo tiếng Việt
- trả text summary và object dữ liệu chính

### 17.7. Tiêu chí hoàn thành

- Backend gọi được AI service
- AI service trả đúng schema
- Kết quả AI được lưu lại để audit
- Hệ thống không bị hỏng nếu AI timeout hoặc trả lỗi

---

## 18. Giai đoạn 12: Kiểm thử tích hợp, tối ưu và triển khai production

### Mục tiêu

Đảm bảo hệ thống chạy ổn định trước khi đưa vào môi trường thật.

### 18.1. Kiểm thử backend

Phải có test cho:

- Auth và RBAC
- Đăng ký ca
- Duyệt nghỉ và tác động sang lịch
- Nhập chấm công
- Tính lương
- Ticket khóa publish lương
- Audit log
- AI integration fallback

### 18.2. Kiểm thử tích hợp

Thực hiện các kịch bản end-to-end:

1. Admin tạo kỳ lịch
2. Employee đăng ký ca
3. Admin assign lịch
4. Employee xin nghỉ
5. Admin duyệt nghỉ
6. Hệ thống cập nhật assignment
7. Admin import attendance
8. Admin calculate payroll
9. Employee tạo ticket lương
10. Admin xử lý ticket
11. Admin publish lương
12. Admin chạy AI report tuần

### 18.3. Tối ưu hiệu năng

1. Thêm index cho các query chậm.
2. Cache các danh mục ít thay đổi.
3. Dùng queue cho tác vụ nền.
4. Tránh query `work_records` không có `record_type`.

### 18.4. Chuẩn bị production

1. Build image Docker production.
2. Cấu hình Nginx.
3. Cấu hình worker queue bằng Supervisor.
4. Cấu hình cron cho:
   - scheduler Laravel
   - weekly AI report
5. Cấu hình backup PostgreSQL.
6. Cấu hình log rotation.
7. Cấu hình biến môi trường secret.

### 18.5. Go-live checklist

- Migration đã kiểm tra trên staging
- Seed admin production an toàn
- SMTP hoạt động
- Redis hoạt động
- Queue worker hoạt động
- AI service hoạt động
- HTTPS hoạt động
- Backup hoạt động

### Tiêu chí hoàn thành

- Hệ thống chạy ổn định trên staging
- Không còn lỗi nghiêm trọng ở flow chính
- Có thể go-live bản MVP

---

## 19. Danh sách module Laravel nên tạo

Để code dễ bảo trì, nên tách thành các service sau:

- `AuthService`
- `UserService`
- `SchedulingService`
- `ScheduleValidationService`
- `LeaveService`
- `LeaveImpactService`
- `AttendanceService`
- `AttendanceCalculationService`
- `PayrollService`
- `PayrollCalculationService`
- `TicketService`
- `AuditService`
- `AIIntegrationService`

Ngoài ra nên có:

- `FormRequest` cho validation đầu vào
- `Policy` cho phân quyền
- `Job` cho tác vụ nền
- `Resource` cho chuẩn hóa response JSON

---

## 20. Kế hoạch triển khai theo sprint đề xuất

Nếu đội làm theo sprint 1 tuần hoặc 2 tuần, có thể tham khảo:

### Sprint 1

- Chốt yêu cầu
- Dựng môi trường
- Tạo migration 5 bảng
- Seed dữ liệu mẫu

### Sprint 2

- Auth
- User profile
- RBAC

### Sprint 3

- Scheduling
- Registration
- Assignment

### Sprint 4

- Leave request
- Leave approval impact

### Sprint 5

- Attendance
- Import CSV

### Sprint 6

- Payroll
- Publish payroll

### Sprint 7

- Ticket
- Audit

### Sprint 8

- AI service
- Burnout
- Scheduler suggestion
- Weekly report

### Sprint 9

- Integration test
- Fix bug
- Staging deploy

### Sprint 10

- UAT
- Performance tuning
- Production deploy

---

## 21. Rủi ro kỹ thuật chính trong quá trình triển khai

### Rủi ro 1: Mô hình 5 bảng làm code backend phức tạp

Hướng xử lý:

- Chuẩn hóa `record_type`
- Viết scope model rõ ràng
- Tạo service riêng theo loại nghiệp vụ
- Không cho controller query trực tiếp quá sâu

### Rủi ro 2: Giao thoa nghiệp vụ dễ gây sai dữ liệu

Hướng xử lý:

- Dùng transaction
- Ghi audit log
- Viết integration test cho case chồng chéo

### Rủi ro 3: AI trả kết quả sai format

Hướng xử lý:

- Validate output ở Python
- Validate lại ở Laravel
- Có fallback không phụ thuộc AI

### Rủi ro 4: Tác vụ nền chậm hoặc lỗi

Hướng xử lý:

- Dùng Redis queue
- Tách job nhỏ
- Có retry và log lỗi

---

## 22. Kết luận

Kế hoạch triển khai khả thi nhất cho hệ thống này là dùng Laravel làm backend nghiệp vụ chính, PostgreSQL làm database trung tâm và FastAPI Python làm AI service phụ trợ. Với cách triển khai này, phần nghiệp vụ nhân sự vẫn được kiểm soát chắc ở PHP, còn phần AI được tách riêng để linh hoạt mở rộng mà không phá vỡ lõi hệ thống.

Nếu đội phát triển bám theo đúng thứ tự các giai đoạn trong tài liệu này, hệ thống có thể được triển khai theo hướng chắc nền tảng trước, hoàn thiện luồng nghiệp vụ sau, rồi mới thêm lớp AI để tăng giá trị vận hành ở giai đoạn cuối.
