// -----------------------------------------------------------------------------
// Közös frontend helper (API + auth + UI)
// -----------------------------------------------------------------------------

const API_BASE = 'api/';

async function apiFetch(endpoint, opts = {}) {
  const method = (opts.method || 'GET').toUpperCase();
  const headers = { ...(opts.headers || {}) };

  // JSON body esetén automatikus Content-Type
  const hasBody = Object.prototype.hasOwnProperty.call(opts, 'body');
  const bodyIsForm = hasBody && (opts.body instanceof FormData);
  if (method !== 'GET' && !bodyIsForm && !headers['Content-Type'] && !headers['content-type']) {
    headers['Content-Type'] = 'application/json';
  }

  const res = await fetch(API_BASE + endpoint, {
    credentials: 'include',
    ...opts,
    method,
    headers,
  });

  let data = null;
  const ct = res.headers.get('content-type') || '';
  if (ct.includes('application/json')) {
    try { data = await res.json(); } catch { data = null; }
  } else {
    try { data = await res.text(); } catch { data = null; }
  }

  if (!res.ok) {
    const msg = (data && typeof data === 'object' && data.error)
      ? data.error
      : `API hiba (${res.status})`;
    const err = new Error(msg);
    err.status = res.status;
    err.data = data;
    throw err;
  }

  return data;
}

function qs(name) {
  return new URLSearchParams(window.location.search).get(name);
}

function esc(s) {
  return String(s).replace(/[&<>"]/g, (c) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
  }[c]));
}

function setHtml(id, html) {
  const el = document.getElementById(id);
  if (el) el.innerHTML = html;
}

function setText(id, text) {
  const el = document.getElementById(id);
  if (el) el.textContent = text;
}

function showMessage(id, message, kind = 'alert') {
  const el = document.getElementById(id);
  if (!el) return;
  const cls = kind === 'success' ? 'success' : 'alert';
  el.innerHTML = `<div class="${cls}">${esc(message)}</div>`;
}

async function getMe() {
  return apiFetch('me.php');
}

async function ensureLoggedIn() {
  try {
    return await getMe();
  } catch (e) {
    if (e.status === 401) {
      const next = encodeURIComponent(location.pathname + location.search);
      location.href = `login.html?next=${next}`;
      return null;
    }
    throw e;
  }
}

async function ensureAdmin() {
  const user = await ensureLoggedIn();
  if (!user) return null;
  if (user.role !== 'admin') {
    const container = document.getElementById('page');
    if (container) {
      container.innerHTML = `<div class="card alert">Admin jogosultság szükséges ehhez az oldalhoz.</div>`;
    }
    return null;
  }
  return user;
}

function renderTopbar(user) {
  const links = [
    { href: 'index.html', label: 'Kezdőlap' },
    { href: 'question.html', label: 'Szavazás' },
    { href: 'results.html', label: 'Eredmények' },
  ];

  if (user.role === 'admin') {
    links.push({ href: 'admin.html', label: 'Új kérdés' });
    links.push({ href: 'manage.html', label: 'Kérdéskezelés' });
  }

  const linkHtml = links.map(l => `<a href="${l.href}">${esc(l.label)}</a>`).join('');

  const roleBadge = user.role === 'admin'
    ? '<span class="badge open">admin</span>'
    : '<span class="badge">user</span>';

  return `
    <div class="header">
      <div>
        <div><strong>${esc(user.name)}</strong> ${roleBadge}</div>
        <small class="muted">uid: ${user.uid}</small>
      </div>
      <div class="nav">
        ${linkHtml}
        <button onclick="logoutNow()">Kilépés</button>
      </div>
    </div>
  `;
}

async function initTopbar({ admin = false } = {}) {
  const user = admin ? await ensureAdmin() : await ensureLoggedIn();
  if (!user) return null;

  const tb = document.getElementById('topbar');
  if (tb) tb.innerHTML = renderTopbar(user);

  return user;
}

async function logoutNow() {
  try {
    await apiFetch('logout.php', { method: 'POST' });
  } finally {
    location.href = 'logout.html';
  }
}

function formatDate(s) {
  if (!s) return '';
  return String(s).replace('T', ' ').replace('.000Z', '');
}
