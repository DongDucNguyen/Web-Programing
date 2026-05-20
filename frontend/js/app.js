/* ──────────────────────────────────────────────
   App — Router, Auth Guards, All Pages
   ────────────────────────────────────────────── */

const App = {
  currentPage: 'dashboard',
  pages: {
    dashboard: { module: () => DashboardPage, label: 'Dashboard' },
    employees: { module: () => EmployeesPage, label: 'Nhân viên' },
    attendance: { module: () => AttendancePage, label: 'Chấm công' },
    leave: { module: () => LeavePage, label: 'Nghỉ phép' },
    payroll: { module: () => PayrollPage, label: 'Bảng lương' },
    tickets: { module: () => TicketsPage, label: 'Khiếu nại' },
    audit: { module: () => AuditPage, label: 'Audit Log' },
  },

  init() {
    // Xóa URL query parameters để bảo mật thông tin (tránh lưu email/mật khẩu trên URL)
    if (window.location.search) {
      window.history.replaceState({}, document.title, window.location.pathname + window.location.hash);
    }

    if (localStorage.getItem('wf_dark_mode') === 'true') {
      document.body.classList.add('dark-theme');
    }

    this.setupLoginForm();
    this.setupPasswordToggle();
    if (Auth.isLoggedIn()) { this.showApp(); }
  },

  /* ── Auth Flow ──────────────────────────────── */
  setupLoginForm() {
    document.getElementById('loginForm')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const email = document.getElementById('loginEmail').value.trim();
      const pass = document.getElementById('loginPassword').value;
      const btn = document.getElementById('loginBtn');
      const txt = document.getElementById('loginBtnText');
      const spin = document.getElementById('loginBtnSpinner');
      const err = document.getElementById('loginError');

      btn.disabled = true; txt.textContent = 'Đang xử lý...'; spin.style.display = 'inline-block';
      err.classList.remove('show');

      const result = await Auth.login(email, pass);
      if (result.success) {
        this.showApp();
      } else {
        err.textContent = result.message; err.classList.add('show');
        btn.disabled = false; txt.textContent = 'Đăng nhập'; spin.style.display = 'none';
      }
    });
  },

  setupPasswordToggle() {
    document.getElementById('togglePassword')?.addEventListener('click', () => {
      const inp = document.getElementById('loginPassword');
      inp.type = inp.type === 'password' ? 'text' : 'password';
    });
  },

  showApp() {
    const user = Auth.getUser();
    document.getElementById('loginScreen').style.display = 'none';
    document.getElementById('app').style.display = 'flex';
    document.title = 'WorkforceAI — Dashboard';

    // Update user info
    const initials = Utils.initials(user?.full_name || 'Admin');
    document.getElementById('sidebarAvatar').textContent = initials;
    document.getElementById('sidebarUserName').textContent = user?.full_name || 'Admin';
    document.getElementById('sidebarUserRole').textContent = user?.role === 'ADMIN' ? 'Quản trị viên' : 'Nhân viên';
    document.getElementById('headerAvatar').textContent = initials;
    document.getElementById('headerUserName').textContent = (user?.full_name || 'Admin').split(' ').pop();

    this.bindSidebar();
    this.bindNavigation();
    this.bindSearch();
    this.bindUserMenu();
    this.bindLogout();
    this.bindRipple();
    this.bindClickOutside();

    // Reset display for all nav items in case of account switch
    document.querySelectorAll('.nav-item').forEach(el => el.style.display = '');
    const searchContainer = document.querySelector('.header__search');
    if (searchContainer) searchContainer.style.display = '';

    // Hide admin-only nav items for EMPLOYEE role
    if (user?.role !== 'ADMIN') {
      ['employees', 'attendance', 'audit'].forEach(page => {
        const el = document.querySelector(`.nav-item[data-page="${page}"]`);
        if (el) el.style.display = 'none';
      });
      if (searchContainer) searchContainer.style.display = 'none';
    }

    const hash = window.location.hash.replace('#', '') || 'dashboard';
    this.navigate(hash);
    setTimeout(() => Components.toast(`Xin chào, ${user?.full_name || 'Admin'}! 🚀`, 'success'), 600);
  },

  showLogin() {
    document.getElementById('loginScreen').style.display = 'flex';
    document.getElementById('app').style.display = 'none';
    document.getElementById('loginPassword').value = '';
    document.getElementById('loginError').classList.remove('show');
    document.getElementById('loginBtnText').textContent = 'Đăng nhập';
    document.getElementById('loginBtnSpinner').style.display = 'none';
    document.getElementById('loginBtn').disabled = false;
    document.title = 'WorkforceAI — Đăng nhập';
    window.location.hash = '';
  },

  /* ── Logout ─────────────────────────────────── */
  bindLogout() {
    const btn = document.getElementById('logoutBtn');
    if (btn) {
      btn.onclick = () => {
        Components.confirm('Đăng xuất', 'Bạn có chắc muốn đăng xuất khỏi hệ thống?', () => {
          this.handleLogout();
        }, 'Đăng xuất');
      };
    }
  },

  async handleLogout() {
    await Auth.logout();
    window.location.reload();
  },

  /* ── Global Search ───────────────────────────── */
  bindSearch() {
    const input = document.getElementById('globalSearch');
    const panel = document.getElementById('searchResults');
    if (!input || !panel) return;

    input.addEventListener('input', Utils.debounce(e => {
      const q = e.target.value.trim().toLowerCase();
      if (q.length < 2) { panel.classList.remove('open'); return; }

      // Search employees
      const empList = DataService._cachedEmployees || [];
      const empMatches = empList.filter(e =>
        (e.full_name || '').toLowerCase().includes(q) ||
        (e.email || '').toLowerCase().includes(q) ||
        (e.employee_code || '').toLowerCase().includes(q)
      ).slice(0, 5);

      // Search pages
      const pageMatches = Object.entries(this.pages).filter(([k, v]) =>
        v.label.toLowerCase().includes(q) || k.includes(q)
      ).slice(0, 4);

      if (empMatches.length === 0 && pageMatches.length === 0) {
        panel.innerHTML = `<div class="search-results__empty">Không tìm thấy kết quả cho "${e.target.value.trim()}"</div>`;
      } else {
        let html = '';
        if (empMatches.length > 0) {
          html += `<div class="search-results__group-title">Nhân viên</div>`;
          html += empMatches.map(emp => `
            <div class="search-results__item" onclick="App.closeAllDropdowns();App.navigate('employees');document.getElementById('empSearch').value='${emp.full_name}';EmployeesPage._filter.search='${emp.full_name.toLowerCase()}';EmployeesPage.renderTable()">
              <div class="table__avatar" style="width:28px;height:28px;font-size:10px">${Utils.initials(emp.full_name)}</div>
              <div><div style="font-weight:500">${emp.full_name}</div><div style="font-size:var(--fs-xs);color:var(--clr-gray-400)">${emp.employee_code} · ${emp.department}</div></div>
            </div>`).join('');
        }
        if (pageMatches.length > 0) {
          html += `<div class="search-results__group-title">Trang</div>`;
          html += pageMatches.map(([key, val]) => `
            <div class="search-results__item" onclick="App.closeAllDropdowns();App.navigate('${key}')">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
              <span>${val.label}</span>
            </div>`).join('');
        }
        panel.innerHTML = html;
      }
      panel.classList.add('open');
    }, 200));

    input.addEventListener('focus', () => {
      if (input.value.trim().length >= 2) panel.classList.add('open');
    });
  },

  /* ── User Menu ──────────────────────────────── */
  bindUserMenu() {
    const btn = document.getElementById('headerUserBtn');
    const menu = document.getElementById('userMenu');
    if (!btn || !menu) return;

    const user = Auth.getUser();
    menu.innerHTML = `
      <div class="user-menu__header">
        <div class="user-menu__header-name">${user?.full_name || 'Admin'}</div>
        <div class="user-menu__header-email">${user?.email || 'admin@workforce.local'}</div>
      </div>
      <button class="user-menu__item" onclick="App.closeAllDropdowns();App.openProfileModal()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Hồ sơ cá nhân
      </button>
      <button class="user-menu__item" onclick="App.closeAllDropdowns();App.openSettingsModal()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        Cài đặt
      </button>
      <div class="user-menu__divider"></div>
      <button class="user-menu__item user-menu__item--danger" onclick="App.handleLogout()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        Đăng xuất
      </button>`;

    btn.onclick = (e) => {
      e.stopPropagation();
      this.toggleDropdown(menu);
    };

    const sidebarUserBtn = document.getElementById('sidebarUser');
    if (sidebarUserBtn) {
      sidebarUserBtn.onclick = () => {
        this.openProfileModal();
      };
    }
  },

  /* ── Dropdown helpers ───────────────────────── */
  toggleDropdown(el) {
    const wasOpen = el.classList.contains('open');
    this.closeAllDropdowns();
    if (!wasOpen) el.classList.add('open');
  },

  closeAllDropdowns() {
    document.querySelectorAll('.header-dropdown, .search-results').forEach(d => d.classList.remove('open'));
  },

  bindClickOutside() {
    if (this._clickOutsideBound) return;
    document.addEventListener('click', (e) => {
      if (!e.target.closest('.header-dropdown, .search-results, .header__search, #btnNotifications, #headerUserBtn')) {
        this.closeAllDropdowns();
      }
    });
    this._clickOutsideBound = true;
  },

  bindRipple() {
    if (this._rippleBound) return;
    document.addEventListener('click', e => {
      const btn = e.target.closest('.btn--primary, .btn--danger');
      if (btn) Utils.ripple(e, btn);
    });
    this._rippleBound = true;
  },
  navigate(page) {
    const _user = Auth.getUser();
    const _adminOnly = ['employees', 'attendance', 'audit'];
    if (_user?.role !== 'ADMIN' && _adminOnly.includes(page)) page = 'dashboard';
    if (!this.pages[page]) page = 'dashboard';
    this.currentPage = page;
    window.location.hash = page;
    document.querySelectorAll('.nav-item').forEach(i => i.classList.toggle('active', i.dataset.page === page));
    const label = this.pages[page]?.label || 'Dashboard';
    document.getElementById('breadcrumb-label').textContent = label;
    document.title = `WorkforceAI — ${label}`;
    const content = document.getElementById('mainContent');
    try {
      const mod = this.pages[page].module();
      content.innerHTML = mod.render();
      if (mod.afterRender) mod.afterRender();
    } catch (e) { console.error(e); content.innerHTML = this.fallbackPage(label); }
    document.getElementById('sidebar')?.classList.remove('open');
    content.scrollTo({ top: 0, behavior: 'smooth' });
  },

  fallbackPage(label) {
    return `<div class="page-transition"><div class="page-header"><div class="page-header__info"><h1>${label}</h1><p>Module đang phát triển</p></div></div><div class="card anim-fade-in-up"><div class="card__body"><div class="empty-state"><div class="empty-state__icon anim-float"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--clr-gray-400)" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div><div class="empty-state__title">${label}</div><p style="font-size:var(--fs-sm);color:var(--clr-gray-500)">Quay lại Dashboard</p><button class="btn btn--primary" style="margin-top:var(--space-4)" onclick="App.navigate('dashboard')">Về Dashboard</button></div></div></div></div>`;
  },



  bindSidebar() {
    const btn = document.getElementById('sidebarToggle');
    if (btn) {
      btn.onclick = () => document.getElementById('sidebar').classList.toggle('open');
    }
  },

  bindNavigation() {
    document.querySelectorAll('.nav-item[data-page]').forEach(item => {
      item.onclick = (e) => { e.preventDefault(); this.navigate(item.dataset.page); };
    });
    window.onhashchange = () => {
      const h = window.location.hash.replace('#', '') || 'dashboard';
      if (h !== this.currentPage) this.navigate(h);
    };
  },

  openProfileModal() {
    const user = Auth.getUser();
    Components.openModal('Hồ sơ cá nhân', `
      <div class="form-group"><label class="form-label">Mã nhân viên</label><input class="form-input" disabled value="${user?.employee_code || ''}" /></div>
      <div class="form-group"><label class="form-label">Email (chỉ đọc)</label><input class="form-input" disabled value="${user?.email || ''}" /></div>
      <div class="form-group"><label class="form-label">Họ tên</label><input class="form-input" id="mProfName" value="${user?.full_name || ''}" /></div>
      <div class="form-group"><label class="form-label">Số điện thoại</label><input class="form-input" id="mProfPhone" value="${user?.phone || ''}" /></div>
      <div style="border-top:1px solid var(--clr-gray-200);margin:1.5rem 0 1rem;padding-top:1rem">
        <div style="margin-bottom:0.5rem;font-weight:600">Đổi mật khẩu</div>
        <div class="form-group"><label class="form-label">Mật khẩu hiện tại</label><input class="form-input" type="password" id="mProfCurrentPwd" placeholder="Nhập mật khẩu hiện tại..." /></div>
        <div class="form-group"><label class="form-label">Mật khẩu mới (để trống nếu không đổi)</label><input class="form-input" type="password" id="mProfPassword" placeholder="Tối thiểu 8 ký tự..." /></div>
        <div class="form-group"><label class="form-label">Xác nhận mật khẩu mới</label><input class="form-input" type="password" id="mProfPasswordConfirm" placeholder="Nhập lại mật khẩu mới..." /></div>
      </div>
    `, `<button class="btn btn--secondary" onclick="Components.closeModal()">Hủy</button>
        <button class="btn btn--primary" onclick="App.saveProfile()">Lưu hồ sơ</button>`, 'modal--lg');
  },

  openSettingsModal() {
    Components.openModal('Cài đặt', `
      <div class="empty-state">
        <div class="empty-state__icon"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--clr-gray-400)" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></div>
        <div class="empty-state__title">Cài đặt hệ thống</div>
        <p style="color:var(--clr-gray-500);font-size:var(--fs-sm)">Tính năng đang được phát triển.</p>
      </div>
    `, `<button class="btn btn--primary" onclick="Components.closeModal()">Đóng</button>`);
  },

  async saveProfile() {
    const name = document.getElementById('mProfName').value.trim();
    const phone = document.getElementById('mProfPhone')?.value.trim() || '';
    const currentPwd = document.getElementById('mProfCurrentPwd').value;
    const newPass = document.getElementById('mProfPassword').value;
    const confirmPass = document.getElementById('mProfPasswordConfirm').value;

    if (!name) { Components.toast('Họ tên không được bỏ trống', 'warning'); return; }

    // Validate password change if user intends to change
    if (newPass || confirmPass || currentPwd) {
      if (!currentPwd) { Components.toast('Vui lòng nhập mật khẩu hiện tại', 'warning'); return; }
      if (newPass.length < 8) { Components.toast('Mật khẩu mới phải có ít nhất 8 ký tự', 'warning'); return; }
      if (newPass !== confirmPass) { Components.toast('Xác nhận mật khẩu không khớp', 'warning'); return; }
    }

    const profileData = { full_name: name };
    if (phone) profileData.phone = phone;

    const res = await DataService.updateProfile(profileData);
    if (res?.success) {
      // Update session with new user info
      const session = Auth.getSession();
      if (session) {
        session.user = { ...session.user, full_name: name, phone };
        localStorage.setItem(Auth.SESSION_KEY, JSON.stringify(session));
      }

      if (newPass && currentPwd) {
        const pwRes = await DataService.changePassword({
          current_password: currentPwd,
          password: newPass,
          password_confirmation: confirmPass,
        });
        if (!pwRes?.success) {
          Components.toast(pwRes?.message || 'Lỗi đổi mật khẩu. Kiểm tra lại mật khẩu hiện tại.', 'danger');
          return;
        }
        Components.closeModal();
        Components.toast('Đổi mật khẩu thành công! Đang tự động đăng xuất...', 'success');
        setTimeout(() => { Auth.logout(); App.showLogin(); }, 1500);
      } else {
        Components.closeModal();
        Components.toast('Cập nhật hồ sơ thành công!', 'success');
        // Update UI with new name
        const initials = Utils.initials(name);
        document.getElementById('sidebarAvatar').textContent = initials;
        document.getElementById('sidebarUserName').textContent = name;
        document.getElementById('headerAvatar').textContent = initials;
        document.getElementById('headerUserName').textContent = name.split(' ').pop();
      }
    } else {
      Components.toast(res?.message || 'Lỗi khi cập nhật hồ sơ', 'danger');
    }
  },

  openSettingsModal() {
    const isDark = document.body.classList.contains('dark-theme');
    Components.openModal('Cài đặt hệ thống', `
      <div class="form-group">
        <label class="form-label" style="display:flex;align-items:center;gap:0.75rem;cursor:pointer">
          <input type="checkbox" id="mSetDark" ${isDark ? 'checked' : ''} style="width:18px;height:18px;accent-color:var(--clr-primary-500)" />
          <span>Giao diện tối (Dark Mode)</span>
        </label>
      </div>
      <div class="form-group" style="margin-top:1rem">
        <label class="form-label">Ngôn ngữ hiển thị</label>
        <select class="form-input"><option>Tiếng Việt</option><option>English (US)</option></select>
      </div>
    `, `<button class="btn btn--secondary" onclick="Components.closeModal()">Đóng</button>
        <button class="btn btn--primary" onclick="App.saveSettings()">Lưu cài đặt</button>`);
  },

  saveSettings() {
    const isDark = document.getElementById('mSetDark').checked;
    if (isDark) {
      document.body.classList.add('dark-theme');
      localStorage.setItem('wf_dark_mode', 'true');
      Components.toast('Đã bật giao diện Dark Mode!', 'success');
    } else {
      document.body.classList.remove('dark-theme');
      localStorage.setItem('wf_dark_mode', 'false');
      Components.toast('Đã lưu cài đặt', 'success');
    }
    Components.closeModal();
  },

  openAiReportModal() {
    const today = new Date();
    const sevenDaysAgo = new Date();
    sevenDaysAgo.setDate(today.getDate() - 7);
    const startStr = sevenDaysAgo.toISOString().slice(0, 10);
    const endStr = today.toISOString().slice(0, 10);

    const savedApiKey = localStorage.getItem('gemini_api_key') || '';

    Components.openModal('Báo cáo Phân tích AI', `
      <style>
      .modal--80 { max-width: 80% !important; width: 80% !important; }
      @media (max-width: 768px) { .modal--80 { max-width: 95% !important; width: 95% !important; } }
      @media print {
        body * { visibility: hidden; }
        #aiReportContainer, #aiReportContainer * { visibility: visible; }
        #aiReportContainer {
          position: absolute; left: 0; top: 0; width: 100%; max-height: none !important;
          overflow: visible !important; background: white !important; padding: 0 !important; border: none !important;
        }
      }
      </style>
      <div class="form-group" style="margin-bottom:var(--space-4)">
        <p style="color:var(--clr-gray-500);font-size:var(--fs-sm);margin-bottom:var(--space-3)">Chọn khoảng thời gian để AI tổng hợp dữ liệu và đưa ra phân tích chi tiết.</p>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4);margin-bottom:var(--space-3)">
          <div>
            <label class="form-label">Từ ngày</label>
            <input type="date" class="form-input" id="aiStartDate" value="${startStr}" />
          </div>
          <div>
            <label class="form-label">Đến ngày</label>
            <input type="date" class="form-input" id="aiEndDate" value="${endStr}" />
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Google Gemini API Key <span style="color:var(--clr-danger-500)">*</span></label>
          <input type="password" class="form-input" id="aiApiKey" placeholder="Nhập API Key của bạn..." value="${savedApiKey}" />
          <div style="font-size:11px;color:var(--clr-gray-400);margin-top:4px">Khóa API sẽ được lưu tạm ở trình duyệt cho các lần sau.</div>
        </div>
      </div>
      <div id="aiReportContainer" style="display:none;background:#fff;padding:var(--space-4);border-radius:var(--radius-md);border:1px solid #e5e7eb;max-height:600px;overflow-y:auto;line-height:1.6">
      </div>
    `, `<button class="btn btn--secondary" onclick="Components.closeModal()">Đóng</button>
        <button class="btn btn--secondary" id="aiPrintBtn" style="display:none;align-items:center;gap:0.5rem" onclick="window.print()">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
          In PDF
        </button>
        <button class="btn btn--primary" id="aiGenerateBtn" onclick="App.generateAiReport()" style="display:flex;align-items:center;gap:0.5rem">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
          <span id="aiGenerateText">Tạo báo cáo</span>
        </button>`, 'modal--80');
  },

  async generateAiReport() {
    const start = document.getElementById('aiStartDate').value;
    const end = document.getElementById('aiEndDate').value;
    const apiKey = document.getElementById('aiApiKey').value.trim();
    const btn = document.getElementById('aiGenerateBtn');
    const txt = document.getElementById('aiGenerateText');
    const container = document.getElementById('aiReportContainer');

    if (!start || !end) { Components.toast('Vui lòng chọn đầy đủ thời gian', 'warning'); return; }
    if (start > end) { Components.toast('Ngày bắt đầu không được lớn hơn ngày kết thúc', 'warning'); return; }
    if (!apiKey) { Components.toast('Vui lòng nhập Google Gemini API Key', 'warning'); return; }

    localStorage.setItem('gemini_api_key', apiKey);

    btn.disabled = true;
    txt.textContent = 'Gemini đang phân tích...';
    container.style.display = 'block';
    container.innerHTML = `
      <style>
        @keyframes ai-shimmer { 0%{background-position:-400px 0} 100%{background-position:400px 0} }
        @keyframes ai-spin { to { transform: rotate(360deg); } }
        @keyframes ai-pulse { 0%,100%{opacity:1} 50%{opacity:.4} }
        .ai-shimmer-line { height:12px; border-radius:6px; background:linear-gradient(90deg,#f0effa 25%,#ddd8ff 50%,#f0effa 75%); background-size:400px 100%; animation:ai-shimmer 1.4s ease infinite; margin-bottom:12px; }
      </style>
      <div style="display:flex;flex-direction:column;align-items:center;padding:32px 24px;gap:20px">
        <div style="position:relative;width:56px;height:56px">
          <div style="position:absolute;inset:0;border-radius:50%;border:4px solid #f0effa"></div>
          <div style="position:absolute;inset:0;border-radius:50%;border:4px solid transparent;border-top-color:#4f46e5;animation:ai-spin 0.9s linear infinite"></div>
          <div style="position:absolute;inset:8px;border-radius:50%;background:linear-gradient(135deg,#4f46e5,#7c3aed);display:flex;align-items:center;justify-content:center">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
          </div>
        </div>
        <div style="text-align:center">
          <div style="font-weight:600;color:#1e1b4b;font-size:15px;margin-bottom:4px">Gemini AI đang phân tích dữ liệu...</div>
          <div style="color:#6b7280;font-size:13px;animation:ai-pulse 2s ease infinite">Vui lòng chờ trong giây lát</div>
        </div>
        <div style="width:100%;max-width:400px">
          <div class="ai-shimmer-line" style="width:100%"></div>
          <div class="ai-shimmer-line" style="width:80%"></div>
          <div class="ai-shimmer-line" style="width:90%"></div>
          <div class="ai-shimmer-line" style="width:65%;margin-bottom:20px"></div>
          <div class="ai-shimmer-line" style="width:100%"></div>
          <div class="ai-shimmer-line" style="width:85%"></div>
        </div>
      </div>`;

    try {
      const res = await Api.post('ai/weekly-report', { week_start: start, week_end: end, api_key: apiKey });
      btn.disabled = false;
      txt.textContent = 'Tạo lại báo cáo';

      if (res?.success) {
        let content = res.data?.result?.content || res.data?.result?.report || res.data?.result || res.data;
        if (typeof content === 'object') {
          content = `<pre style="white-space:pre-wrap">${JSON.stringify(content, null, 2)}</pre>`;
        }
        container.innerHTML = `<div class="anim-fade-in-up">${content}</div>`;
        document.getElementById('aiPrintBtn').style.display = 'flex';
        Components.toast('Đã tạo báo cáo thành công!', 'success');
        setTimeout(() => container.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 100);
      } else {
        const errMsg = res?.message || 'Có lỗi xảy ra khi tạo báo cáo';
        const isQuota = errMsg.toLowerCase().includes('quota') || errMsg.toLowerCase().includes('exceeded');
        container.innerHTML = `
          <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:20px 24px;font-family:system-ui,sans-serif">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">
              <div style="width:36px;height:36px;border-radius:50%;background:#fee2e2;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              </div>
              <div>
                <div style="font-weight:700;color:#991b1b;font-size:14px">${isQuota ? 'Hết hạn mức API (Quota Exceeded)' : 'Lỗi kết nối Gemini AI'}</div>
                <div style="color:#b91c1c;font-size:12px;margin-top:2px">${isQuota ? 'API Key đã vượt giới hạn miễn phí của Google' : errMsg.substring(0, 120)}</div>
              </div>
            </div>
            ${isQuota ? `<div style="background:#fff5f5;border-radius:8px;padding:12px 16px;font-size:13px;color:#7f1d1d;line-height:1.8">
              <strong>Để khắc phục, bạn có thể:</strong><br/>
              • Đợi vài phút rồi thử lại (rate limit tự reset)<br/>
              • Tạo thêm API Key mới tại <a href="https://aistudio.google.com/" target="_blank" style="color:#4f46e5;text-decoration:underline">aistudio.google.com</a><br/>
              • Bật billing trên Google Cloud để tăng giới hạn
            </div>` : ''}
          </div>`;
        Components.toast(isQuota ? 'Hết quota Gemini — xem hướng dẫn trong hộp báo cáo' : errMsg, 'danger');
      }
    } catch (e) {
      btn.disabled = false;
      txt.textContent = 'Tạo lại báo cáo';
      container.innerHTML = `
        <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:20px 24px;font-family:system-ui,sans-serif">
          <div style="font-weight:700;color:#991b1b;font-size:14px;margin-bottom:6px">Lỗi hệ thống</div>
          <div style="color:#b91c1c;font-size:13px">${e.message}</div>
        </div>`;
      Components.toast('Lỗi hệ thống', 'danger');
    }
  }
};


/* ═══ LEAVE PAGE ═══ */
const LeavePage = {
  _leaves: [],
  _pagination: {},

  render() {
    return `<div class="page-transition">
      <div class="page-header"><div class="page-header__info"><h1>Nghỉ phép</h1><p id="leaveSubtitle">Đang tải...</p></div>
      <div class="page-header__actions"><button class="btn btn--primary" onclick="LeavePage.openCreateModal()"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Tạo đơn</button></div></div>
      <div class="grid grid--3 stagger" style="margin-bottom:var(--space-6)" id="leaveStats"></div>
      <div class="card anim-fade-in-up" style="animation-delay:200ms">
        <div class="card__header"><span class="card__title">Đơn nghỉ phép</span></div>
        <div class="table-wrapper"><table class="table"><thead><tr><th>Nhân viên</th><th>Loại</th><th>Thời gian</th><th>Lý do</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody id="leaveTableBody">
          <tr><td colspan="6" style="text-align:center;padding:var(--space-8);color:var(--clr-gray-400)">Đang tải...</td></tr>
        </tbody></table></div>
      </div>
    </div>`;
  },
  async afterRender() { await this.loadData(); },

  async loadData() {
    const res = await DataService.getLeaveRequests();
    this._leaves = res.items || [];
    this._pagination = res.pagination || {};
    this.renderStats();
    this.renderTable();
  },

  renderStats() {
    const pending = this._leaves.filter(l => l.status === 'PENDING').length;
    const approved = this._leaves.filter(l => l.status === 'APPROVED').length;
    document.getElementById('leaveStats').innerHTML = `
      ${Components.statCard({ icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>', label: 'Chờ duyệt', value: pending, colorClass: 'stat-card__icon--warning' })}
      ${Components.statCard({ icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>', label: 'Đã duyệt', value: approved, colorClass: 'stat-card__icon--success' })}
      ${Components.statCard({ icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>', label: 'Tổng đơn', value: this._pagination.total || this._leaves.length, colorClass: 'stat-card__icon--primary' })}
    `;
    document.getElementById('leaveSubtitle').textContent = `${pending} đơn chờ duyệt`;
  },

  renderTable() {
    const isAdmin = Auth.getUser()?.role === 'ADMIN';
    const tbody = document.getElementById('leaveTableBody');
    if (!this._leaves.length) {
      tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><div class="empty-state__title">Không có đơn nghỉ phép</div></div></td></tr>';
      return;
    }
    tbody.innerHTML = this._leaves.map((l, i) => {
      const name = l.employee?.full_name || l.employee_name || '—';
      return `
      <tr class="anim-fade-in-up" style="animation-delay:${i * 60}ms">
        <td><div class="table__user"><div class="table__avatar">${Utils.initials(name === '—' ? '' : name)}</div><div class="table__name">${name}</div></div></td>
        <td>${l.leave_type || 'Nghỉ phép'}</td>
        <td>${Utils.formatDate(l.start_date)}${l.end_date && l.end_date !== l.start_date ? ' — ' + Utils.formatDate(l.end_date) : ''}</td>
        <td>${l.reason || ''}</td>
        <td>${Components.statusBadge(l.status)}</td>
        <td>
          ${isAdmin && l.status === 'PENDING'
          ? `<button class="btn btn--primary btn--sm" onclick="LeavePage.approve(${l.id})">Duyệt</button> <button class="btn btn--ghost btn--sm" onclick="LeavePage.openRejectModal(${l.id})">Từ chối</button>`
          : l.status === 'PENDING' && !isAdmin
            ? `<button class="btn btn--ghost btn--sm btn--danger" onclick="LeavePage.cancelLeave(${l.id})">Hủy đơn</button>`
            : '<span style="color:var(--clr-gray-400);font-size:var(--fs-sm)">Đã xử lý</span>'}
        </td>
      </tr>`;
    }).join('');
  },

  async approve(id) {
    const res = await DataService.approveLeave(id);
    if (res?.success) { await this.loadData(); Components.toast('Đã duyệt đơn!', 'success'); }
    else Components.toast(res?.message || 'Lỗi', 'danger');
  },

  async reject(id) {
    const reason = prompt('Nhập lý do từ chối:');
    if (reason === null) return;
    const res = await DataService.rejectLeave(id, reason);
    if (res?.success) { await this.loadData(); Components.toast('Đã từ chối đơn!', 'success'); }
    else Components.toast(res?.message || 'Lỗi', 'danger');
  },

  openRejectModal(id) {
    Components.openModal('Từ chối đơn nghỉ phép', `
      <div class="form-group"><label class="form-label">Lý do từ chối *</label><textarea class="form-input" id="mRejectReason" rows="3" placeholder="Nhập lý do từ chối..."></textarea></div>`,
      `<button class="btn btn--secondary" onclick="Components.closeModal()">Đồng</button>
       <button class="btn btn--danger" onclick="LeavePage.doReject(${id})">Xác nhận từ chối</button>`);
  },

  async doReject(id) {
    const reason = document.getElementById('mRejectReason')?.value?.trim();
    if (!reason) { Components.toast('Vui lòng nhập lý do từ chối', 'warning'); return; }
    const res = await DataService.rejectLeave(id, reason);
    if (res?.success) {
      Components.closeModal();
      await this.loadData();
      Components.toast('Đã từ chối đơn nghỉ phép!', 'success');
    } else {
      Components.toast(res?.message || 'Lỗi khi từ chối', 'danger');
    }
  },

  async cancelLeave(id) {
    Components.confirm('Hủy đơn nghỉ phép', 'Bạn có chắc muốn hủy đơn nghỉ phép này?', async () => {
      const res = await DataService.cancelLeave(id);
      if (res?.success) {
        await this.loadData();
        Components.toast('Đã hủy đơn nghỉ phép!', 'success');
      } else {
        Components.toast(res?.message || 'Lỗi khi hủy đơn', 'danger');
      }
    }, 'Hủy đơn', 'danger');
  },

  async openCreateModal() {
    let empSelectHtml = '';
    const session = Auth.getSession();
    if (session?.user?.role === 'ADMIN') {
      const res = await DataService.getEmployees({ per_page: 100 });
      const emps = res?.items || [];
      const empOpts = emps.map(e => `<option value="${e.id}">${e.full_name || e.name} (${e.employee_code})</option>`).join('');
      empSelectHtml = `<div class="form-group"><label class="form-label">Người làm đơn *</label><select class="form-input" id="mLeaveEmp">${empOpts}</select></div>`;
    }

    Components.openModal('Tạo đơn nghỉ phép', `
      ${empSelectHtml}
      <div class="form-group"><label class="form-label">Loại nghỉ *</label><select class="form-input" id="mLeaveType"><option value="ANNUAL">Phép năm</option><option value="SICK">Nghỉ ốm</option><option value="UNPAID">Nghỉ không lương</option></select></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)"><div class="form-group"><label class="form-label">Từ ngày *</label><input type="date" id="mLeaveStart" class="form-input" /></div><div class="form-group"><label class="form-label">Đến ngày *</label><input type="date" id="mLeaveEnd" class="form-input" /></div></div>
      <div class="form-group"><label class="form-label">Lý do *</label><textarea id="mLeaveReason" class="form-input" rows="3" placeholder="Mô tả lý do nghỉ phép..."></textarea></div>`,
      `<button class="btn btn--secondary" onclick="Components.closeModal()">Hủy</button><button class="btn btn--primary" onclick="LeavePage.createLeave()">Gửi đơn</button>`);
  },

  async createLeave() {
    const leave_type = document.getElementById('mLeaveType')?.value;
    const start = document.getElementById('mLeaveStart')?.value;
    const end = document.getElementById('mLeaveEnd')?.value;
    const reason = document.getElementById('mLeaveReason')?.value?.trim();
    const empId = document.getElementById('mLeaveEmp')?.value;

    if (!leave_type || !start || !end || !reason) { Components.toast('Vui lòng nhập đủ thông tin', 'warning'); return; }
    if (end < start) { Components.toast('Ngày kết thúc phải sau ngày bắt đầu', 'warning'); return; }

    const data = { leave_type, start_date: start, end_date: end, reason };
    if (empId) data.employee_id = empId;

    const res = await DataService.createLeaveRequest(data);
    if (res?.success) { Components.closeModal(); await this.loadData(); Components.toast('Đã gửi đơn nghỉ phép!', 'success'); }
    else Components.toast(res?.message || 'Lỗi gửi đơn', 'danger');
  }
};

/* ═══ AUDIT PAGE ═══ */
const AuditPage = {
  _filterAction: '',
  _logs: [],

  render() {
    return `<div class="page-transition">
      <div class="page-header"><div class="page-header__info"><h1>Audit Log</h1><p>Lịch sử hoạt động hệ thống</p></div></div>
      <div class="card anim-fade-in-up">
        <div class="card__header"><div style="display:flex;gap:var(--space-3)"><input type="date" class="form-input" style="width:160px" /><input class="form-input" placeholder="Lọc theo action..." style="width:200px" id="auditFilter" /></div></div>
        <div class="table-wrapper"><table class="table"><thead><tr><th>Hành động</th><th>Người thực hiện</th><th>Đối tượng</th><th>Thời gian</th><th>Chi tiết</th></tr></thead><tbody id="auditBody">
          <tr><td colspan="5" style="text-align:center;padding:var(--space-8);color:var(--clr-gray-400)">Đang tải...</td></tr>
        </tbody></table></div>
      </div></div>`;
  },
  async afterRender() {
    document.getElementById('auditFilter')?.addEventListener('input', Utils.debounce(e => { this._filterAction = e.target.value.toLowerCase(); this.renderTable(); }, 250));
    const res = await DataService.getAuditLogs();
    this._logs = res.items || [];
    this.renderTable();
  },
  renderTable() {
    let data = this._logs;
    if (this._filterAction) data = data.filter(l => (l.action || '').toLowerCase().includes(this._filterAction) || (l.actor_name || l.user?.full_name || '').toLowerCase().includes(this._filterAction));

    const tbody = document.getElementById('auditBody');
    if (!data.length) {
      tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><div class="empty-state__title">Không tìm thấy logs</div></div></td></tr>';
      return;
    }

    tbody.innerHTML = data.map((l, i) => `
      <tr class="anim-fade-in-up" style="animation-delay:${i * 30}ms">
        <td><code style="font-size:var(--fs-xs);color:var(--clr-primary-600);background:var(--clr-primary-50);padding:2px 8px;border-radius:var(--radius-sm)">${l.action}</code></td>
        <td style="font-weight:var(--fw-medium)">${l.actor_name || l.user?.full_name || 'Hệ thống'}</td>
        <td>${l.related_entity_type || ''} #${l.related_entity_id || ''}</td>
        <td style="font-size:var(--fs-xs);color:var(--clr-gray-500)">${Utils.timeAgo(l.created_at)}</td>
        <td style="font-size:var(--fs-xs);color:var(--clr-gray-500)">${l.description || l.title || ''}</td>
      </tr>`).join('');
  },
};

/* ── Bootstrap ────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => App.init());
