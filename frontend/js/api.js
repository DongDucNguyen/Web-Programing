/* ──────────────────────────────────────────────
   API Client — Real Backend (Laravel :8000)
   Response format: { success, message, data, meta }
   ────────────────────────────────────────────── */

const API_BASE = 'http://127.0.0.1:8000/api';

const Api = {
  /**
   * Core request handler with auth token injection
   * @returns {{ success: boolean, data: any, message: string } | null}
   */
  async request(method, endpoint, body = null) {
    try {
      const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      };
      const session = Auth.getSession();
      if (session?.token) {
        headers['Authorization'] = `Bearer ${session.token}`;
      }
      const opts = { method, headers };
      if (body && method !== 'GET') opts.body = JSON.stringify(body);
      const res = await fetch(`${API_BASE}/${endpoint.replace(/^\//, '')}`, opts);

      // Handle 401 → force logout
      if (res.status === 401) {
        Auth.clearSession();
        App.showLogin();
        Components.toast('Phiên đăng nhập đã hết hạn', 'warning');
        return null;
      }

      const json = await res.json();
      return json;
    } catch (err) {
      console.error(`[Api] ${method} ${endpoint}`, err);
      return null;
    }
  },

  get(endpoint) { return this.request('GET', endpoint); },
  post(endpoint, b) { return this.request('POST', endpoint, b); },
  patch(endpoint, b) { return this.request('PATCH', endpoint, b); },
  delete(endpoint) { return this.request('DELETE', endpoint); },
};

/* ══════════════════════════════════════════════
   DataService — Bridge between UI and API
   Replaces MockData for all modules
   ══════════════════════════════════════════════ */

const DataService = {
  /* ── cache for dashboard stats ───────────────── */
  _cachedStats: null,
  _cachedEmployees: null,

  /* ── Auth / Profile ─────────────────────────── */
  async updateProfile(data) {
    const res = await Api.patch('me/profile', data);
    return res;
  },
  async changePassword(data) {
    const res = await Api.patch('me/password', data);
    return res;
  },

  /* ── Employees ──────────────────────────────── */
  async getEmployees(params = {}) {
    const qs = new URLSearchParams(params).toString();
    const res = await Api.get(`employees?${qs}`);
    if (res?.success) {
      this._cachedEmployees = res.data.items;
      return res.data;
    }
    return { items: [], pagination: { current_page: 1, total: 0, last_page: 1, per_page: 15 } };
  },

  async createEmployee(data) {
    const res = await Api.post('employees', data);
    return res;
  },

  async updateEmployee(id, data) {
    const res = await Api.patch(`employees/${id}`, data);
    return res;
  },

  async lockEmployee(id, reason) {
    const res = await Api.patch(`employees/${id}/lock`, { reason });
    return res;
  },

  async unlockEmployee(id, reason) {
    const res = await Api.patch(`employees/${id}/unlock`, { reason });
    return res;
  },

  async deleteEmployee(id) {
    const res = await Api.delete(`employees/${id}`);
    return res;
  },

  async getEmployeeExportUrl() {
    const res = await Api.post('employees/export/url');
    return res;
  },

  /* ── Attendance ─────────────────────────────── */
  async getAttendance(params = {}) {
    const qs = new URLSearchParams(params).toString();
    const res = await Api.get(`attendance?${qs}`);
    if (res?.success) return res.data;
    return { items: [], pagination: { current_page: 1, total: 0, last_page: 1, per_page: 15 } };
  },

  async createManualAttendance(data) {
    return await Api.post('attendance/manual', data);
  },

  async importAttendance(rows) {
    return await Api.post('attendance/import', { rows });
  },

  async adjustAttendance(id, data) {
    return await Api.patch(`attendance/${id}`, data);
  },

  /* ── Leave Requests ─────────────────────────── */
  async getLeaveRequests(params = {}) {
    const qs = new URLSearchParams(params).toString();
    const res = await Api.get(`leave-requests?${qs}`);
    if (res?.success) return res.data;
    return { items: [], pagination: { current_page: 1, total: 0, last_page: 1, per_page: 15 } };
  },

  async createLeaveRequest(data) {
    return await Api.post('leave-requests', data);
  },

  async approveLeave(id) {
    return await Api.post(`leave-requests/${id}/approve`);
  },

  async rejectLeave(id, reason) {
    return await Api.post(`leave-requests/${id}/reject`, { reason });
  },

  async cancelLeave(id) {
    return await Api.post(`leave-requests/${id}/cancel`);
  },

  /* ── Scheduling ─────────────────────────────── */
  async getSchedulePeriods(params = {}) {
    const qs = new URLSearchParams(params).toString();
    const res = await Api.get(`schedule-periods?${qs}`);
    if (res?.success) return res.data;
    return { items: [], pagination: { current_page: 1, total: 0, last_page: 1, per_page: 15 } };
  },

  async createSchedulePeriod(data) {
    return await Api.post('schedule-periods', data);
  },

  async openRegistration(periodId, data) {
    return await Api.post(`schedule-periods/${periodId}/open-registration`, data);
  },

  async publishSchedule(periodId) {
    return await Api.post(`schedule-periods/${periodId}/publish`);
  },

  async getScheduleSlots(params = {}) {
    const qs = new URLSearchParams(params).toString();
    const res = await Api.get(`schedule-slots?${qs}`);
    if (res?.success) return res.data;
    return { items: [], pagination: { current_page: 1, total: 0, last_page: 1, per_page: 15 } };
  },

  /* ── Payroll ────────────────────────────────── */
  async getPayrollPeriods(params = {}) {
    const qs = new URLSearchParams(params).toString();
    const res = await Api.get(`payroll-periods?${qs}`);
    if (res?.success) return res.data;
    return { items: [], pagination: { current_page: 1, total: 0, last_page: 1, per_page: 15 } };
  },

  async createPayrollPeriod(data) {
    return await Api.post('payroll-periods', data);
  },

  async deletePayrollPeriod(id) {
    return await Api.delete(`payroll-periods/${id}`);
  },

  async calculatePayroll(periodId) {
    return await Api.post(`payroll-periods/${periodId}/calculate`);
  },

  async publishPayroll(periodId) {
    return await Api.post(`payroll-periods/${periodId}/publish`);
  },

  async unpublishPayroll(periodId) {
    return await Api.post(`payroll-periods/${periodId}/unpublish`);
  },

  async getPayrollItems(periodId, params = {}) {
    const qs = new URLSearchParams(params).toString();
    const res = await Api.get(`payroll-periods/${periodId}/items?${qs}`);
    if (res?.success) return res.data;
    return { items: [], pagination: { current_page: 1, total: 0, last_page: 1, per_page: 15 } };
  },

  async getMyPayroll() {
    const res = await Api.get('me/payroll');
    if (res?.success) return res.data;
    return { items: [] };
  },

  /* ── Tickets ────────────────────────────────── */
  async getTickets(params = {}) {
    const qs = new URLSearchParams(params).toString();
    const res = await Api.get(`tickets?${qs}`);
    if (res?.success) return res.data;
    return { items: [], pagination: { current_page: 1, total: 0, last_page: 1, per_page: 15 } };
  },

  async createTicket(data) {
    return await Api.post('tickets', data);
  },

  async getTicket(id) {
    const res = await Api.get(`tickets/${id}`);
    return res?.success ? res.data.ticket : null;
  },

  async updateTicketStatus(id, status) {
    return await Api.patch(`tickets/${id}/status`, { status });
  },

  async resolveTicket(id, data) {
    return await Api.patch(`tickets/${id}/resolve`, data);
  },

  /* ── Audit Logs ─────────────────────────────── */
  async getAuditLogs(params = {}) {
    const qs = new URLSearchParams(params).toString();
    const res = await Api.get(`audit-logs?${qs}`);
    if (res?.success) return res.data;
    return { items: [], pagination: { current_page: 1, total: 0, last_page: 1, per_page: 15 } };
  },

  /* ── AI ─────────────────────────────────────── */
  async burnoutPrediction() {
    const res = await Api.post('ai/burnout');
    return res?.success ? res.data : null;
  },

  async schedulerSuggestion(periodId) {
    const res = await Api.post('ai/scheduler', { period_id: periodId });
    return res?.success ? res.data : null;
  },

  async weeklyReport(data) {
    const res = await Api.post('ai/weekly-report', data);
    return res?.success ? res.data : null;
  },

  /* ── Dashboard stats (aggregate) ────────────── */
  async getDashboardStats() {
    const today = new Date().toISOString().slice(0, 10);
    // Fetch multiple endpoints in parallel for dashboard
    const [empRes, attRes, payRes, ticketRes] = await Promise.all([
      Api.get('employees?per_page=1&role=EMPLOYEE'),
      Api.get(`attendance?per_page=1&date_from=${today}&date_to=${today}`),
      Api.get('payroll-periods?per_page=5'),
      Api.get('tickets?status=OPEN&per_page=1'),
    ]);

    // Lấy tổng lương từ kỳ lương đã xuất gần nhất (PUBLISHED)
    const payPeriods = payRes?.data?.items || [];
    const latestPay = payPeriods.find(p => p.status === 'PUBLISHED');

    return {
      totalEmployees: empRes?.data?.pagination?.total || 0,
      attendanceToday: attRes?.data?.pagination?.total || 0,
      totalPayroll: parseFloat(latestPay?.final_amount || 0),
      openTickets: ticketRes?.data?.pagination?.total || 0,
    };
  },
};
