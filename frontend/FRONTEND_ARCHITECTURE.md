# WorkforceAI — Frontend Architecture

> **Stack**: Pure HTML / Vanilla CSS / Vanilla JavaScript (ES6+)  
> **Cập nhật lần cuối**: 2026-05-20  
> **Trạng thái**: Production-ready · Không phụ thuộc framework ngoài (React/Vue/Webpack)

---

## Mục lục

1. [Tổng quan kiến trúc](#1-tổng-quan-kiến-trúc)
2. [Cấu trúc thư mục](#2-cấu-trúc-thư-mục)
3. [Luồng chạy ứng dụng (Lifecycle)](#3-luồng-chạy-ứng-dụng-lifecycle)
4. [Routing & Page Modules](#4-routing--page-modules)
5. [Tích hợp API (DataService)](#5-tích-hợp-api-dataservice)
6. [Hệ thống UI Component](#6-hệ-thống-ui-component)
7. [Design System & CSS](#7-design-system--css)

---

## 1. Tổng quan kiến trúc

Frontend của WorkforceAI là một **Single Page Application (SPA)** được xây dựng hoàn toàn bằng **Vanilla JavaScript**. 

- **Không build step**: Không dùng Webpack, Vite, Babel. Trình duyệt tải trực tiếp các file từ `index.html`.
- **Module Pattern**: Mỗi trang (page) và tính năng (feature) được tổ chức thành các đối tượng JavaScript riêng biệt (e.g., `App`, `Auth`, `DataService`, `EmployeesPage`).
- **Data Fetching**: Dùng `fetch` API gốc, giao tiếp với Laravel Backend (`http://127.0.0.1:8000/api`).
- **Auth**: Dùng JWT / Bearer Token được cấp bởi Laravel Sanctum, lưu trữ tại `localStorage`.
- **DOM Manipulation**: Cập nhật DOM trực tiếp qua `innerHTML` và template literals (dùng String HTML) để thay thế cho JSX/Vue templates.

---

## 2. Cấu trúc thư mục

```text
frontend/
├── index.html               # Entry point duy nhất chứa layout chung và gọi các script
├── css/
│   ├── variables.css        # CSS variables (Màu sắc, Spacing, Typography)
│   ├── base.css             # CSS Reset & base styles
│   ├── layout.css           # Grid layout, Sidebar, Header
│   ├── components.css       # Các UI Component (Button, Form, Table, Modal, Toast)
│   ├── animations.css       # Các animation (fade, slide, pulse)
│   └── pages/               # CSS đặc thù cho từng trang (dashboard.css, login.css)
└── js/
    ├── app.js               # Main Router, App Initialization, Header/Sidebar logic
    ├── api.js               # Api class (fetch wrapper) & DataService (gọi API end-points)
    ├── auth.js              # Auth class (login, logout, quản lý session token)
    ├── components.js        # Global UI helpers (Toasts, Modals, StatCards, ConfirmDialogs)
    ├── utils.js             # Hàm tiện ích (debounce, format tiền, format ngày tháng)
    └── pages/               # Logic render cho từng màn hình
        ├── dashboard.js     
        ├── employees.js     
        ├── attendance.js    
        ├── payroll.js       
        └── tickets.js       
```

---

## 3. Luồng chạy ứng dụng (Lifecycle)

1. Trình duyệt tải `index.html` và tuần tự tải toàn bộ file CSS & JS.
2. Tại cuối trang `index.html`, `document.addEventListener('DOMContentLoaded', () => App.init());` được kích hoạt.
3. **App.init()**:
   - Kiểm tra query params dư thừa trên URL và xóa đi (security).
   - Thiết lập các event listener cho màn hình đăng nhập.
   - Kiểm tra `Auth.isLoggedIn()`.
4. **Nếu chưa đăng nhập**:
   - Giao diện duy trì hiển thị `#loginScreen`.
   - Chờ người dùng submit form → gọi `Auth.login()` → gọi Backend lấy Token.
5. **Nếu đã đăng nhập**:
   - Gọi `App.showApp()`. 
   - Ẩn `#loginScreen`, hiện `#app` (chứa Sidebar, Header, Main Content).
   - Gắn thông tin User (Tên, Avatar, Phân quyền) vào Header & Sidebar.
   - Ẩn các menu của Admin nếu User chỉ có role `EMPLOYEE`.
   - Kích hoạt **Router**: Đọc `window.location.hash`, ánh xạ sang trang tương ứng và gọi hàm `render()` của module trang đó (VD: `EmployeesPage.render()`).

---

## 4. Routing & Page Modules

### Router (`app.js`)
Router tự build dựa vào `window.location.hash`.
```javascript
// Khai báo trong App
pages: {
  dashboard:  { module: () => DashboardPage,   label: 'Dashboard' },
  employees:  { module: () => EmployeesPage,   label: 'Nhân viên' },
  // ...
}
```
Khi URL thay đổi (hoặc click menu), `App.navigate('employees')` được gọi. Nó tìm object `EmployeesPage`, chạy `.render()` để lấy chuỗi HTML, chèn vào `#mainContent`, sau đó gọi `.afterRender()` để cho phép module fetch data và bind events.

### Cấu trúc chuẩn của một Page Module
```javascript
const ExamplePage = {
  // 1. Trạng thái (State)
  _data: [],
  _pagination: {},
  _filter: { search: '' },

  // 2. Render HTML tĩnh (Khung giao diện)
  render() {
    return `<div class="page-transition">...<tbody id="tableBody">Đang tải...</tbody>...</div>`;
  },

  // 3. Khởi tạo sau khi DOM đã được gắn
  async afterRender() {
    this.bindEvents();
    await this.loadData();
  },

  // 4. Fetch data từ API
  async loadData() {
    const res = await DataService.getSomeData(this._filter);
    this._data = res.items;
    this.renderTable();
  },

  // 5. Cập nhật DOM (Re-render 1 phần)
  renderTable() {
    document.getElementById('tableBody').innerHTML = this._data.map(item => `<tr>...</tr>`).join('');
  },
  
  // 6. Các hành động (Actions)
  openModal() { ... },
  saveData() { ... }
};
```

---

## 5. Tích hợp API (DataService)

Toàn bộ logic giao tiếp Backend nằm tại `js/api.js`.

- **`Api` Object**: Wrapper xung quanh `fetch`. Tự động gắn header `Authorization: Bearer <token>`. Tự động bắt mã lỗi `401 Unauthorized` để force logout user.
- **`DataService` Object**: Abstract layer chứa các method gọi cụ thể (VD: `DataService.getEmployees()`, `DataService.approveLeave()`). Tách biệt UI (Pages) khỏi URL của API.

---

## 6. Hệ thống UI Component

`js/components.js` cung cấp các hàm helper tạo UI động trên toàn cục mà không cần viết lại HTML tĩnh.

| Method | Mục đích |
|--------|---------|
| `Components.toast(msg, type)` | Hiển thị thông báo (success, danger, warning, info) ở góc màn hình |
| `Components.openModal(title, bodyHtml, footerHtml, sizeClass)` | Mở popup Modal với nội dung tùy chỉnh |
| `Components.closeModal()` | Đóng Modal hiện tại |
| `Components.confirm(title, desc, onConfirm, confirmText, type)` | Mở dialog xác nhận hành động (Xóa, Khóa, v.v.) |
| `Components.statCard({ icon, label, value, colorClass })` | Render thẻ thống kê trên cùng các trang Dashboard, List |
| `Components.statusBadge(status)` | Sinh ra thẻ nhãn màu (Badge) cho trạng thái (ACTIVE, PENDING, APPROVED, v.v.) |

---

## 7. Design System & CSS

Giao diện áp dụng **BEM naming convention** (`block__element--modifier`) và sử dụng **CSS Variables** để quản lý token thiết kế (Màu sắc, Spacing, Shadow).

- **Colors**: Tông màu chủ đạo là xanh (Indigo `#4f46e5`) và hệ thống xám trung tính (Gray).
- **Dark Mode**: Hỗ trợ natively. Khi class `dark-theme` được gắn vào thẻ `<body>`, CSS Variables (`--clr-surface`, `--clr-text`) tự động đảo ngược màu sắc.
- **Animations**:
  - `anim-fade-in-up`: Dùng để stagger (hiệu ứng xuất hiện dần dần) các item trong table hoặc grid.
  - `page-transition`: Hiệu ứng mờ dần khi chuyển đổi giữa các trang qua Router.
  - Ripple effect (`Utils.ripple`): Hiệu ứng lan tỏa khi click vào các nút (button).

---
*Tài liệu này đóng vai trò như blueprint để phát triển, bảo trì và thêm mới tính năng trên Frontend.*
