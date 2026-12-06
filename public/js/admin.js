/* Courtside - helper JS bersama (dibuat Naufal).
   Pakai: const { api, esc, toast } = window.CS;
   api('/admin/users') memanggil GET /api/admin/users memakai cookie sesi + token CSRF. */
(function () {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

  async function api(path, { method = 'GET', body } = {}) {
    const res = await fetch('/api' + path, {
      method,
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrf,
        ...(body ? { 'Content-Type': 'application/json' } : {}),
      },
      body: body ? JSON.stringify(body) : undefined,
    });

    let data = null;
    try { data = await res.json(); } catch (e) { /* respons kosong */ }

    if (!res.ok) {
      if (res.status === 401) { window.location.href = '/login'; }
      const err = new Error((data && data.message) || 'Terjadi kesalahan. Coba lagi.');
      err.status = res.status;
      err.errors = (data && data.errors) || {};
      throw err;
    }
    return data;
  }

  function esc(value) {
    return String(value ?? '').replace(/[&<>"']/g, (c) => (
      { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
    ));
  }

  function toast(message, type) {
    let box = document.querySelector('.toasts');
    if (!box) {
      box = document.createElement('div');
      box.className = 'toasts';
      box.setAttribute('role', 'status');
      document.body.appendChild(box);
    }
    const el = document.createElement('div');
    el.className = 'toast' + (type === 'bad' ? ' toast-bad' : '');
    el.textContent = message;
    box.appendChild(el);
    setTimeout(() => el.remove(), 3500);
  }

  window.CS = { api, esc, toast };
})();
