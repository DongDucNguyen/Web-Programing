/* ──────────────────────────────────────────────
   Employees Page — Full CRUD via API
   ────────────────────────────────────────────── */

const EmployeesPage = {
  _filter: { search: '', department: '' },
  _data: [],
  _pagination: { current_page: 1, total: 0, last_page: 1, per_page: 15 },

  render() {
    return `
      <div class="page-transition">
        <div class="page-header">
          <div class="page-header__info">
            <h1>Quản lý nhân viên</h1>
            <p id="empSubtitle">Đang tải...</p>
          </div>
          <div class="page-header__actions">
            <button class="btn btn--secondary" onclick="EmployeesPage.exportCSV()">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
              Xuất Excel
            </button>
            <button class="btn btn--primary" onclick="EmployeesPage.openAddModal()">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
              Thêm nhân viên
            </button>
          </div>
        </div>
        <div class="card anim-fade-in-up">
          <div class="card__header">
            <div style="display:flex;gap:var(--space-3);align-items:center">
              <input class="form-input" placeholder="Tìm kiếm nhân viên..." style="width:280px" id="empSearch" />
              <select class="form-input" style="width:160px" id="empDeptFilter">
                <option value="">Tất cả phòng ban</option>
                <option>IT</option><option>HR</option><option>Operations</option><option>Finance</option>
              </select>
            </div>
          </div>
          <div class="table-wrapper"><table class="table"><thead><tr><th>Nhân viên</th><th>Mã NV</th><th>Phòng ban</th><th>Chức vụ</th><th>Lương cơ bản</th><th>Trạng thái</th><th style="width:100px">Thao tác</th></tr></thead><tbody id="empTableBody"><tr><td colspan="7" style="text-align:center;padding:var(--space-8);color:var(--clr-gray-400)">Đang tải dữ liệu...</td></tr></tbody></table></div>
          <div class="card__footer" style="display:flex;align-items:center;justify-content:space-between">
            <span style="font-size:var(--fs-sm);color:var(--clr-gray-500)" id="empCount"></span>
            <div style="display:flex;gap:var(--space-2)" id="empPagination"></div>
          </div>
        </div>
      </div>`;
  },

  async afterRender() {
    await this.loadData();
    document.getElementById('empSearch').addEventListener('input', Utils.debounce(e => { this._filter.search = e.target.value; this.loadData(1); }, 400));
    document.getElementById('empDeptFilter').addEventListener('change', e => { this._filter.department = e.target.value; this.loadData(1); });
  },

  async loadData(page = 1) {
    const params = { page, per_page: 15 };
    if (this._filter.search) params.search = this._filter.search;
    if (this._filter.department) params.department = this._filter.department;
    params.role = 'EMPLOYEE';

    const result = await DataService.getEmployees(params);
    this._data = result.items || [];
    this._pagination = result.pagination || this._pagination;
    this.renderTable();
  },

  renderTable() {
    const data = this._data;
    const tbody = document.getElementById('empTableBody');
    if (!data.length) {
      tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><div class="empty-state__title">Không tìm thấy nhân viên</div></div></td></tr>';
    } else {
      tbody.innerHTML = data.map((emp, i) => `
        <tr class="anim-fade-in-up" style="animation-delay:${i*40}ms">
          <td><div class="table__user"><div class="table__avatar">${Utils.initials(emp.full_name || emp.name || '')}</div><div><div class="table__name">${emp.full_name || emp.name || ''}</div><div class="table__sub">${emp.email || ''}</div></div></div></td>
          <td><code style="font-size:var(--fs-xs);color:var(--clr-primary-600);background:var(--clr-primary-50);padding:2px 8px;border-radius:var(--radius-sm)">${emp.employee_code || ''}</code></td>
          <td>${emp.department || '—'}</td><td>${emp.position || '—'}</td>
          <td style="font-weight:var(--fw-medium)">${Utils.formatCurrency(emp.base_salary || 0)}</td>
          <td>${Components.statusBadge(emp.status || 'ACTIVE')}</td>
          <td><div class="table__actions">
            <button class="btn btn--ghost btn--icon btn--sm" title="Sửa" onclick="EmployeesPage.openEditModal(${emp.id})"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></button>
            <button class="btn btn--ghost btn--icon btn--sm" title="${emp.status==='ACTIVE'?'Khóa':'Mở khóa'}" onclick="EmployeesPage.toggleLock(${emp.id})"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="${emp.status==='ACTIVE'?'var(--clr-warning)':'var(--clr-success)'}" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></button>
            <button class="btn btn--ghost btn--icon btn--sm" title="Xóa" onclick="EmployeesPage.deleteEmployee(${emp.id})"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--clr-danger)" stroke-width="2"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></button>
          </div></td>
        </tr>
      `).join('');
    }

    // Update count & subtitle
    const p = this._pagination;
    document.getElementById('empCount').textContent = `Hiển thị ${data.length} / ${p.total} nhân viên`;
    document.getElementById('empSubtitle').textContent = `Danh sách ${p.total} nhân viên trong hệ thống`;

    // Pagination
    const pagDiv = document.getElementById('empPagination');
    if (p.last_page > 1) {
      let btns = `<button class="btn btn--ghost btn--sm" ${p.current_page<=1?'disabled':''} onclick="EmployeesPage.loadData(${p.current_page-1})">← Trước</button>`;
      for (let i = 1; i <= p.last_page; i++) {
        btns += `<button class="btn ${i===p.current_page?'btn--primary':'btn--ghost'} btn--sm" onclick="EmployeesPage.loadData(${i})">${i}</button>`;
      }
      btns += `<button class="btn btn--ghost btn--sm" ${p.current_page>=p.last_page?'disabled':''} onclick="EmployeesPage.loadData(${p.current_page+1})">Sau →</button>`;
      pagDiv.innerHTML = btns;
    } else {
      pagDiv.innerHTML = '';
    }
  },

  openAddModal() {
    Components.openModal('Thêm nhân viên mới', `
      <div class="form-group"><label class="form-label">Họ tên *</label><input class="form-input" id="mEmpName" placeholder="Nguyễn Văn A" /></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)">
        <div class="form-group"><label class="form-label">Email *</label><input class="form-input" id="mEmpEmail" type="email" placeholder="a.nguyen@company.com" /></div>
        <div class="form-group"><label class="form-label">Mã NV *</label><input class="form-input" id="mEmpCode" placeholder="EMP001" /></div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)">
        <div class="form-group"><label class="form-label">Phòng ban</label><select class="form-input" id="mEmpDept"><option>IT</option><option>HR</option><option>Operations</option><option>Finance</option></select></div>
        <div class="form-group"><label class="form-label">Chức vụ</label><input class="form-input" id="mEmpPos" placeholder="Developer" /></div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)">
        <div class="form-group"><label class="form-label">Lương cơ bản</label><input class="form-input" id="mEmpSalary" type="number" placeholder="15000000" /></div>
        <div class="form-group"><label class="form-label">Mật khẩu *</label><input class="form-input" id="mEmpPassword" type="password" value="password123" /></div>
      </div>`,
      `<button class="btn btn--secondary" onclick="Components.closeModal()">Hủy</button>
       <button class="btn btn--primary" onclick="EmployeesPage.addEmployee()">Thêm nhân viên</button>`
    );
  },

  async addEmployee() {
    const name = document.getElementById('mEmpName')?.value?.trim();
    const email = document.getElementById('mEmpEmail')?.value?.trim();
    const code = document.getElementById('mEmpCode')?.value?.trim() || ('EMP' + Date.now().toString().slice(-4));
    if (!name || !email) { Components.toast('Vui lòng nhập đầy đủ họ tên và email', 'warning'); return; }

    const data = {
      full_name: name,
      email,
      employee_code: code,
      department: document.getElementById('mEmpDept').value,
      position: document.getElementById('mEmpPos')?.value || '',
      base_salary: parseInt(document.getElementById('mEmpSalary')?.value) || 15000000,
      password: document.getElementById('mEmpPassword')?.value || 'password123',
      password_confirmation: document.getElementById('mEmpPassword')?.value || 'password123',
    };

    const res = await DataService.createEmployee(data);
    if (res?.success) {
      Components.closeModal();
      await this.loadData();
      Components.toast(`Đã thêm nhân viên ${name} thành công!`, 'success');
    } else {
      Components.toast(res?.message || 'Lỗi khi thêm nhân viên', 'danger');
    }
  },

  openEditModal(id) {
    const emp = this._data.find(e => e.id === id);
    if (!emp) return;
    Components.openModal(`Chỉnh sửa — ${emp.full_name || emp.name}`, `
      <div class="form-group"><label class="form-label">Họ tên</label><input class="form-input" id="mEditName" value="${emp.full_name || emp.name || ''}" /></div>
      <div class="form-group"><label class="form-label">Email</label><input class="form-input" id="mEditEmail" type="email" value="${emp.email || ''}" /></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)">
        <div class="form-group"><label class="form-label">Phòng ban</label><select class="form-input" id="mEditDept">${['IT','HR','Operations','Finance'].map(d=>`<option ${d===(emp.department||'')?'selected':''}>${d}</option>`).join('')}</select></div>
        <div class="form-group"><label class="form-label">Chức vụ</label><input class="form-input" id="mEditPos" value="${emp.position||''}" /></div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)">
        <div class="form-group"><label class="form-label">Lương cơ bản</label><input class="form-input" id="mEditSalary" type="number" value="${emp.base_salary||0}" /></div>
        <div class="form-group"><label class="form-label">Mật khẩu mới</label><input class="form-input" id="mEditPassword" type="password" placeholder="Để trống nếu không đổi" /></div>
      </div>`,
      `<button class="btn btn--secondary" onclick="Components.closeModal()">Hủy</button>
       <button class="btn btn--primary" onclick="EmployeesPage.saveEdit(${id})">Lưu thay đổi</button>`
    );
  },

  async saveEdit(id) {
    const data = {
      full_name: document.getElementById('mEditName').value.trim(),
      email: document.getElementById('mEditEmail').value.trim(),
      department: document.getElementById('mEditDept').value,
      position: document.getElementById('mEditPos').value,
      base_salary: parseInt(document.getElementById('mEditSalary').value) || 0,
    };
    
    const newPassword = document.getElementById('mEditPassword')?.value;
    if (newPassword) {
      data.password = newPassword;
      data.password_confirmation = newPassword;
    }

    const res = await DataService.updateEmployee(id, data);
    if (res?.success) {
      Components.closeModal();
      await this.loadData(this._pagination.current_page);
      Components.toast(`Đã cập nhật ${data.full_name}`, 'success');
    } else {
      Components.toast(res?.message || 'Lỗi khi cập nhật', 'danger');
    }
  },

  toggleLock(id) {
    const emp = this._data.find(e => e.id === id);
    if (!emp) return;
    const action = emp.status === 'ACTIVE' ? 'khóa' : 'mở khóa';
    Components.confirm(`Xác nhận ${action}`, `Bạn có chắc muốn ${action} tài khoản <strong>${emp.full_name || emp.name}</strong>?`, async () => {
      const res = emp.status === 'ACTIVE' 
        ? await DataService.lockEmployee(id, `Admin khóa tài khoản`)
        : await DataService.unlockEmployee(id, `Admin mở khóa tài khoản`);
      if (res?.success) {
        await this.loadData(this._pagination.current_page);
        Components.toast(`Đã ${action} tài khoản ${emp.full_name || emp.name}`, res.data?.user?.status === 'ACTIVE' ? 'success' : 'warning');
      } else {
        Components.toast(res?.message || 'Lỗi', 'danger');
      }
    }, emp.status === 'ACTIVE' ? 'Khóa' : 'Mở khóa');
  },

  deleteEmployee(id) {
    const emp = this._data.find(e => e.id === id);
    if (!emp) return;
    
    Components.confirm('Xóa nhân viên', `Bạn có chắc chắn muốn xóa nhân viên <strong>${emp.full_name || emp.name}</strong> vĩnh viễn? Hành động này không thể hoàn tác.`, () => {
      
      // =========================================================================
      // Khai báo một hàm mô phỏng jQuery AJAX (để không cần cài thư viện nặng)
      const $ = {
        ajax: function(options) {
          var xhr = new XMLHttpRequest();
          xhr.open(options.type || "GET", options.url, true);
          if (options.headers) {
            for (var key in options.headers) {
              xhr.setRequestHeader(key, options.headers[key]);
            }
          }
          xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
              if (xhr.status >= 200 && xhr.status < 300) {
                if (options.success) options.success(xhr.responseText);
              } else {
                if (options.error) options.error(xhr);
              }
            }
          };
          xhr.send();
        }
      };

      // ĐÂY LÀ ĐOẠN GỌI AJAX XÓA NHÂN VIÊN
      var session = Auth.getSession();
      
      $.ajax({
        url: "http://127.0.0.1:8000/api/employees/" + id,
        type: "DELETE",
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json",
          "Authorization": session && session.token ? "Bearer " + session.token : ""
        },
        success: async function(response) {
          await EmployeesPage.loadData(EmployeesPage._pagination.current_page);
          Components.toast(`Đã xóa nhân viên ${emp.full_name || emp.name}`, 'success');
        },
        error: function(err) {
          Components.toast('Lỗi khi xóa nhân viên qua AJAX', 'danger');
        }
      });
      // =========================================================================

    }, 'Xóa', 'danger');
  },

  async exportCSV() {
    try {
      Components.toast('Đang chuẩn bị file xuất, vui lòng chờ...', 'info');

      // Lấy toàn bộ danh sách nhân viên (tối đa 1000)
      const params = { page: 1, per_page: 1000 };
      if (this._filter.search)     params.search = this._filter.search;
      if (this._filter.department) params.department = this._filter.department;
      const result = await DataService.getEmployees(params);
      const data   = result.items || [];

      if (!data.length) {
        Components.toast('Không có dữ liệu để xuất', 'warning');
        return;
      }

      // Helper: bọc giá trị bằng dấu " để an toàn với dấu phẩy / xuống dòng
      const q = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;

      const headers = ['Mã NV', 'Họ tên', 'Email', 'Phòng ban', 'Chức vụ', 'Lương cơ bản', 'Trạng thái'];
      const rows = data.map(emp => [
        q(emp.employee_code || ''),
        q(emp.full_name || emp.name || ''),
        q(emp.email || ''),
        q(emp.department || ''),
        q(emp.position || ''),
        q(emp.base_salary || 0),
        q(emp.status || ''),
      ]);

      const csv  = [headers.map(q), ...rows].map(r => r.join(',')).join('\r\n');
      const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
      const a    = document.createElement('a');
      a.href     = URL.createObjectURL(blob);
      a.download = `danh_sach_nhan_vien_${new Date().toISOString().slice(0, 10)}.csv`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(a.href);

      Components.toast(`Đã xuất file CSV thành công (${data.length} nhân viên)!`, 'success');
    } catch (e) {
      console.error('[exportCSV]', e);
      Components.toast('Lỗi khi xuất file CSV', 'danger');
    }
  },
};
