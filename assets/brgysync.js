(() => {
  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function normalizeName(value) {
    return String(value ?? '')
      .toLowerCase()
      .replace(/[^a-z0-9\s,]+/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function normalizeLeaderKey(value) {
    return String(value ?? '')
      .toLowerCase()
      .replace(/\s*\(former leader\)\s*$/i, '')
      .replace(/[^a-z0-9\s]+/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function tokenizeName(value) {
    return String(value ?? '')
      .toLowerCase()
      .replace(/[^a-z0-9\s]+/g, ' ')
      .split(/\s+/)
      .filter((t) => t.length >= 2);
  }

  function nameSignature(value) {
    const clean = String(value ?? '')
      .toLowerCase()
      .replace(/[^a-z0-9\s,]+/g, ' ')
      .trim();
    if (!clean) return '';

    if (clean.includes(',')) {
      const [lastPart, restPart = ''] = clean.split(',', 2);
      const last = lastPart.trim().split(/\s+/).filter(Boolean).pop() || '';
      const first = restPart.trim().split(/\s+/).filter(Boolean)[0] || '';
      return last && first ? `${last}|${first}` : '';
    }

    const parts = clean.split(/\s+/).filter(Boolean);
    if (parts.length < 2) return '';
    return `${parts[parts.length - 1]}|${parts[0]}`;
  }

  function normalizeRole(role) {
    const clean = String(role ?? 'admin').trim().toLowerCase();
    return clean === 'staff' ? 'staff' : 'admin';
  }

  function canDeleteRecords(role) {
    return normalizeRole(role) === 'admin';
  }

  function canModifyGlobalSettings(role) {
    return normalizeRole(role) === 'admin';
  }

  function applyRolePermissions(role, root = document) {
    const isAdmin = normalizeRole(role) === 'admin';
    if (!root || typeof root.querySelectorAll !== 'function') return;

    root.querySelectorAll('[data-requires-admin="true"]').forEach((el) => {
      el.classList.toggle('hidden', !isAdmin);
      if ('disabled' in el) {
        el.disabled = !isAdmin;
      }
    });
  }

  let toastTimer = null;

  function showToast(message, isError = false) {
    const banner = document.getElementById('toastBanner');
    if (!banner) return;

    const card = document.getElementById('toastCard');
    const heading = document.getElementById('toastHeading');
    const msgEl = document.getElementById('toastMessage');

    const toneCls = isError
      ? 'border-rose-300 bg-rose-50/95 text-rose-950'
      : 'border-emerald-300 bg-emerald-50/95 text-emerald-950';

    if (card && heading && msgEl) {
      card.className = `pointer-events-auto w-full max-w-xl rounded-2xl border px-5 py-4 shadow-2xl backdrop-blur-md transition-all duration-200 flex items-start justify-between gap-4 ${toneCls}`;
      heading.textContent = isError ? 'Error' : 'Success';
      msgEl.textContent = String(message ?? '');
    } else {
      banner.className = `no-print rounded-xl border px-4 py-3 text-sm font-medium shadow-xs ${toneCls}`;
      banner.textContent = String(message ?? '');
    }

    banner.classList.remove('hidden');

    if (toastTimer) {
      clearTimeout(toastTimer);
    }
    toastTimer = setTimeout(() => {
      banner.classList.add('hidden');
    }, isError ? 6000 : 3800);
  }

  async function apiPost(url, payload = {}, csrfToken = '') {
    const body = { ...(payload || {}) };
    if (csrfToken && !body.csrf_token) {
      body.csrf_token = csrfToken;
    }

    const headers = {
      'Content-Type': 'application/json',
      Accept: 'application/json',
    };
    if (csrfToken) {
      headers['X-CSRF-Token'] = csrfToken;
    }

    const res = await fetch(url, {
      method: 'POST',
      headers,
      body: JSON.stringify(body),
    });

    const data = await res.json().catch(() => ({}));
    if (!res.ok || data.ok === false) {
      const err = new Error(data.error || `Request failed (${res.status}).`);
      if (data.code) {
        err.code = data.code;
      }
      throw err;
    }

    return data;
  }

  function debounce(fn, wait = 160) {
    let timer = null;
    return function debounced(...args) {
      if (timer) {
        clearTimeout(timer);
      }
      timer = setTimeout(() => {
        fn.apply(this, args);
      }, wait);
    };
  }

  window.BrgySync = {
    escapeHtml,
    normalizeName,
    normalizeLeaderKey,
    tokenizeName,
    nameSignature,
    normalizeRole,
    canDeleteRecords,
    canModifyGlobalSettings,
    applyRolePermissions,
    showToast,
    apiPost,
    debounce,
  };
})();