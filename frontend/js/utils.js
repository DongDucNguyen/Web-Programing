/* ──────────────────────────────────────────────
   Utility helpers
   ────────────────────────────────────────────── */

const Utils = {
  /** Format number with thousand separators */
  formatNumber(n) {
    if (n === null || n === undefined || isNaN(Number(n))) return n;
    return new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 }).format(Math.round(Number(n)));
  },

  /** Format currency (VND) */
  formatCurrency(n) {
    if (n === null || n === undefined || isNaN(Number(n))) return n;
    return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 0 }).format(Math.round(Number(n)));
  },

  /** Format date */
  formatDate(dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    return d.toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric' });
  },

  /** Relative time */
  timeAgo(dateStr) {
    const d = new Date(dateStr);
    const now = new Date();
    const diff = Math.floor((now - d) / 1000);
    if (diff < 60) return 'Vừa xong';
    if (diff < 3600) return `${Math.floor(diff / 60)} phút trước`;
    if (diff < 86400) return `${Math.floor(diff / 3600)} giờ trước`;
    if (diff < 604800) return `${Math.floor(diff / 86400)} ngày trước`;
    return Utils.formatDate(dateStr);
  },

  /** Generate initials from name */
  initials(name) {
    if (!name) return '??';
    return name.split(' ').map(w => w[0]).slice(0, 2).join('').toUpperCase();
  },

  /** Debounce */
  debounce(fn, ms = 300) {
    let timer;
    return (...args) => {
      clearTimeout(timer);
      timer = setTimeout(() => fn.apply(this, args), ms);
    };
  },

  /** Safe DOM query */
  $(sel, root = document) { return root.querySelector(sel); },
  $$(sel, root = document) { return [...root.querySelectorAll(sel)]; },

  /** Animate counter */
  animateCount(el, target, duration = 1200) {
    const start = 0;
    const startTime = performance.now();
    const step = (now) => {
      const progress = Math.min((now - startTime) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = Utils.formatNumber(Math.floor(start + (target - start) * eased));
      if (progress < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  },

  /** Create ripple effect */
  ripple(e, btnElement) {
    const btn = btnElement || e.currentTarget;
    if (!btn || !btn.getBoundingClientRect) return;
    const circle = document.createElement('span');
    const diameter = Math.max(btn.clientWidth, btn.clientHeight);
    const radius = diameter / 2;
    circle.style.width = circle.style.height = `${diameter}px`;
    circle.style.left = `${e.clientX - btn.getBoundingClientRect().left - radius}px`;
    circle.style.top = `${e.clientY - btn.getBoundingClientRect().top - radius}px`;
    circle.classList.add('ripple');
    const existing = btn.querySelector('.ripple');
    if (existing) existing.remove();
    btn.appendChild(circle);
  },
};
