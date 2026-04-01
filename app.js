const API_BASE = 'api/';

async function apiFetch(endpoint, options = {}) {
  const method = (options.method || 'GET').toUpperCase();
  const headers = { ...(options.headers || {}) };

  if (options.body && !(options.body instanceof FormData) && !headers['Content-Type']) {
    headers['Content-Type'] = 'application/json';
  }

  const res = await fetch(API_BASE + endpoint, {
    credentials: 'include',
    ...options,
    method,
    headers,
  });

  let data = null;
  const ct = res.headers.get('content-type') || '';
  if (ct.includes('application/json')) {
    data = await res.json();
  } else {
    data = await res.text();
  }

  if (!res.ok) {
    const msg = data && typeof data === 'object' && data.error ? data.error : `API hiba (${res.status})`;
    const err = new Error(msg);
    err.status = res.status;
    throw err;
  }

  return data;
}

function esc(v) {
  return String(v ?? '').replace(/[&<>\"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
}

function qs(name) {
  return new URLSearchParams(location.search).get(name);
}

function showMessage(id, text, kind = 'alert') {
  const el = document.getElementById(id);
  if (!el) return;
  el.innerHTML = `<div class="${kind === 'success' ? 'success' : 'alert'}">${esc(text)}</div>`;
}

async function getMe() {
  return apiFetch('me.php');
}

async function requireLogin() {
  try {
    return await getMe();
  } catch (e) {
    if (e.status === 401) {
      const next = encodeURIComponent(location.pathname.split('/').pop() + location.search);
      location.href = `login.html?next=${next}`;
      return null;
    }
    throw e;
  }
}

async function requireAdmin() {
  const me = await requireLogin();
  if (!me) return null;
  if (me.role !== 'admin') {
    document.getElementById('page').innerHTML = '<div class="card alert">Ehhez admin jogosultság kell.</div>';
    return null;
  }
  return me;
}

function renderTopbar(user) {
  const links = [
    ['index.html', 'Kérdések'],
    ['question.html', 'Szavazás'],
    ['results.html', 'Eredmények'],
  ];

  if (user.role === 'admin') {
    links.push(['admin.html', 'Új kérdés']);
    links.push(['manage.html', 'Admin']);
  }

  return `
    <div class="header">
      <div>
        <strong>${esc(user.name)}</strong>
        <span class="badge ${user.role === 'admin' ? 'open' : ''}">${esc(user.role)}</span>
      </div>
      <div class="nav">
        ${links.map(([href, label]) => `<a href="${href}">${label}</a>`).join('')}
        <button onclick="logoutNow()">Kilépés</button>
      </div>
    </div>
  `;
}

async function initTopbar({ admin = false } = {}) {
  const user = admin ? await requireAdmin() : await requireLogin();
  if (!user) return null;
  const topbar = document.getElementById('topbar');
  if (topbar) topbar.innerHTML = renderTopbar(user);
  return user;
}

async function logoutNow() {
  await apiFetch('logout.php', { method: 'POST' });
  location.href = 'login.html';
}
