/* ──────────────────────────────────────────────
   Shared UI Components
   ────────────────────────────────────────────── */

const Components = {
  /* ── Toast ──────────────────────────────────── */
  toast(message, type = 'info', duration = 4000) {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast toast--${type}`;
    const icons = {
      success: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
      danger:  '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
      warning: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
      info:    '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
    };
    toast.innerHTML = `${icons[type]||icons.info}<div style="flex:1"><div style="font-weight:500;font-size:var(--fs-sm);color:var(--clr-gray-900)">${message}</div></div><button onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;color:var(--clr-gray-400);padding:4px"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>`;
    container.appendChild(toast);
    requestAnimationFrame(() => toast.classList.add('show'));
    setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 400); }, duration);
  },

  /* ── Status Badge ───────────────────────────── */
  statusBadge(status) {
    const m = {
      ACTIVE:['success','Hoạt động'], LOCKED:['danger','Khóa'],
      PRESENT:['success','Có mặt'], LATE:['warning','Đi muộn'], ABSENT:['danger','Vắng'], HALF_DAY:['warning','Nửa ngày'], ON_LEAVE:['primary','Nghỉ phép'],
      DRAFT:['gray','Nháp'], CALCULATED:['primary','Đã tính'], PUBLISHED:['success','Đã xuất'], REVIEWING:['warning','Duyệt'],
      OPEN:['warning','Mở'], IN_PROGRESS:['primary','Đang xử lý'], RESOLVED:['success','Đã giải quyết'], CLOSED:['gray','Đóng'],
      PENDING:['warning','Chờ duyệt'], APPROVED:['success','Đã duyệt'], REJECTED:['danger','Từ chối'], CANCELLED:['gray','Đã hủy'],
      LOW:['success','Thấp'], MEDIUM:['warning','Trung bình'], HIGH:['danger','Cao'],
    };
    const [c, l] = m[status] || ['gray', status];
    return `<span class="badge badge--${c}"><span class="badge__dot"></span>${l}</span>`;
  },

  /* ── Stat Card ──────────────────────────────── */
  statCard({ icon, label, value, trend, trendDir, colorClass }) {
    const th = trend ? `<div class="stat-card__trend stat-card__trend--${trendDir}">${trendDir==='up'?'↑':'↓'} ${trend}</div>` : '';
    return `<div class="stat-card anim-fade-in-up hover-lift"><div class="stat-card__icon ${colorClass}">${icon}</div><div class="stat-card__content"><div class="stat-card__label">${label}</div><div class="stat-card__value" data-count="${value}">${Utils.formatNumber(value)}</div>${th}</div></div>`;
  },

  /* ── Modal System ───────────────────────────── */
  openModal(title, bodyHtml, footerHtml = '', sizeClass = '') {
    const overlay = document.getElementById('modalOverlay');
    const content = document.getElementById('modalContent');
    content.className = `modal ${sizeClass}`;
    content.innerHTML = `
      <div class="modal__header">
        <h3 class="modal__title">${title}</h3>
        <button class="btn btn--ghost btn--icon" onclick="Components.closeModal()" aria-label="Close">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
      <div class="modal__body">${bodyHtml}</div>
      ${footerHtml ? `<div class="modal__footer">${footerHtml}</div>` : ''}
    `;
    overlay.classList.add('active');
    overlay.onclick = (e) => { if (e.target === overlay) Components.closeModal(); };
  },

  closeModal() {
    document.getElementById('modalOverlay').classList.remove('active');
  },

  /* ── Confirm Dialog ─────────────────────────── */
  _pendingConfirm: null,

  confirm(title, message, onConfirm, confirmLabel = 'Xác nhận') {
    this._pendingConfirm = onConfirm;
    this.openModal(title,
      `<p style="color:var(--clr-gray-600);font-size:var(--fs-sm);line-height:1.6">${message}</p>`,
      `<button class="btn btn--secondary" onclick="Components.closeModal()">Hủy</button>
       <button class="btn btn--primary" onclick="Components.executeConfirm()">${confirmLabel}</button>`
    );
  },

  executeConfirm() {
    this.closeModal();
    if (this._pendingConfirm) {
      const fn = this._pendingConfirm;
      this._pendingConfirm = null;
      fn();
    }
  },
};
