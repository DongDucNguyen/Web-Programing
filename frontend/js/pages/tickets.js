/* ──────────────────────────────────────────────
   Tickets Page — Real API
   ────────────────────────────────────────────── */

const TicketsPage = {
  _statusFilter: '',
  _data: [],
  _pagination: {},

  render() {
    return `
      <div class="page-transition">
        <div class="page-header">
          <div class="page-header__info"><h1>Khiếu nại & Yêu cầu</h1><p id="ticketSubtitle">Đang tải...</p></div>
          <div class="page-header__actions"><button class="btn btn--primary" onclick="TicketsPage.openCreateModal()"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Tạo khiếu nại</button></div>
        </div>

        <div class="grid grid--4 stagger" style="margin-bottom:var(--space-6)" id="ticketStats"></div>

        <div class="card anim-fade-in-up" style="animation-delay:200ms">
          <div class="card__header"><div style="display:flex;gap:var(--space-2)" id="ticketFilters">
            <button class="btn btn--sm btn--primary" onclick="TicketsPage.filterStatus('')">Tất cả</button>
            <button class="btn btn--sm btn--ghost" onclick="TicketsPage.filterStatus('OPEN')">Mở</button>
            <button class="btn btn--sm btn--ghost" onclick="TicketsPage.filterStatus('IN_PROGRESS')">Đang xử lý</button>
            <button class="btn btn--sm btn--ghost" onclick="TicketsPage.filterStatus('RESOLVED')">Đã giải quyết</button>
          </div></div>
          <div class="table-wrapper"><table class="table"><thead><tr><th>Khiếu nại</th><th>Nhân viên</th><th>Ngày tạo</th><th>Trạng thái</th><th style="width:180px">Thao tác</th></tr></thead><tbody id="ticketTableBody"><tr><td colspan="5" style="text-align:center;padding:var(--space-8);color:var(--clr-gray-400)">Đang tải...</td></tr></tbody></table></div>
          <div class="card__footer" style="display:flex;align-items:center;justify-content:space-between">
            <span style="font-size:var(--fs-sm);color:var(--clr-gray-500)" id="ticketCount"></span>
            <div style="display:flex;gap:var(--space-2)" id="ticketPagination"></div>
          </div>
        </div>
      </div>`;
  },

  async afterRender() { await this.loadData(); },

  async filterStatus(status) {
    this._statusFilter = status;
    await this.loadData(1);
  },

  renderFilterButtons() {
    const f = this._statusFilter;
    const filters = [
      { label: 'Tất cả', value: '' },
      { label: 'Mở', value: 'OPEN' },
      { label: 'Đang xử lý', value: 'IN_PROGRESS' },
      { label: 'Đã giải quyết', value: 'RESOLVED' },
    ];
    const container = document.getElementById('ticketFilters');
    if (!container) return;
    container.innerHTML = filters.map(({ label, value }) =>
      `<button class="btn btn--sm ${f === value ? 'btn--primary' : 'btn--ghost'}" onclick="TicketsPage.filterStatus('${value}')">${label}</button>`
    ).join('');
  },

  async loadData(page = 1) {
    const tableParams = { page, per_page: 15 };
    if (this._statusFilter) tableParams.status = this._statusFilter;

    const [result, statsOpen, statsInProg, statsResolved] = await Promise.all([
      DataService.getTickets(tableParams),
      DataService.getTickets({ per_page: 1, status: 'OPEN' }),
      DataService.getTickets({ per_page: 1, status: 'IN_PROGRESS' }),
      DataService.getTickets({ per_page: 1, status: 'RESOLVED' }),
    ]);

    this._data = result.items || [];
    this._pagination = result.pagination || {};
    this._stats = {
      all: (statsOpen.pagination?.total || 0) + (statsInProg.pagination?.total || 0) + (statsResolved.pagination?.total || 0),
      open: statsOpen.pagination?.total || 0,
      inProgress: statsInProg.pagination?.total || 0,
      resolved: statsResolved.pagination?.total || 0,
    };
    this.renderStats();
    this.renderTable();
    this.renderFilterButtons();
  },

  renderStats() {
    const s = this._stats || { all: 0, open: 0, inProgress: 0, resolved: 0 };
    const svg = d => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">${d}</svg>`;
    document.getElementById('ticketStats').innerHTML = [
      Components.statCard({ icon: svg('<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>'), label:'Tổng khiếu nại', value: s.all, colorClass:'stat-card__icon--primary' }),
      Components.statCard({ icon: svg('<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>'), label:'Đang mở', value: s.open, colorClass:'stat-card__icon--warning' }),
      Components.statCard({ icon: svg('<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>'), label:'Đang xử lý', value: s.inProgress, colorClass:'stat-card__icon--primary' }),
      Components.statCard({ icon: svg('<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>'), label:'Đã giải quyết', value: s.resolved, colorClass:'stat-card__icon--success' }),
    ].join('');
    const isAdmin = Auth.getUser()?.role === 'ADMIN';
    document.getElementById('ticketSubtitle').textContent = isAdmin ? `Quản lý ${s.all} khiếu nại hỗ trợ` : `${s.all} khiếu nại của bạn`;
  },

  renderTable() {
    const isAdmin = Auth.getUser()?.role === 'ADMIN';
    const data = this._data;
    const tbody = document.getElementById('ticketTableBody');
    if (!data.length) {
      tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><div class="empty-state__title">Không có khiếu nại nào</div></div></td></tr>';
    } else {
      tbody.innerHTML = data.map((t, i) => {
        const empName = t.employee?.full_name || t.employee_name || '—';
        const empInitials = Utils.initials(empName === '—' ? '' : empName);
        return `
        <tr class="anim-fade-in-up" style="animation-delay:${i*50}ms">
          <td><div><strong>${t.title || ''}</strong><div style="font-size:var(--fs-xs);color:var(--clr-gray-400)">#${t.id}</div></div></td>
          <td><div class="table__user"><div class="table__avatar" style="width:28px;height:28px;font-size:10px">${empInitials}</div><div class="table__name">${empName}</div></div></td>
          <td>${t.created_at ? Utils.timeAgo(t.created_at) : '—'}</td>
          <td>${Components.statusBadge(t.status)}</td>
          <td><div style="display:flex;gap:var(--space-2)">
            ${isAdmin && t.status==='OPEN'?`<button class="btn btn--primary btn--sm" onclick="TicketsPage.updateStatus(${t.id},'IN_PROGRESS')">Tiếp nhận</button>`:''}
            ${isAdmin && t.status==='IN_PROGRESS'?`<button class="btn btn--primary btn--sm" onclick="TicketsPage.openResolveModal(${t.id})">Giải quyết</button>`:''}
            <button class="btn btn--ghost btn--sm" onclick="TicketsPage.viewDetail(${t.id})">Chi tiết</button>
          </div></td>
        </tr>`;
      }).join('');
    }
    const p = this._pagination;
    document.getElementById('ticketCount').textContent = `Hiển thị ${data.length} / ${p.total || data.length} khiếu nại`;
  },

  async openCreateModal() {
    let empSelectHtml = '';
    const session = Auth.getSession();
    if (session?.user?.role === 'ADMIN') {
      const res = await DataService.getEmployees({ per_page: 100 });
      const emps = res?.items || [];
      const empOpts = emps.map(e => `<option value="${e.id}">${e.full_name || e.name} (${e.employee_code})</option>`).join('');
      empSelectHtml = `<div class="form-group"><label class="form-label">Người khiếu nại *</label><select class="form-input" id="mTickEmp">${empOpts}</select></div>`;
    }

    Components.openModal('Tạo khiếu nại mới', `
      ${empSelectHtml}
      <div class="form-group"><label class="form-label">Tiêu đề *</label><input class="form-input" id="mTickTitle" placeholder="Mô tả vấn đề ngắn gọn" /></div>
      <div class="form-group"><label class="form-label">Nội dung chi tiết *</label><textarea class="form-input" id="mTickBody" rows="4" placeholder="Mô tả chi tiết vấn đề..."></textarea></div>`,
      `<button class="btn btn--secondary" onclick="Components.closeModal()">Hủy</button>
       <button class="btn btn--primary" onclick="TicketsPage.createTicket()">Tạo khiếu nại</button>`);
  },

  async createTicket() {
    const title = document.getElementById('mTickTitle')?.value?.trim();
    const description = document.getElementById('mTickBody')?.value?.trim();
    const empId = document.getElementById('mTickEmp')?.value;

    if (!title || !description) { Components.toast('Vui lòng nhập tiêu đề và nội dung','warning'); return; }

    const data = { title, description };
    if (empId) data.employee_id = empId;

    const res = await DataService.createTicket(data);
    if (res?.success) {
      Components.closeModal();
      await this.loadData();
      Components.toast('Đã tạo khiếu nại thành công!', 'success');
    } else {
      Components.toast(res?.message || 'Lỗi khi tạo khiếu nại', 'danger');
    }
  },

  async updateStatus(id, status) {
    const res = await DataService.updateTicketStatus(id, status);
    if (res?.success) {
      await this.loadData();
      Components.toast(`Đã cập nhật trạng thái khiếu nại #${id}`, 'success');
    } else {
      Components.toast(res?.message || 'Lỗi cập nhật', 'danger');
    }
  },

  openResolveModal(id) {
    Components.openModal('Giải quyết khiếu nại', `
      <div class="form-group"><label class="form-label">Giải pháp / Kết quả xử lý *</label><textarea class="form-input" id="mResolve" rows="4" placeholder="Mô tả cách giải quyết..."></textarea></div>`,
      `<button class="btn btn--secondary" onclick="Components.closeModal()">Hủy</button>
       <button class="btn btn--primary" onclick="TicketsPage.doResolve(${id})">Giải quyết</button>`);
  },

  async doResolve(id) {
    const resolution = document.getElementById('mResolve')?.value?.trim();
    if (!resolution) { Components.toast('Vui lòng nhập giải pháp','warning'); return; }
    const res = await DataService.resolveTicket(id, { resolution });
    if (res?.success) {
      Components.closeModal();
      await this.loadData();
      Components.toast('Đã giải quyết khiếu nại thành công!', 'success');
    } else {
      Components.toast(res?.message || 'Lỗi', 'danger');
    }
  },

  async viewDetail(id) {
    const ticket = await DataService.getTicket(id);
    if (!ticket) { Components.toast('Không tìm thấy khiếu nại','danger'); return; }
    Components.openModal(`Khiếu nại #${ticket.id} — ${ticket.title}`, `
      <div style="background:var(--clr-gray-50);padding:var(--space-4);border-radius:var(--radius-md);margin-bottom:var(--space-4)">
        <div style="display:flex;justify-content:space-between;margin-bottom:var(--space-2)">
          <span style="font-size:var(--fs-sm);color:var(--clr-gray-500)">Trạng thái:</span> ${Components.statusBadge(ticket.status)}
        </div>
        <div style="font-size:var(--fs-sm);color:var(--clr-gray-500)">Người tạo: <strong>${ticket.employee?.full_name || ticket.employee_name || '—'}</strong></div>
        <div style="font-size:var(--fs-sm);color:var(--clr-gray-500)">Ngày tạo: <strong>${ticket.created_at ? Utils.formatDate(ticket.created_at) : '—'}</strong></div>
      </div>
      <div style="font-size:var(--fs-sm);line-height:1.6;color:var(--clr-gray-700)">${ticket.description || 'Không có nội dung'}</div>
      ${ticket.output_json?.resolution ? `<div style="margin-top:var(--space-4);padding:var(--space-4);border-radius:var(--radius-md);background:var(--clr-success-light)"><div style="font-weight:var(--fw-semibold);color:#065f46;margin-bottom:var(--space-2)">Giải pháp</div><div style="font-size:var(--fs-sm);color:#065f46">${ticket.output_json.resolution}</div></div>` : ''}`,
      `<button class="btn btn--secondary" onclick="Components.closeModal()">Đóng</button>`);
  },
};
