@extends('layouts.admin')
@section('title', 'Pengguna')

@section('content')
  <header class="page-head">
    <div>
      <h1>Pengguna</h1>
      <p class="sub">Kelola akun admin, pemilik lapangan, dan penyewa.</p>
    </div>
    <button type="button" class="btn btn-primary" id="btn-new">Tambah pengguna</button>
  </header>

  <div class="toolbar toolbar-3">
    <input type="search" id="f-search" class="input" placeholder="Cari nama, email, atau no. HP" aria-label="Cari pengguna">
    <select id="f-role" class="input" aria-label="Filter role"><option value="">Semua role</option></select>
    <select id="f-status" class="input" aria-label="Filter status">
      <option value="">Semua status</option>
      <option value="active">Aktif</option>
      <option value="pending">Menunggu verifikasi</option>
      <option value="suspended">Diblokir</option>
      <option value="inactive">Nonaktif</option>
    </select>
  </div>

  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Pengguna</th><th>Role</th><th>Status</th><th>Terdaftar</th><th><span class="sr-only">Aksi</span></th></tr>
      </thead>
      <tbody id="rows"></tbody>
    </table>
  </div>
  <div class="pager" id="pager"></div>

  <dialog id="dlg" aria-labelledby="dlg-title">
    <form id="user-form" novalidate>
      <h2 id="dlg-title">Tambah pengguna</h2>
      <div class="dlg-grid">
        <div class="field full">
          <label for="u-name">Nama lengkap</label>
          <input id="u-name" name="name" class="input" autocomplete="off">
          <p class="field-error" data-err="name"></p>
        </div>
        <div class="field full">
          <label for="u-email">Email</label>
          <input id="u-email" name="email" type="email" class="input" autocomplete="off">
          <p class="field-error" data-err="email"></p>
        </div>
        <div class="field">
          <label for="u-phone">No. HP</label>
          <input id="u-phone" name="phone" type="tel" class="input" autocomplete="off">
          <p class="field-error" data-err="phone"></p>
        </div>
        <div class="field">
          <label for="u-password">Password</label>
          <input id="u-password" name="password" type="password" class="input" autocomplete="new-password">
          <p class="hint" id="pw-hint">Minimal 8 karakter.</p>
          <p class="field-error" data-err="password"></p>
        </div>
        <div class="field">
          <label for="u-role">Role</label>
          <select id="u-role" name="role_id" class="input"></select>
          <p class="field-error" data-err="role_id"></p>
        </div>
        <div class="field">
          <label for="u-status">Status</label>
          <select id="u-status" name="status" class="input">
            <option value="active">Aktif</option>
            <option value="pending">Menunggu verifikasi</option>
            <option value="suspended">Diblokir</option>
            <option value="inactive">Nonaktif</option>
          </select>
          <p class="field-error" data-err="status"></p>
        </div>
      </div>
      <p class="hint">Pemilik lapangan dengan status Aktif otomatis dianggap terverifikasi.</p>
      <div class="dlg-actions">
        <button type="button" class="btn btn-outline" id="btn-cancel">Batal</button>
        <button type="submit" class="btn btn-primary" id="btn-save">Simpan</button>
      </div>
    </form>
  </dialog>
@endsection

@push('scripts')
<script>
(() => {
  const { api, esc, toast } = window.CS;
  const $ = (s) => document.querySelector(s);

  const STATUS = { pending: 'Menunggu verifikasi', active: 'Aktif', suspended: 'Diblokir', inactive: 'Nonaktif' };
  const ME = Number(document.body.dataset.userId);

  const state = { page: 1, editingId: null };
  const cache = new Map();
  let roles = [];
  let searchTimer;

  const rows = $('#rows'), pager = $('#pager'), dlg = $('#dlg'), form = $('#user-form');

  // ---------- Muat data ----------
  async function loadRoles() {
    roles = (await api('/admin/roles')).data;
    const opts = roles.map((r) => `<option value="${r.id}">${esc(r.label)}</option>`).join('');
    $('#u-role').innerHTML = opts;
    $('#f-role').innerHTML = '<option value="">Semua role</option>'
      + roles.map((r) => `<option value="${esc(r.name)}">${esc(r.label)}</option>`).join('');
  }

  async function load() {
    rows.innerHTML = '<tr><td colspan="5" class="empty">Memuat…</td></tr>';
    const q = new URLSearchParams({ page: state.page, per_page: 10 });
    const search = $('#f-search').value.trim();
    if (search) q.set('search', search);
    if ($('#f-role').value) q.set('role', $('#f-role').value);
    if ($('#f-status').value) q.set('status', $('#f-status').value);

    try {
      const res = await api('/admin/users?' + q);
      cache.clear();
      res.data.forEach((u) => cache.set(u.id, u));
      renderRows(res.data);
      renderPager(res.meta);
    } catch (e) {
      rows.innerHTML = `<tr><td colspan="5" class="empty">${esc(e.message)}</td></tr>`;
      pager.innerHTML = '';
    }
  }

  function actionsFor(u) {
    const isMe = u.id === ME;
    const out = [`<button class="btn btn-ghost btn-sm" data-act="edit" data-id="${u.id}">Edit</button>`];
    if (u.status === 'pending') {
      out.push(`<button class="btn btn-primary btn-sm" data-act="verify" data-id="${u.id}">Verifikasi</button>`);
    }
    if (!isMe && u.status === 'active') {
      out.push(`<button class="btn btn-danger btn-sm" data-act="suspend" data-id="${u.id}">Blokir</button>`);
    }
    if (!isMe && (u.status === 'suspended' || u.status === 'inactive')) {
      out.push(`<button class="btn btn-ghost btn-sm" data-act="activate" data-id="${u.id}">Aktifkan</button>`);
    }
    if (!isMe) {
      out.push(`<button class="btn btn-danger btn-sm" data-act="delete" data-id="${u.id}">Hapus</button>`);
    }
    return out.join('');
  }

  function renderRows(list) {
    if (!list.length) {
      rows.innerHTML = '<tr><td colspan="5" class="empty">Tidak ada pengguna yang cocok. Ubah kata kunci atau filter.</td></tr>';
      return;
    }
    rows.innerHTML = list.map((u) => `
      <tr>
        <td class="name"><strong>${esc(u.name)}${u.id === ME ? ' (kamu)' : ''}</strong><span>${esc(u.email)}${u.phone ? ' · ' + esc(u.phone) : ''}</span></td>
        <td><span class="badge badge-role">${esc(u.role?.label)}</span></td>
        <td><span class="badge badge-${esc(u.status)}">${esc(STATUS[u.status] ?? u.status)}</span></td>
        <td>${new Date(u.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })}</td>
        <td><div class="actions">${actionsFor(u)}</div></td>
      </tr>`).join('');
  }

  function renderPager(m) {
    if (!m || m.total === 0) { pager.innerHTML = ''; return; }
    pager.innerHTML = `
      <span>Halaman ${m.current_page} dari ${m.last_page} · ${m.total} pengguna</span>
      <div class="btns">
        <button class="btn btn-outline btn-sm" data-page="${m.current_page - 1}" ${m.current_page <= 1 ? 'disabled' : ''}>Sebelumnya</button>
        <button class="btn btn-outline btn-sm" data-page="${m.current_page + 1}" ${m.current_page >= m.last_page ? 'disabled' : ''}>Berikutnya</button>
      </div>`;
  }

  // ---------- Form tambah / edit ----------
  function clearErrors() { form.querySelectorAll('[data-err]').forEach((p) => { p.textContent = ''; }); }

  function openForm(user) {
    clearErrors();
    form.reset();
    state.editingId = user ? user.id : null;
    $('#dlg-title').textContent = user ? 'Edit pengguna' : 'Tambah pengguna';
    $('#pw-hint').textContent = user ? 'Kosongkan jika password tidak diubah.' : 'Minimal 8 karakter.';
    if (user) {
      $('#u-name').value = user.name;
      $('#u-email').value = user.email;
      $('#u-phone').value = user.phone ?? '';
      $('#u-role').value = user.role.id;
      $('#u-status').value = user.status;
    } else {
      $('#u-role').value = roles.find((r) => r.name === 'renter')?.id ?? roles[0]?.id;
      $('#u-status').value = 'active';
    }
    dlg.showModal();
    $('#u-name').focus();
  }

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    clearErrors();
    const body = Object.fromEntries(new FormData(form));
    body.role_id = Number(body.role_id);
    if (!body.password) delete body.password;
    if (!body.phone) body.phone = null;

    const editing = state.editingId !== null;
    const btn = $('#btn-save');
    btn.disabled = true;
    try {
      await api(editing ? `/admin/users/${state.editingId}` : '/admin/users', {
        method: editing ? 'PUT' : 'POST',
        body,
      });
      dlg.close();
      toast(editing ? 'Perubahan disimpan' : 'Pengguna ditambahkan');
      load();
    } catch (e) {
      if (e.status === 422) {
        Object.entries(e.errors).forEach(([field, msgs]) => {
          const slot = form.querySelector(`[data-err="${field}"]`);
          if (slot) slot.textContent = msgs[0];
        });
      } else {
        toast(e.message, 'bad');
      }
    } finally {
      btn.disabled = false;
    }
  });

  $('#btn-new').addEventListener('click', () => openForm(null));
  $('#btn-cancel').addEventListener('click', () => dlg.close());

  // ---------- Aksi di baris ----------
  rows.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('[data-act]');
    if (!btn) return;
    const id = Number(btn.dataset.id);
    const user = cache.get(id);
    const act = btn.dataset.act;

    if (act === 'edit') return openForm(user);

    const jobs = {
      verify:   () => api(`/admin/users/${id}/verify`, { method: 'PATCH' }).then(() => 'Pengguna diverifikasi'),
      suspend:  () => api(`/admin/users/${id}/status`, { method: 'PATCH', body: { status: 'suspended' } }).then(() => 'Pengguna diblokir'),
      activate: () => api(`/admin/users/${id}/status`, { method: 'PATCH', body: { status: 'active' } }).then(() => 'Pengguna diaktifkan'),
      delete:   () => api(`/admin/users/${id}`, { method: 'DELETE' }).then(() => 'Pengguna dihapus'),
    };
    if (!jobs[act]) return;

    const confirmText = {
      suspend: `Blokir ${user.name}? Akun ini tidak bisa masuk sampai diaktifkan lagi.`,
      delete:  `Hapus ${user.name} dari database? Tindakan ini tidak bisa dibatalkan.`,
    }[act];
    if (confirmText && !window.confirm(confirmText)) return;

    btn.disabled = true;
    try {
      toast(await jobs[act]());
      load();
    } catch (e) {
      toast(e.errors?.status?.[0] ?? e.errors?.role_id?.[0] ?? e.message, 'bad');
      btn.disabled = false;
    }
  });

  // ---------- Filter & halaman ----------
  $('#f-search').addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { state.page = 1; load(); }, 300);
  });
  ['#f-role', '#f-status'].forEach((sel) => $(sel).addEventListener('change', () => { state.page = 1; load(); }));

  pager.addEventListener('click', (ev) => {
    const b = ev.target.closest('[data-page]');
    if (!b || b.disabled) return;
    state.page = Number(b.dataset.page);
    load();
  });

  loadRoles().then(load).catch((e) => toast(e.message, 'bad'));
})();
</script>
@endpush
