/* ──────────────────────────────────────────────
   Dashboard Page — Real API
   ────────────────────────────────────────────── */

const DashboardPage = {
  _stats: null,
  _activities: [],

  render() {
    const isEmployee = Auth.getUser()?.role !== 'ADMIN';

    if (isEmployee) {
      return `
        <div class="page-transition">
          <div class="page-header">
            <div class="page-header__info">
              <h1>Dashboard</h1>
              <p>Thống kê chấm công cá nhân — ${new Date().toLocaleDateString('vi-VN', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })}</p>
            </div>
          </div>

          <!-- Recent Attendance Table -->
          <div class="card anim-fade-in-up" style="animation-delay:200ms; margin-top: var(--space-6);">
            <div class="card__header">
              <span class="card__title">Chấm công 7 ngày gần đây</span>
            </div>
            <div class="table-wrapper">
              <table class="table">
                <thead>
                  <tr>
                    <th>Ngày</th>
                    <th>Giờ vào</th>
                    <th>Giờ ra</th>
                    <th>Thời gian</th>
                    <th>Trạng thái</th>
                  </tr>
                </thead>
                <tbody id="employeeAttTableBody">
                  <tr><td colspan="5" style="text-align:center;padding:var(--space-8);color:var(--clr-gray-400)">Đang tải...</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>`;
    }

    const svgUsers = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
    const svgCheck = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';
    const svgDollar = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>';
    const svgAlert = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';

    return `
      <div class="page-transition">
        <div class="page-header">
          <div class="page-header__info">
            <h1>Dashboard</h1>
            <p>Tổng quan hoạt động nhân sự — ${new Date().toLocaleDateString('vi-VN', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })}</p>
          </div>
          <div class="page-header__actions">
            <button class="btn btn--secondary" onclick="DashboardPage.exportPDF()">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
              Xuất báo cáo PDF
            </button>
            <button class="btn btn--primary" onclick="App.openAiReportModal()">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
              Phân tích AI
            </button>
          </div>
        </div>

        <!-- Stats Grid -->
        <div class="dashboard__stats grid grid--4 stagger" id="dashStats">
          <div class="stat-card"><div style="text-align:center;padding:var(--space-4);color:var(--clr-gray-400)">Đang tải...</div></div>
          <div class="stat-card"><div style="text-align:center;padding:var(--space-4);color:var(--clr-gray-400)">Đang tải...</div></div>
          <div class="stat-card"><div style="text-align:center;padding:var(--space-4);color:var(--clr-gray-400)">Đang tải...</div></div>
          <div class="stat-card"><div style="text-align:center;padding:var(--space-4);color:var(--clr-gray-400)">Đang tải...</div></div>
        </div>

        <!-- Charts -->
        <div class="dashboard__charts">
          <div class="card anim-fade-in-up" style="animation-delay:200ms">
            <div class="card__header">
              <span class="card__title">Chấm công gần đây</span>
            </div>
            <div class="card__body">
              <div class="chart-area">
                <div class="chart-area__bars" id="chartBars"></div>
              </div>
              <div style="display:flex;justify-content:space-between;margin-top:var(--space-3);padding:0 var(--space-4)" id="chartLabels"></div>
            </div>
          </div>

          <div class="card anim-fade-in-up" style="animation-delay:300ms">
            <div class="card__header">
              <span class="card__title">Trạng thái hôm nay</span>
            </div>
            <div class="card__body" style="display:flex;flex-direction:column;align-items:center" id="donutArea">
              <div style="text-align:center;padding:var(--space-8);color:var(--clr-gray-400)">Đang tải...</div>
            </div>
          </div>
        </div>

        <!-- Bottom row -->
        <div class="grid grid--2" style="grid-template-columns:1fr 1fr">
          <!-- Recent Activity -->
          <div class="card anim-fade-in-up" style="animation-delay:400ms">
            <div class="card__header">
              <span class="card__title">Hoạt động gần đây</span>
              <button class="btn btn--ghost btn--sm" onclick="App.navigate('audit')">Xem tất cả</button>
            </div>
            <div class="card__body">
              <div class="activity-feed" id="activityFeed">
                <div style="text-align:center;padding:var(--space-4);color:var(--clr-gray-400)">Đang tải...</div>
              </div>
            </div>
          </div>

          <!-- Quick Actions -->
          <div class="card anim-fade-in-up" style="animation-delay:500ms">
            <div class="card__header">
              <span class="card__title">Thao tác nhanh</span>
            </div>
            <div class="card__body">
              <div class="quick-actions">
                <div class="quick-action" onclick="App.navigate('attendance')">
                  <div class="quick-action__icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
                  <span class="quick-action__label">Chấm công</span>
                </div>
                <div class="quick-action" onclick="App.navigate('payroll')">
                  <div class="quick-action__icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
                  <span class="quick-action__label">Bảng lương</span>
                </div>
                <div class="quick-action" onclick="App.navigate('tickets')">
                  <div class="quick-action__icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></div>
                  <span class="quick-action__label">Khiếu nại</span>
                </div>
                <div class="quick-action" onclick="App.navigate('employees')">
                  <div class="quick-action__icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
                  <span class="quick-action__label">Nhân viên</span>
                </div>
                <div class="quick-action" onclick="App.navigate('leave')">
                  <div class="quick-action__icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg></div>
                  <span class="quick-action__label">Nghỉ phép</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>`;
  },

  async afterRender() {
    const user = Auth.getUser();
    const isAdmin = user?.role === 'ADMIN';

    // Helper lấy local date string YYYY-MM-DD
    const getLocalDateStr = (d) => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    
    const todayObj = new Date();
    const today = getLocalDateStr(todayObj);
    const dateTo = today;
    const dateFromObj = new Date(todayObj.getTime() - 6 * 24 * 60 * 60 * 1000);
    const dateFrom = getLocalDateStr(dateFromObj);

    // Load data from API in parallel
    const [statsRes, todayAttRes, recentAttRes, auditRes] = await Promise.all([
      isAdmin ? DataService.getDashboardStats() : Promise.resolve({
        totalEmployees: 0, attendanceToday: 0, totalPayroll: 0, openTickets: 0, isEmployee: true
      }),
      DataService.getAttendance({ per_page: 100, date_from: today, date_to: today }),
      DataService.getAttendance({ per_page: 100, date_from: dateFrom, date_to: dateTo }),
      isAdmin ? DataService.getAuditLogs({ per_page: 5 }) : Promise.resolve({ items: [] }),
    ]);

    this._stats = statsRes;
    this._activities = auditRes.items || [];

    const todayRecords = todayAttRes.items || [];
    const actualCheckedInCount = todayRecords.filter(x => ['PRESENT', 'LATE', 'HALF_DAY'].includes(x.record_status)).length;
    this._stats.attendanceToday = actualCheckedInCount;

    this.renderStats(this._stats);
    this.renderChart(recentAttRes.items || [], this._stats.totalEmployees || 1);
    this.renderDonut(todayRecords, this._stats);
    this.renderActivities(this._activities);

    if (this._stats.isEmployee) {
      this.renderEmployeeRecentAttendance(recentAttRes.items || []);
    }
  },

  renderEmployeeRecentAttendance(attRecords) {
    const tbody = document.getElementById('employeeAttTableBody');
    if (!tbody) return;

    if (!attRecords.length) {
      tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><div class="empty-state__title">Chưa có dữ liệu chấm công</div></div></td></tr>';
      return;
    }

    tbody.innerHTML = attRecords.map((r, i) => {
      const isLeave = r.record_status === 'ON_LEAVE';
      const timeIn = (isLeave || !r.check_in_at) ? '—' : new Date(r.check_in_at).toLocaleTimeString('vi-VN', {hour:'2-digit',minute:'2-digit'});
      const timeOut = (isLeave || !r.check_out_at) ? '—' : new Date(r.check_out_at).toLocaleTimeString('vi-VN', {hour:'2-digit',minute:'2-digit'});
      const mins = r.worked_minutes || 0;
      const durationStr = isLeave ? '—' : (mins > 0 ? `${Math.floor(mins / 60)}h ${mins % 60}m` : '—');
      return `
        <tr class="anim-fade-in-up" style="animation-delay:${i*40}ms">
          <td><strong>${Utils.formatDate(r.work_date)}</strong></td>
          <td>${timeIn}</td>
          <td>${timeOut}</td>
          <td>${durationStr}</td>
          <td>${Components.statusBadge(r.record_status)}</td>
        </tr>`;
    }).join('');
  },

  renderStats(s) {
    const dashStats = document.getElementById('dashStats');
    if (!dashStats) return;

    const svgUsers = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>';
    const svgCheck = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';
    const svgDollar = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>';
    const svgAlert = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';

    dashStats.innerHTML = [
      Components.statCard({ icon: svgUsers, label: 'Tổng nhân viên', value: s.totalEmployees || 0, colorClass: 'stat-card__icon--primary' }),
      Components.statCard({ icon: svgCheck, label: 'Chấm công hôm nay', value: s.attendanceToday || 0, colorClass: 'stat-card__icon--success' }),
      Components.statCard({ icon: svgDollar, label: 'Quỹ lương gần nhất', value: s.totalPayroll > 0 ? Utils.formatCurrency(s.totalPayroll) : '—', colorClass: 'stat-card__icon--primary' }),
      Components.statCard({ icon: svgAlert, label: 'Khiếu nại đang mở', value: s.openTickets || 0, colorClass: 'stat-card__icon--warning' }),
    ].join('');
  },

  renderChart(attRecords, totalEmployees) {
    const barsContainer = document.getElementById('chartBars');
    const labelsContainer = document.getElementById('chartLabels');
    if (!barsContainer) return;

    barsContainer.innerHTML = '';
    labelsContainer.innerHTML = '';

    // Khởi tạo danh sách 7 ngày gần nhất tính đến hôm nay
    const last7Days = [];
    for (let i = 6; i >= 0; i--) {
      const d = new Date();
      d.setDate(d.getDate() - i);
      const dateStr = d.toISOString().slice(0, 10);
      
      // Định dạng nhãn tiếng Việt
      const weekdays = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
      const dayLabel = weekdays[d.getDay()];
      const dateLabel = `${d.getDate()}/${d.getMonth() + 1}`;

      last7Days.push({
        dateStr,
        dayLabel,
        dateLabel,
        count: 0
      });
    }

    // Đếm số nhân viên chấm công đi làm (PRESENT, LATE, HALF_DAY) trên mỗi ngày
    attRecords.forEach(r => {
      const rDate = (r.work_date || '').slice(0, 10);
      const day = last7Days.find(d => d.dateStr === rDate);
      if (day) {
        if (r.record_status === 'PRESENT' || r.record_status === 'LATE' || r.record_status === 'HALF_DAY') {
          day.count++;
        }
      }
    });

    const maxVal = totalEmployees || 1;

    last7Days.forEach((day, i) => {
      const pct = Math.min((day.count / maxVal) * 100, 100);
      const bar = document.createElement('div');
      bar.className = 'chart-bar';
      bar.dataset.value = `${day.count} NV`;
      bar.style.height = '0%';
      barsContainer.appendChild(bar);
      
      // Thêm animation mượt mà cho các cột
      setTimeout(() => { bar.style.height = pct + '%'; }, 100 + i * 80);
    });

    labelsContainer.innerHTML = last7Days.map(day => {
      return `
        <div style="text-align:center">
          <span style="font-size:var(--fs-xs);color:var(--clr-gray-600);display:block;font-weight:var(--fw-medium)">${day.dayLabel}</span>
          <span style="font-size:9px;color:var(--clr-gray-400);display:block">${day.dateLabel}</span>
        </div>`;
    }).join('');
  },

  renderDonut(attRecords, stats) {
    const donutArea = document.getElementById('donutArea');
    if (!donutArea) return;

    const total = stats.totalEmployees || 1;
    // Đúng field: record_status (không phải status)
    const present  = attRecords.filter(x => x.record_status === 'PRESENT').length;
    const late     = attRecords.filter(x => x.record_status === 'LATE').length;
    const onLeave  = attRecords.filter(x => x.record_status === 'ON_LEAVE').length;
    const halfDay  = attRecords.filter(x => x.record_status === 'HALF_DAY').length;
    const checkedIn = present + late + halfDay;
    const absent   = Math.max(0, total - (checkedIn + onLeave));

    donutArea.innerHTML = `
      <div class="donut-chart">
        <svg viewBox="0 0 36 36" style="transform:rotate(-90deg)">
          <circle cx="18" cy="18" r="14" fill="none" stroke="var(--clr-gray-100)" stroke-width="4"/>
          <circle cx="18" cy="18" r="14" fill="none" stroke="var(--clr-primary-500)" stroke-width="4"
            stroke-dasharray="${present / total * 88} ${88 - present / total * 88}"
            stroke-linecap="round" style="transition:stroke-dasharray 1.5s var(--ease-out)"/>
          <circle cx="18" cy="18" r="14" fill="none" stroke="var(--clr-warning)" stroke-width="4"
            stroke-dasharray="${late / total * 88} ${88 - late / total * 88}"
            stroke-dashoffset="-${present / total * 88}"
            stroke-linecap="round" style="transition:stroke-dasharray 1.5s var(--ease-out)"/>
        </svg>
        <div class="donut-chart__center">
          <div class="donut-chart__value">${checkedIn}</div>
          <div class="donut-chart__label">đã chấm</div>
        </div>
      </div>
      <div class="donut-legend">
        <div class="donut-legend__item"><span class="donut-legend__dot" style="background:var(--clr-primary-500)"></span> Có mặt: ${present}</div>
        <div class="donut-legend__item"><span class="donut-legend__dot" style="background:var(--clr-warning)"></span> Đi muộn: ${late}</div>
        <div class="donut-legend__item"><span class="donut-legend__dot" style="background:var(--clr-success)"></span> Nghỉ phép: ${onLeave}</div>
        <div class="donut-legend__item"><span class="donut-legend__dot" style="background:var(--clr-gray-300)"></span> Chưa chấm: ${absent}</div>
      </div>`;
  },

  renderActivities(logs) {
    const feed = document.getElementById('activityFeed');
    if (!feed) return;
    if (!logs.length) {
      feed.innerHTML = '<div style="text-align:center;padding:var(--space-4);color:var(--clr-gray-400)">Chưa có hoạt động</div>';
      return;
    }
    feed.innerHTML = logs.map(a => {
      const typeMap = { CREATE: 'success', UPDATE: 'primary', DELETE: 'danger', LOGIN: 'primary', LOCK: 'warning' };
      const type = typeMap[a.action] || typeMap[a.event_type] || 'primary';
      return `
        <div class="activity-item">
          <span class="activity-item__dot activity-item__dot--${type}"></span>
          <div class="activity-item__content">
            <div class="activity-item__text"><strong>${a.user?.full_name || a.causer_name || 'Hệ thống'}</strong> ${a.description || a.event_type || ''}</div>
            <div class="activity-item__time">${Utils.timeAgo(a.created_at)}</div>
          </div>
        </div>`;
    }).join('');
  },

  async exportPDF() {
    try {
      if (typeof window.jspdf === 'undefined') {
        Components.toast('Thư viện PDF chưa sẵn sàng', 'danger');
        return;
      }
      const getLocalDateStr = (d) => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
      const todayObj = new Date();
      const dateTo = getLocalDateStr(todayObj);
      const dateFromObj = new Date(todayObj.getTime() - 6 * 24 * 60 * 60 * 1000);
      const dateFrom = getLocalDateStr(dateFromObj);

      // Lấy dữ liệu
      const [attRes, ticketRes] = await Promise.all([
        DataService.getAttendance({ per_page: 100, date_from: dateFrom, date_to: dateTo }),
        DataService.getTickets({ per_page: 100, date_from: dateFrom, date_to: dateTo }),
      ]);

      const attLogs = attRes.items || [];
      const tickets = ticketRes.items || [];
      const s = this._stats;

      const { jsPDF } = window.jspdf;
      const doc = new jsPDF();

      // Tải font Roboto để hỗ trợ tiếng Việt
      try {
        const fontRes = await fetch('https://cdn.jsdelivr.net/npm/roboto-font@0.1.0/fonts/Roboto/roboto-regular-webfont.ttf');
        const fontBuf = await fontRes.arrayBuffer();
        const fontBase64 = btoa(new Uint8Array(fontBuf).reduce((data, byte) => data + String.fromCharCode(byte), ''));
        doc.addFileToVFS("Roboto-Regular.ttf", fontBase64);
        doc.addFont("Roboto-Regular.ttf", "Roboto", "normal");
        doc.setFont("Roboto");
      } catch (e) {
        console.warn('Could not load Roboto font, fallback to standard', e);
      }

      doc.setFontSize(18);
      doc.text('BÁO CÁO HOẠT ĐỘNG NHÂN SỰ', 14, 20);
      doc.setFontSize(11);
      doc.text(`Ngày xuất: ${Utils.formatDate(dateTo)}`, 14, 28);

      // Thống kê tổng quan
      doc.setFontSize(14);
      doc.text('1. TỔNG QUAN', 14, 40);

      doc.setFontSize(10);
      doc.text(`- Nhân viên đang hoạt động: ${s?.totalEmployees || 0}`, 14, 48);
      doc.text(`- Chấm công hôm nay: ${s?.attendanceToday || 0}`, 14, 54);
      doc.text(`- Quỹ lương gần nhất: ${s?.totalPayroll > 0 ? Utils.formatNumber(s.totalPayroll) + ' ₫' : '0 ₫'}`, 14, 60);
      doc.text(`- Ticket đang mở: ${s?.openTickets || 0}`, 14, 66);

      // Bảng chấm công 7 ngày
      doc.setFontSize(14);
      doc.text('2. CHẤM CÔNG (7 NGÀY QUA)', 14, 78);

      const attHeaders = [['Ngày', 'Nhân viên', 'Trạng thái', 'Giờ làm (phút)']];
      const attData = attLogs.map(r => [
        Utils.formatDate(r.work_date),
        r.employee?.full_name || 'Không rõ',
        r.record_status,
        String(r.worked_minutes || 0)
      ]);

      doc.autoTable({
        startY: 82,
        head: attHeaders,
        body: attData,
        styles: { font: 'Roboto', fontSize: 9 }
      });

      // Bảng khiếu nại 7 ngày
      doc.setFontSize(14);
      let finalY = doc.lastAutoTable.finalY + 15;
      if (finalY > 250) {
        doc.addPage();
        finalY = 20;
      }
      doc.text('3. KHIẾU NẠI (7 NGÀY QUA)', 14, finalY);

      const ticketHeaders = [['Ngày tạo', 'Nhân viên', 'Loại', 'Trạng thái']];
      const ticketData = tickets.map(r => [
        Utils.formatDate(r.created_at),
        r.employee?.full_name || 'Không rõ',
        r.related_entity_type || 'Khác',
        r.status
      ]);

      doc.autoTable({
        startY: finalY + 4,
        head: ticketHeaders,
        body: ticketData,
        styles: { font: 'Roboto', fontSize: 9 }
      });

      doc.save(`bao_cao_nhan_su_${dateTo}.pdf`);
      Components.toast('Đã xuất báo cáo PDF', 'success');
    } catch (e) {
      console.error('[exportPDF]', e);
      Components.toast('Lỗi khi xuất báo cáo PDF', 'danger');
    }
  },
};
