# 🚀 WorkforceAI — Pure PHP + MySQL (Không dùng Laravel)

## 📋 Yêu cầu
- **PHP 8.1+** (cần extension: `pdo_mysql`, `curl`, `mbstring`)
- **MySQL 8.0+** hoặc **MariaDB 10.6+**
- **Không cần** Composer, Laravel, hay bất kỳ framework nào

---

## ⚙️ Cài đặt (3 bước đơn giản)

### Bước 1: Import Database MySQL

Mở MySQL client (phpMyAdmin, DBeaver, Laragon,...) và chạy:
```sql
-- Cách 1: Dùng phpMyAdmin → Import file này
-- Cách 2: Dùng command line:
mysql -u root -p < database.sql
```

### Bước 2: Cấu hình kết nối MySQL

Sửa file `config.php`:
```php
define('DB_CONFIG', [
    'host'     => '127.0.0.1',   // Host MySQL
    'port'     => 3306,           // Port MySQL
    'database' => 'workforce_ai', // Tên database
    'username' => 'root',         // Username MySQL của bạn
    'password' => '',             // Password MySQL của bạn ← ĐỔI TẠI ĐÂY
    'charset'  => 'utf8mb4',
]);
```

### Bước 3: Chạy hệ thống (2 Terminal)

**Terminal 1 — Backend API (port 8000):**
```powershell
cd "Web Programing\backend"
php -S 127.0.0.1:8000 index.php
```

**Terminal 2 — Frontend (port 3000):**
```powershell
cd "Web Programing\frontend"
php -S 127.0.0.1:3000
```

**Truy cập:** http://127.0.0.1:3000

---

## 🔑 Tài khoản mặc định

| Vai trò | Email | Mật khẩu |
|---------|-------|----------|
| **Admin** | `admin@workforce.local` | `password` |
| **Nhân viên 1** | `employee1@workforce.local` | `password` |
| **Nhân viên 2** | `employee2@workforce.local` | `password` |

---

## 📁 Cấu trúc thư mục

```
backend/
├── index.php      ← 🔑 Router chính (entry point)
├── config.php     ← ⚙️ Cấu hình MySQL
├── database.sql   ← 🗄️ Schema + Seed data
├── .htaccess      ← Apache rewrite (nếu dùng Apache)
└── api/
    ├── auth.php        ← Đăng nhập / Đăng xuất / Profile
    ├── employees.php   ← Quản lý nhân viên
    ├── attendance.php  ← Chấm công
    ├── leave.php       ← Nghỉ phép
    ├── payroll.php     ← Bảng lương
    ├── tickets.php     ← Tickets + Audit logs
    └── ai.php          ← Báo cáo AI (Google Gemini)
```

---

## ✅ Kiểm tra Backend hoạt động

Mở browser hoặc Postman, truy cập:
```
GET http://127.0.0.1:8000/api/health
```

Kết quả mong đợi:
```json
{
  "success": true,
  "message": "Service is healthy.",
  "data": { "service": "backend-pure-php", "database": "mysql" }
}
```

---

## ❓ Xử lý lỗi thường gặp

**Lỗi kết nối database:**
- Kiểm tra MySQL đang chạy
- Kiểm tra username/password trong `config.php`
- Đảm bảo đã chạy `database.sql` để tạo bảng

**Lỗi CORS:**
- Đảm bảo backend đang chạy trên port 8000
- Frontend chạy trên port 3000

**Lỗi 404 khi gọi API:**
- Kiểm tra backend chạy với: `php -S 127.0.0.1:8000 index.php`
- Phải chỉ định `index.php` ở cuối lệnh

**Lỗi cURL (AI Report):**
- Đảm bảo PHP extension `curl` được bật
- Kiểm tra API Key Gemini còn hiệu lực
