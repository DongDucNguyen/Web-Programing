/* ──────────────────────────────────────────────
   Attendance Page — Real API
   ────────────────────────────────────────────── */

const AttendancePage = {
  _dateFilter: new Date(new Date().getTime() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10),
  _data: [],
  _pagination: {},

  render() {
    return `
      <div class="page-transition">
        <div class="page-header">
          <div class="page-header__info"><h1>Bảng chấm công</h1><p>Theo dõi chấm công nhân viên — Hôm nay: ${new Date().toLocaleDateString('vi-VN')}</p></div>
          <div class="page-header__actions">
            <button class="btn btn--secondary" onclick="AttendancePage.openImportModal()">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
              Import CSV
            </button>
            <button class="btn btn--primary" onclick="AttendancePage.openManualModal()">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
              Nhập thủ công
            </button>
          </div>
        </div>
        <div class="grid grid--4 stagger" style="margin-bottom:var(--space-6)" id="attStats"></div>
        <div class="card anim-fade-in-up" style="animation-delay:200ms">
          <div class="card__header"><div style="display:flex;gap:var(--space-3)">
            <input type="date" class="form-input" style="width:160px" id="attDate" value="${this._dateFilter}" />
            <select class="form-input" style="width:160px" id="attStatusFilter"><option value="">Tất cả</option><option value="PRESENT">Có mặt</option><option value="LATE">Đi muộn</option><option value="ABSENT">Vắng</option><option value="HALF_DAY">Nửa ngày</option></select>
          </div></div>
          <div class="table-wrapper"><table class="table"><thead><tr><th>Nhân viên</th><th>Ngày</th><th>Check-in</th><th>Check-out</th><th>Giờ làm</th><th>Muộn</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody id="attTableBody"><tr><td colspan="8" style="text-align:center;padding:var(--space-8);color:var(--clr-gray-400)">Đang tải...</td></tr></tbody></table></div>
          <div class="card__footer" style="display:flex;align-items:center;justify-content:space-between">
            <span style="font-size:var(--fs-sm);color:var(--clr-gray-500)" id="attCount"></span>
            <div style="display:flex;gap:var(--space-2)" id="attPagination"></div>
          </div>
        </div>
      </div>`;
  },

  async afterRender() {
    await this.loadData();
    document.getElementById('attStatusFilter').addEventListener('change', e => { this._statusFilter = e.target.value; this.loadData(1); });
    document.getElementById('attDate').addEventListener('change', e => { this._dateFilter = e.target.value; this.loadData(1); });
  },

  async loadData(page = 1) {
    const params = { page, per_page: 20 };
    if (this._dateFilter) {
      params.date_from = this._dateFilter;
      params.date_to = this._dateFilter;
    }
    if (this._statusFilter) params.status = this._statusFilter;

    const result = await DataService.getAttendance(params);
    this._data = result.items || [];
    this._pagination = result.pagination || {};
    this.renderStats();
    this.renderTable();
  },

  renderStats() {
    const r = this._data;
    const svg = (d) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">${d}</svg>`;
    document.getElementById('attStats').innerHTML = [
      Components.statCard({ icon: svg('<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>'), label:'Có mặt', value: r.filter(x=>x.record_status==='PRESENT').length, colorClass:'stat-card__icon--success' }),
      Components.statCard({ icon: svg('<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>'), label:'Đi muộn', value: r.filter(x=>x.record_status==='LATE').length, colorClass:'stat-card__icon--warning' }),
      Components.statCard({ icon: svg('<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>'), label:'Vắng mặt', value: r.filter(x=>x.record_status==='ABSENT').length, colorClass:'stat-card__icon--danger' }),
      Components.statCard({ icon: svg('<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>'), label:'Tổng bản ghi', value: this._pagination.total || r.length, colorClass:'stat-card__icon--primary' }),
    ].join('');
  },

  renderTable() {
    const data = this._data;
    const tbody = document.getElementById('attTableBody');
    if (!data.length) {
      tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><div class="empty-state__title">Không có dữ liệu chấm công</div></div></td></tr>';
    } else {
      tbody.innerHTML = data.map((r, i) => {
        const isLeave = r.record_status === 'ON_LEAVE';
        const checkInHtml = (isLeave || !r.check_in_at) ? '<span style="color:var(--clr-gray-400)">—</span>' : new Date(r.check_in_at).toLocaleTimeString('vi-VN', {hour:'2-digit',minute:'2-digit'});
        const checkOutHtml = (isLeave || !r.check_out_at) ? '<span style="color:var(--clr-gray-400)">—</span>' : new Date(r.check_out_at).toLocaleTimeString('vi-VN', {hour:'2-digit',minute:'2-digit'});
        const workStr = isLeave ? '0h' : `${Math.floor((r.worked_minutes||0)/60)}h${(r.worked_minutes||0)%60?((r.worked_minutes||0)%60)+'p':''}`;
        const lateHtml = (isLeave || !(r.late_minutes>0)) ? '<span style="color:var(--clr-gray-400)">0</span>' : `<span style="color:var(--clr-warning);font-weight:600">${r.late_minutes} phút</span>`;

        return `
        <tr class="anim-fade-in-up" style="animation-delay:${i*50}ms">
          <td><div class="table__user"><div class="table__avatar">${Utils.initials(r.employee?.full_name || r.employee_name || '')}</div><div class="table__name">${r.employee?.full_name || r.employee_name || ''}</div></div></td>
          <td>${Utils.formatDate(r.work_date)}</td>
          <td>${checkInHtml}</td>
          <td>${checkOutHtml}</td>
          <td><strong>${workStr}</strong></td>
          <td>${lateHtml}</td>
          <td>${Components.statusBadge(r.record_status)}</td>
          <td><button class="btn btn--ghost btn--sm" onclick="AttendancePage.openAdjustModal(${r.id})">Điều chỉnh</button></td>
        </tr>`;
      }).join('');
    }
    const p = this._pagination;
    document.getElementById('attCount').textContent = `Hiển thị ${data.length} / ${p.total || data.length} bản ghi`;
  },

  async openManualModal() {
    // Get employees for the select
    const empData = await DataService.getEmployees({ per_page: 100, status: 'ACTIVE' });
    const emps = empData.items || [];
    const empOpts = emps.map(e => `<option value="${e.id}">${e.full_name || e.name} (${e.employee_code})</option>`).join('');
    Components.openModal('Nhập chấm công thủ công', `
      <div class="form-group"><label class="form-label">Nhân viên *</label><select class="form-input" id="mAttEmp">${empOpts}</select></div>
      <div class="form-group"><label class="form-label">Ngày *</label><input type="date" class="form-input" id="mAttDate" value="${new Date(new Date().getTime() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10)}" /></div>
      <div class="form-group">
        <label class="form-label">Trạng thái (Tùy chọn)</label>
        <select class="form-input" id="mAttStatus" onchange="document.getElementById('mAttTimes').style.display = this.value === 'ON_LEAVE' ? 'none' : 'grid'">
          <option value="">(Tự động tính toán)</option>
          <option value="PRESENT">Có mặt</option>
          <option value="LATE">Đi muộn</option>
          <option value="HALF_DAY">Nửa ngày</option>
          <option value="ON_LEAVE">Nghỉ phép</option>
          <option value="ABSENT">Vắng mặt</option>
        </select>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)" id="mAttTimes">
        <div class="form-group"><label class="form-label">Check-in</label><input type="time" class="form-input" id="mAttIn" value="08:00" /></div>
        <div class="form-group"><label class="form-label">Check-out</label><input type="time" class="form-input" id="mAttOut" value="17:00" /></div>
      </div>`,
      `<button class="btn btn--secondary" onclick="Components.closeModal()">Hủy</button>
       <button class="btn btn--primary" onclick="AttendancePage.saveManual()">Lưu</button>`);
  },

  async saveManual() {
    const workDate = document.getElementById('mAttDate').value;
    const timeIn = document.getElementById('mAttIn').value;
    const timeOut = document.getElementById('mAttOut').value;
    const recordStatus = document.getElementById('mAttStatus').value;
    
    if (recordStatus !== 'ON_LEAVE' && (!timeIn || !timeOut)) { 
      Components.toast('Vui lòng nhập đầy đủ thời gian','warning'); 
      return; 
    }

    const data = {
      employee_id: parseInt(document.getElementById('mAttEmp').value),
      work_date: workDate,
    };

    if (recordStatus) {
      data.record_status = recordStatus;
    }

    if (recordStatus !== 'ON_LEAVE') {
      data.check_in_at = `${workDate} ${timeIn}:00`;
      data.check_out_at = `${workDate} ${timeOut}:00`;
    }

    const res = await DataService.createManualAttendance(data);
    if (res?.success) {
      Components.closeModal();
      await this.loadData();
      Components.toast('Đã thêm chấm công thành công', 'success');
    } else {
      Components.toast(res?.message || 'Lỗi khi thêm chấm công', 'danger');
    }
  },

  openImportModal() {
    Components.openModal('Import chấm công CSV', `
      <div style="border:2px dashed var(--border-color);border-radius:var(--radius-lg);padding:var(--space-8);text-align:center;cursor:pointer;transition:border-color 200ms" onmouseover="this.style.borderColor='var(--clr-primary-400)'" onmouseout="this.style.borderColor='var(--border-color)'" onclick="document.getElementById('csvFileInput').click()">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="var(--clr-gray-400)" stroke-width="1.5" style="margin:0 auto var(--space-3)"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        <p style="font-weight:var(--fw-medium);color:var(--clr-gray-700)">Kéo thả file CSV hoặc click để chọn</p>
        <p style="font-size:var(--fs-xs);color:var(--clr-gray-400);margin-top:var(--space-2)">Định dạng: employee_id, work_date, check_in, check_out</p>
        <input type="file" id="csvFileInput" accept=".csv" style="display:none" />
      </div>
      <div id="csvPreview" style="margin-top:var(--space-4)"></div>`,
      `<button class="btn btn--secondary" onclick="Components.closeModal()">Hủy</button>
       <button class="btn btn--primary" id="btnImportCSV" disabled onclick="AttendancePage.doImport()">Import</button>`);
    setTimeout(() => {
      document.getElementById('csvFileInput')?.addEventListener('change', (e) => this.previewCSV(e));
    }, 200);
  },

  _csvRows: [],
  previewCSV(e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (ev) => {
      const lines = ev.target.result.trim().split('\n').slice(1); // skip header
      this._csvRows = lines.map(l => {
        const [employee_id, work_date, check_in, check_out] = l.split(',').map(s => s.trim());
        const check_in_at = check_in ? `${work_date} ${check_in}:00` : null;
        const check_out_at = check_out ? `${work_date} ${check_out}:00` : null;
        return { employee_id: parseInt(employee_id), work_date, check_in, check_out, check_in_at, check_out_at };
      }).filter(r => r.employee_id && r.work_date);

      let html = `<div style="background:var(--clr-success-light);padding:var(--space-3);border-radius:var(--radius-md);font-size:var(--fs-sm);color:#065f46;margin-bottom:var(--space-3)">✅ Đã đọc ${this._csvRows.length} bản ghi từ file</div>`;
      
      if (this._csvRows.length > 0) {
        html += `<div style="max-height: 250px; overflow-y: auto; border: 1px solid var(--border-color); border-radius: var(--radius-md);">
          <table class="table" style="margin: 0; font-size: var(--fs-xs);">
            <thead style="position: sticky; top: 0; background: var(--bg-color); z-index: 1;">
              <tr><th>Mã NV / ID</th><th>Ngày</th><th>Check-in</th><th>Check-out</th></tr>
            </thead>
            <tbody>
              ${this._csvRows.slice(0, 50).map(r => `<tr>
                <td><strong>${r.employee_id}</strong></td>
                <td>${Utils.formatDate(r.work_date)}</td>
                <td>${r.check_in || '<span style="color:var(--clr-gray-400)">—</span>'}</td>
                <td>${r.check_out || '<span style="color:var(--clr-gray-400)">—</span>'}</td>
              </tr>`).join('')}
              ${this._csvRows.length > 50 ? `<tr><td colspan="4" style="text-align:center;color:var(--clr-gray-500)">... và ${this._csvRows.length - 50} dòng khác</td></tr>` : ''}
            </tbody>
          </table>
        </div>`;
      }
      
      document.getElementById('csvPreview').innerHTML = html;
      document.getElementById('btnImportCSV').disabled = false;
    };
    reader.readAsText(file);
  },

  async doImport() {
    if (!this._csvRows.length) return;
    const res = await DataService.importAttendance(this._csvRows);
    Components.closeModal();
    if (res?.success) {
      await this.loadData();
      Components.toast(`Import thành công: ${res.data?.imported_count || 0} bản ghi`, 'success');
    } else {
      Components.toast(res?.message || 'Import thất bại', 'danger');
    }
  },

  openAdjustModal(id) {
    const r = this._data.find(x => x.id === id);
    if (!r) return;

    // Always extract YYYY-MM-DD regardless of how the server serializes work_date
    const workDate = (r.work_date || '').slice(0, 10);

    // Reliably extract HH:MM in local time
    const toHHMM = (isoStr) => {
      if (!isoStr) return '';
      const d = new Date(isoStr);
      return `${String(d.getHours()).padStart(2,'0')}:${String(d.getMinutes()).padStart(2,'0')}`;
    };
    const inTime  = toHHMM(r.check_in_at);
    const outTime = toHHMM(r.check_out_at);

    Components.openModal(`Điều chỉnh — ${r.employee?.full_name || r.employee_name || ''}`, `
      <div style="background:var(--clr-gray-50);padding:var(--space-4);border-radius:var(--radius-md);margin-bottom:var(--space-5)">
        <div style="font-size:var(--fs-sm);color:var(--clr-gray-600)">Ngày: <strong>${Utils.formatDate(r.work_date)}</strong> · Check-in: <strong>${inTime || '—'}</strong> · Check-out: <strong>${outTime || '—'}</strong></div>
      </div>
      <input type="hidden" id="mAdjDate" value="${workDate}" />
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)">
        <div class="form-group"><label class="form-label">Check-in mới</label><input type="time" class="form-input" id="mAdjIn" value="${inTime}" /></div>
        <div class="form-group"><label class="form-label">Check-out mới</label><input type="time" class="form-input" id="mAdjOut" value="${outTime}" /></div>
      </div>
      <div class="form-group"><label class="form-label">Lý do điều chỉnh *</label><textarea class="form-input" id="mAdjReason" rows="3" placeholder="Nhập lý do bắt buộc..."></textarea></div>`,
      `<button class="btn btn--secondary" onclick="Components.closeModal()">Hủy</button>
       <button class="btn btn--primary" onclick="AttendancePage.saveAdjust(${id})">Cập nhật</button>`);
  },

  async saveAdjust(id) {
    const reason = document.getElementById('mAdjReason')?.value?.trim();
    if (!reason) { Components.toast('Lý do điều chỉnh là bắt buộc!','warning'); return; }

    // Get the stored work_date (YYYY-MM-DD) from hidden input
    const dateStr = document.getElementById('mAdjDate')?.value || '';
    if (!dateStr) { Components.toast('Không xác định được ngày làm việc', 'danger'); return; }

    const timeIn  = document.getElementById('mAdjIn')?.value;   // HH:MM
    const timeOut = document.getElementById('mAdjOut')?.value;  // HH:MM

    const data = { reason };
    if (timeIn)  data.check_in_at  = `${dateStr} ${timeIn}:00`;
    if (timeOut) data.check_out_at = `${dateStr} ${timeOut}:00`;

    const res = await DataService.adjustAttendance(id, data);
    if (res?.success) {
      Components.closeModal();
      await this.loadData();
      Components.toast('Đã cập nhật chấm công', 'success');
    } else {
      Components.toast(res?.message || 'Lỗi khi cập nhật', 'danger');
    }
  },
};
