/* ──────────────────────────────────────────────
   Auth — Login / Logout / Session (Real API)
   ────────────────────────────────────────────── */

const Auth = {
  SESSION_KEY: 'wfai_session',

  /** Get current session */
  getSession() {
    try {
      const raw = localStorage.getItem(this.SESSION_KEY);
      if (!raw) return null;
      const session = JSON.parse(raw);
      if (session.expires_at && new Date(session.expires_at) < new Date()) {
        this.clearSession();
        return null;
      }
      return session;
    } catch { return null; }
  },

  /** Save session */
  saveSession(user, token) {
    const session = {
      user,
      token,
      logged_in_at: new Date().toISOString(),
      expires_at: new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString(),
    };
    localStorage.setItem(this.SESSION_KEY, JSON.stringify(session));
  },

  /** Clear session */
  clearSession() {
    localStorage.removeItem(this.SESSION_KEY);
  },

  /** Check if logged in */
  isLoggedIn() {
    return this.getSession() !== null;
  },

  /** Get current user */
  getUser() {
    return this.getSession()?.user || null;
  },

  /** Get token */
  getToken() {
    return this.getSession()?.token || null;
  },

  /** Login via API */
  async login(email, password) {
    try {
      const res = await fetch(`${API_BASE}/auth/login`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ email, password }),
      });

      const json = await res.json();

      if (res.ok && json.success && json.data) {
        const user = json.data.user;
        const token = json.data.token;
        this.saveSession(user, token);
        return { success: true, user };
      }

      // Return server error message
      return {
        success: false,
        message: json.message || 'Đăng nhập thất bại.',
        errors: json.errors || null,
      };
    } catch (err) {
      console.error('[Auth] Login error:', err);
      return {
        success: false,
        message: 'Không thể kết nối đến server. Vui lòng kiểm tra backend đang chạy trên port 8000.',
      };
    }
  },

  /** Logout via API */
  async logout() {
    try {
      const session = this.getSession();
      if (session?.token) {
        await fetch(`${API_BASE}/auth/logout`, {
          method: 'POST',
          headers: {
            'Authorization': `Bearer ${session.token}`,
            'Accept': 'application/json',
          },
        });
      }
    } catch { /* ignore network errors during logout */ }
    this.clearSession();
  },

  /** Refresh user profile from API */
  async refreshProfile() {
    try {
      const res = await Api.get('me');
      if (res?.success && res.data?.user) {
        const session = this.getSession();
        if (session) {
          session.user = res.data.user;
          localStorage.setItem(this.SESSION_KEY, JSON.stringify(session));
        }
        return res.data.user;
      }
    } catch { /* ignore */ }
    return null;
  },
};
