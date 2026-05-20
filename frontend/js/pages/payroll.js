/* ──────────────────────────────────────────────
   Payroll Page — Real API
   ────────────────────────────────────────────── */

const PayrollPage = {
  _periods: [],
  _pagination: {},

  _myPayslips: [],

  render() {
    const isEmployee = Auth.getUser()?.role !== 'ADMIN';
    if (isEmployee) {
      return `
        <div class="page-transition">
          <div class="page-header">
            <div class="page-header__info"><h1>Phiếu lương của tôi</h1><p id="paySubtitle">Đang tải...</p></div>
          </div>
          <div class="grid grid--3 stagger" style="margin-bottom:var(--space-6)" id="payStats"></div>
          <div class="card anim-fade-in-up" style="animation-delay:200ms">
            <div class="card__header"><span class="card__title">Lịch sử phiếu lương</span></div>
            <div class="table-wrapper"><table class="table"><thead><tr><th>Kỳ lương</th><th>Giai đoạn</th><th>Lương cơ bản</th><th>Tăng ca</th><th>Khấu trừ</th><th>Thực nhận</th></tr></thead><tbody id="payrollTableBody"><tr><td colspan="6" style="text-align:center;padding:var(--space-8);color:var(--clr-gray-400)">Đang tải...</td></tr></tbody></table></div>
          </div>
        </div>`;
    }
    return `
      <div class="page-transition">
        <div class="page-header">
          <div class="page-header__info"><h1>Bảng lương</h1><p id="paySubtitle">Đang tải...</p></div>
          <div class="page-header__actions"><button class="btn btn--primary" onclick="PayrollPage.openCreateModal()"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Tạo kỳ lương</button></div>
        </div>
        <div class="grid grid--3 stagger" style="margin-bottom:var(--space-6)" id="payStats"></div>
        <div class="card anim-fade-in-up" style="animation-delay:200ms">
          <div class="card__header"><span class="card__title">Danh sách kỳ lương</span></div>
          <div class="table-wrapper"><table class="table"><thead><tr><th>Kỳ lương</th><th>Giai đoạn</th><th>Nhân viên</th><th>Tổng chi phí</th><th>Trạng thái</th><th style="width:200px">Thao tác</th></tr></thead><tbody id="payrollTableBody"><tr><td colspan="6" style="text-align:center;padding:var(--space-8);color:var(--clr-gray-400)">Đang tải...</td></tr></tbody></table></div>
        </div>
      </div>`;
  },

  async afterRender() {
    if (Auth.getUser()?.role !== 'ADMIN') {
      await this.loadMyPayroll();
    } else {
      await this.loadData();
    }
  },

  async loadMyPayroll() {
    const res = await DataService.getMyPayroll();
    this._myPayslips = res?.items || res?.data || [];
    this.renderMyPayrollStats();
    this.renderMyPayrollTable();
  },

  renderMyPayrollStats() {
    const items = this._myPayslips;
    const totalNet = items.reduce((s, i) => s + (parseFloat(i.final_amount) || 0), 0);
    const latest = items[0];
    document.getElementById('payStats').innerHTML = [
      Components.statCard({ icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>', label: 'Tổng đã nhận', value: totalNet, colorClass: 'stat-card__icon--primary' }),
      Components.statCard({ icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>', label: 'Số phiếu lương', value: items.length, colorClass: 'stat-card__icon--success' }),
      Components.statCard({ icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>', label: 'Lương gần nhất', value: latest ? parseFloat(latest.final_amount) || 0 : 0, colorClass: 'stat-card__icon--warning' }),
    ].join('');
    document.getElementById('paySubtitle').textContent = `${items.length} phiếu lương của bạn`;
  },

  renderMyPayrollTable() {
    const tbody = document.getElementById('payrollTableBody');
    if (!this._myPayslips.length) {
      tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><div class="empty-state__title">Chưa có phiếu lương</div><p style="color:var(--clr-gray-500);font-size:var(--fs-sm)">Phiếu lương sẽ xuất hiện sau khi kỳ lương được publish</p></div></td></tr>';
      return;
    }
    tbody.innerHTML = this._myPayslips.map((item, i) => `
      <tr class="anim-fade-in-up" style="animation-delay:${i*60}ms; cursor: pointer; transition: background 0.2s;" onclick="PayrollPage.viewMyPayslipDetails(${item.id})" onmouseover="this.style.background='var(--clr-gray-50)'" onmouseout="this.style.background='transparent'">
        <td><strong>${item.parent?.name || item.name || '—'}</strong></td>
        <td style="font-size:var(--fs-sm);color:var(--clr-gray-500)">${(item.period_start && item.period_end) ? Utils.formatDate(item.period_start) + ' — ' + Utils.formatDate(item.period_end) : '—'}</td>
        <td>${Utils.formatCurrency(item.base_amount || 0)}</td>
        <td style="color:var(--clr-success-600)">${Utils.formatCurrency(item.overtime_amount || 0)}</td>
        <td style="color:var(--clr-danger-600)">-${Utils.formatCurrency(item.deduction_amount || 0)}</td>
        <td style="font-weight:var(--fw-bold);color:var(--clr-primary-700)">${Utils.formatCurrency(item.final_amount || 0)}</td>
      </tr>`).join('');
  },

  viewMyPayslipDetails(id) {
    const item = this._myPayslips.find(x => x.id === id);
    if (!item) return;

    const snap = item.calculation_snapshot_json || {};
    const title = item.parent?.name || item.name || 'Phiếu lương';
    const period = (item.period_start && item.period_end) 
      ? Utils.formatDate(item.period_start) + ' — ' + Utils.formatDate(item.period_end) 
      : 'Không xác định';

    Components.openModal(`Chi tiết: ${title}`, `
      <div style="margin-bottom:var(--space-4);padding-bottom:var(--space-3);border-bottom:1px dashed var(--clr-gray-200)">
        <div style="font-size:var(--fs-sm);color:var(--clr-gray-500);margin-bottom:4px">Giai đoạn</div>
        <div style="font-weight:var(--fw-medium)">${period}</div>
      </div>
      
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4);margin-bottom:var(--space-4)">
        <div class="card" style="padding:var(--space-3);background:var(--clr-gray-50);box-shadow:none">
          <div style="font-size:var(--fs-sm);color:var(--clr-gray-500)">Ngày làm việc</div>
          <div style="font-weight:var(--fw-bold);font-size:var(--fs-lg);color:var(--clr-gray-900)">${snap.work_days || 0} ngày</div>
        </div>
        <div class="card" style="padding:var(--space-3);background:var(--clr-gray-50);box-shadow:none">
          <div style="font-size:var(--fs-sm);color:var(--clr-gray-500)">Giờ làm việc</div>
          <div style="font-weight:var(--fw-bold);font-size:var(--fs-lg);color:var(--clr-gray-900)">${((snap.total_worked_minutes || 0)/60).toFixed(1)} giờ</div>
        </div>
        <div class="card" style="padding:var(--space-3);background:var(--clr-gray-50);box-shadow:none">
          <div style="font-size:var(--fs-sm);color:var(--clr-gray-500)">Tăng ca</div>
          <div style="font-weight:var(--fw-bold);font-size:var(--fs-lg);color:var(--clr-gray-900)">${((snap.total_overtime_minutes || 0)/60).toFixed(1)} giờ</div>
        </div>
        <div class="card" style="padding:var(--space-3);background:var(--clr-gray-50);box-shadow:none">
          <div style="font-size:var(--fs-sm);color:var(--clr-gray-500)">Đi trễ / Về sớm</div>
          <div style="font-weight:var(--fw-bold);font-size:var(--fs-lg);color:var(--clr-danger-600)">${snap.total_late_minutes || 0} phút</div>
        </div>
      </div>

      <div class="table-wrapper">
        <table class="table" style="margin:0">
          <tbody>
            <tr><td>Lương cơ bản</td><td style="text-align:right;font-weight:var(--fw-medium)">${Utils.formatCurrency(item.base_amount || 0)}</td></tr>
            <tr><td>Phụ cấp</td><td style="text-align:right;font-weight:var(--fw-medium)">${Utils.formatCurrency(item.allowance_amount || 0)}</td></tr>
            <tr><td>Lương tăng ca</td><td style="text-align:right;font-weight:var(--fw-medium);color:var(--clr-success-600)">+ ${Utils.formatCurrency(item.overtime_amount || 0)}</td></tr>
            <tr><td>Khấu trừ (đi trễ, vắng mặt)</td><td style="text-align:right;font-weight:var(--fw-medium);color:var(--clr-danger-600)">- ${Utils.formatCurrency(item.deduction_amount || 0)}</td></tr>
            <tr style="background:var(--clr-primary-50)">
              <td style="font-weight:var(--fw-bold);color:var(--clr-primary-900)">THỰC NHẬN</td>
              <td style="text-align:right;font-weight:var(--fw-bold);color:var(--clr-primary-700);font-size:var(--fs-lg)">${Utils.formatCurrency(item.final_amount || 0)}</td>
            </tr>
          </tbody>
        </table>
      </div>
    `, '<button class="btn btn--primary" onclick="Components.closeModal()">Đóng</button>');
  },

  async loadData(page = 1) {
    const result = await DataService.getPayrollPeriods({ page, per_page: 20 });
    this._periods = result.items || [];
    this._pagination = result.pagination || {};
    this.renderStats();
    this.renderTable();
  },

  renderStats() {
    const periods = this._periods;
    const totalAmount = periods.reduce((s, p) => s + (parseFloat(p.final_amount) || 0), 0);
    const totalEmps = periods.reduce((s, p) => s + (p.children_count || 0), 0);
    document.getElementById('payStats').innerHTML = [
      Components.statCard({ icon:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>', label:'Tổng lương', value: totalAmount, colorClass:'stat-card__icon--primary' }),
      Components.statCard({ icon:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>', label:'Kỳ lương', value: periods.length, colorClass:'stat-card__icon--success' }),
      Components.statCard({ icon:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>', label:'Đã publish', value: periods.filter(p=>p.status==='PUBLISHED').length, colorClass:'stat-card__icon--warning' }),
    ].join('');
    document.getElementById('paySubtitle').textContent = `Quản lý ${this._pagination.total || periods.length} kỳ lương`;
  },

  renderTable() {
    const tbody = document.getElementById('payrollTableBody');
    if (!this._periods.length) {
      tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><div class="empty-state__title">Chưa có kỳ lương nào</div></div></td></tr>';
      return;
    }
    tbody.innerHTML = this._periods.map((p, i) => `
      <tr class="anim-fade-in-up" style="animation-delay:${i*60}ms">
        <td><strong>${p.name || ''}</strong></td>
        <td>${Utils.formatDate(p.period_start)} — ${Utils.formatDate(p.period_end)}</td>
        <td>${p.children_count || 0} người</td>
        <td style="font-weight:var(--fw-semibold);color:var(--clr-primary-700)">${p.final_amount>0?Utils.formatCurrency(p.final_amount):'—'}</td>
        <td>${Components.statusBadge(p.status)}</td>
        <td><div style="display:flex;gap:var(--space-2)">
          ${p.status==='DRAFT'?`<button class="btn btn--primary btn--sm" onclick="PayrollPage.calculate(${p.id})">Tính lương</button><button class="btn btn--ghost btn--sm" style="color:var(--clr-danger)" onclick="PayrollPage.deletePeriod(${p.id})">Xóa</button>`:''} 
          ${p.status==='CALCULATED'?`<button class="btn btn--primary btn--sm" onclick="PayrollPage.publish(${p.id})">Publish</button><button class="btn btn--ghost btn--sm" onclick="PayrollPage.viewItems(${p.id})">Chi tiết</button><button class="btn btn--ghost btn--sm" style="color:var(--clr-danger)" onclick="PayrollPage.deletePeriod(${p.id})">Xóa</button>`:''} 
          ${p.status==='PUBLISHED'?`<button class="btn btn--ghost btn--sm" onclick="PayrollPage.viewItems(${p.id})">Xem phiếu lương</button><button class="btn btn--ghost btn--sm" style="color:var(--clr-danger)" onclick="PayrollPage.unpublish(${p.id})">Hủy xuất</button>`:''}
        </div></td>
      </tr>
    `).join('');
  },

  openCreateModal() {
    Components.openModal('Tạo kỳ lương mới', `
      <div class="form-group"><label class="form-label">Tên kỳ lương *</label><input class="form-input" id="mPayName" placeholder="Tháng 6/2026" /></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)">
        <div class="form-group"><label class="form-label">Từ ngày *</label><input type="date" class="form-input" id="mPayStart" /></div>
        <div class="form-group"><label class="form-label">Đến ngày *</label><input type="date" class="form-input" id="mPayEnd" /></div>
      </div>`,
      `<button class="btn btn--secondary" onclick="Components.closeModal()">Hủy</button>
       <button class="btn btn--primary" onclick="PayrollPage.createPeriod()">Tạo</button>`);
  },

  async createPeriod() {
    const name = document.getElementById('mPayName')?.value?.trim();
    const start = document.getElementById('mPayStart')?.value;
    const end = document.getElementById('mPayEnd')?.value;
    if (!name || !start || !end) { Components.toast('Vui lòng nhập đầy đủ thông tin','warning'); return; }

    const res = await DataService.createPayrollPeriod({ name, period_start: start, period_end: end });
    if (res?.success) {
      Components.closeModal();
      await this.loadData();
      Components.toast(`Đã tạo kỳ lương "${name}"`, 'success');
    } else {
      Components.toast(res?.message || 'Lỗi khi tạo kỳ lương', 'danger');
    }
  },

  async calculate(id) {
    Components.toast('Đang tính lương...', 'info');
    const res = await DataService.calculatePayroll(id);
    if (res?.success) {
      await this.loadData();
      Components.toast('Đã tính lương thành công!', 'success');
    } else {
      Components.toast(res?.message || 'Lỗi khi tính lương', 'danger');
    }
  },

  async publish(id) {
    Components.confirm('Xuất bảng lương', 'Bạn có chắc muốn publish kỳ lương này? Hành động không thể hoàn tác.', async () => {
      const res = await DataService.publishPayroll(id);
      if (res?.success) {
        await this.loadData();
        Components.toast('Đã xuất bảng lương thành công!', 'success');
      } else {
        Components.toast(res?.message || 'Lỗi khi publish', 'danger');
      }
    }, 'Publish');
  },

  async unpublish(id) {
    Components.confirm('Hủy xuất bảng lương', 'Kỳ lương sẽ được trả về trạng thái "Đã tính" (Calculated) và có thể sửa đổi/xóa. Bạn có chắc chắn?', async () => {
      const res = await DataService.unpublishPayroll(id);
      if (res?.success) {
        await this.loadData();
        Components.toast('Đã hủy xuất bảng lương', 'success');
      } else {
        Components.toast(res?.message || 'Lỗi khi hủy xuất', 'danger');
      }
    }, 'Hủy xuất', 'danger');
  },

  async deletePeriod(id) {
    Components.confirm('Xóa kỳ lương', 'Bạn có chắc muốn xóa kỳ lương này? Tất cả phiếu lương bên trong (nếu có) cũng sẽ bị xóa.', async () => {
      const res = await DataService.deletePayrollPeriod(id);
      if (res?.success) {
        await this.loadData();
        Components.toast('Đã xóa kỳ lương', 'success');
      } else {
        Components.toast(res?.message || 'Lỗi khi xóa', 'danger');
      }
    }, 'Xóa', 'danger');
  },

  async viewItems(id) {
    const p = this._periods.find(x=>x.id===id);
    if (!p) return;
    const result = await DataService.getPayrollItems(id, { per_page: 50 });
    const items = result.items || [];
    if (!items.length) {
      Components.openModal(`Phiếu lương — ${p.name}`, '<div class="empty-state"><div class="empty-state__title">Chưa có phiếu lương</div></div>',
        '<button class="btn btn--secondary" onclick="Components.closeModal()">Đóng</button>');
      return;
    }
    const rows = items.map(item => `
      <tr>
        <td><div class="table__user"><div class="table__avatar">${Utils.initials(item.employee?.full_name || item.employee_name || '')}</div><div class="table__name">${item.employee?.full_name || item.employee_name || ''}</div></div></td>
        <td>${item.employee?.employee_code || item.employee_code || ''}</td>
        <td>${Utils.formatCurrency(item.base_amount || 0)}</td>
        <td style="color:var(--clr-success)">${Utils.formatCurrency(item.overtime_amount || 0)}</td>
        <td style="color:var(--clr-danger)">-${Utils.formatCurrency(item.deduction_amount || 0)}</td>
        <td style="font-weight:var(--fw-bold)">${Utils.formatCurrency(item.final_amount || 0)}</td>
      </tr>`).join('');
    Components.openModal(`Phiếu lương — ${p.name}`, `
      <div class="table-wrapper"><table class="table"><thead><tr><th>Nhân viên</th><th>Mã</th><th>Lương CB</th><th>Tăng ca</th><th>Khấu trừ</th><th>Thực nhận</th></tr></thead><tbody>${rows}</tbody></table></div>`,
      `<button class="btn btn--secondary" onclick="Components.closeModal()">Đóng</button>`,
      'modal--large');
  },
};
