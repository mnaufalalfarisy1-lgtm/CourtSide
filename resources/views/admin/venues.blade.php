@extends('layouts.admin')
@section('title', 'Lapangan')

@section('content')
  <header class="page-head">
    <div>
      <h1>Lapangan</h1>
      <p class="sub">Tinjau lapangan milik para pemilik dan tindak laporan yang masuk.</p>
    </div>
  </header>

  <div class="toolbar">
    <input type="search" id="f-search" class="input" placeholder="Cari lapangan atau pemilik" aria-label="Cari lapangan">
    <select id="f-sport" class="input" aria-label="Filter olahraga"><option value="">Semua olahraga</option></select>
    <select id="f-status" class="input" aria-label="Filter status">
      <option value="">Semua status</option>
      <option value="active">Aktif</option>
      <option value="inactive">Disembunyikan pemilik</option>
      <option value="blocked">Diblokir</option>
    </select>
    <div class="seg" role="group" aria-label="Tampilan daftar">
      <button type="button" data-view="live" aria-pressed="true">Lapangan</button>
      <button type="button" data-view="trashed" aria-pressed="false">Terhapus</button>
    </div>
  </div>

  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Lapangan</th><th>Pemilik</th><th>Harga per jam</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr>
      </thead>
      <tbody id="rows"></tbody>
    </table>
  </div>
  <div class="pager" id="pager"></div>

  {{-- Detail & ubah --}}
  <dialog id="dlg" aria-labelledby="dlg-title">
    <form id="venue-form" novalidate>
      <h2 id="dlg-title">Detail lapangan</h2>
      <div class="note" id="v-note" hidden></div>
      <p class="readonly" id="v-owner"></p>
      <div class="dlg-grid">
        <div class="field full">
          <label for="v-name">Nama lapangan</label>
          <input id="v-name" name="name" class="input" autocomplete="off">
          <p class="field-error" data-err="name"></p>
        </div>
        <div class="field">
          <label for="v-sport">Olahraga</label>
          <select id="v-sport" name="sport_id" class="input"></select>
          <p class="field-error" data-err="sport_id"></p>
        </div>
        <div class="field">
          <label for="v-city">Kota</label>
          <input id="v-city" name="city" class="input" autocomplete="off">
          <p class="field-error" data-err="city"></p>
        </div>
        <div class="field full">
          <label for="v-address">Alamat</label>
          <input id="v-address" name="address" class="input" autocomplete="off">
          <p class="field-error" data-err="address"></p>
        </div>
        <div class="field full">
          <label for="v-price">Harga per jam (Rp)</label>
          <input id="v-price" name="price_per_hour" type="number" min="0" step="1000" class="input">
          <p class="field-error" data-err="price_per_hour"></p>
        </div>
        <div class="field">
          <label for="v-open">Jam buka</label>
          <input id="v-open" name="open_time" type="time" class="input">
          <p class="field-error" data-err="open_time"></p>
        </div>
        <div class="field">
          <label for="v-close">Jam tutup</label>
          <input id="v-close" name="close_time" type="time" class="input">
          <p class="field-error" data-err="close_time"></p>
        </div>
        <div class="field full">
          <label for="v-desc">Deskripsi</label>
          <textarea id="v-desc" name="description" class="input"></textarea>
          <p class="field-error" data-err="description"></p>
        </div>
      </div>
      <div class="dlg-actions">
        <button type="button" class="btn btn-outline" id="btn-cancel">Tutup</button>
        <button type="submit" class="btn btn-primary" id="btn-save">Simpan perubahan</button>
      </div>
    </form>
  </dialog>

  {{-- Blokir lapangan --}}
  <dialog id="dlg-block" aria-labelledby="block-title">
    <form id="block-form" novalidate>
      <h2 id="block-title">Blokir lapangan</h2>
      <p class="readonly" id="block-target"></p>
      <div class="field">
        <label for="b-note">Alasan pemblokiran</label>
        <textarea id="b-note" name="note" class="input" maxlength="500"></textarea>
        <p class="hint">Pemilik akan melihat alasan ini. Tulis apa yang perlu diperbaiki.</p>
        <p class="field-error" data-err="note"></p>
      </div>
      <div class="dlg-actions">
        <button type="button" class="btn btn-outline" id="btn-block-cancel">Batal</button>
        <button type="submit" class="btn btn-primary" id="btn-block-save">Blokir lapangan</button>
      </div>
    </form>
  </dialog>
@endsection

@push('scripts')
<script>
(() => {
  const { api, esc, toast } = window.CS;
  const $ = (s) => document.querySelector(s);

  const STATUS = { active: 'Aktif', inactive: 'Disembunyikan', blocked: 'Diblokir' };
  const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

  const state = { page: 1, trashed: false, editingId: null, blockingId: null };
  const cache = new Map();
  let sports = [];
  let searchTimer;

  const rows = $('#rows'), pager = $('#pager');
  const dlg = $('#dlg'), form = $('#venue-form');
  const dlgBlock = $('#dlg-block'), blockForm = $('#block-form');

  // ---------- Muat data ----------
  async function loadSports() {
    sports = (await api('/admin/sports')).data;
    $('#v-sport').innerHTML = sports.map((s) => `<option value="${s.id}">${esc(s.name)}</option>`).join('');
    $('#f-sport').innerHTML = '<option value="">Semua olahraga</option>'
      + sports.map((s) => `<option value="${s.id}">${esc(s.name)}</option>`).join('');
  }

  async function load() {
    rows.innerHTML = '<tr><td colspan="5" class="empty">Memuat…</td></tr>';
    const q = new URLSearchParams({ page: state.page, per_page: 10 });
    const search = $('#f-search').value.trim();
    if (search) q.set('search', search);
    if ($('#f-sport').value) q.set('sport_id', $('#f-sport').value);
    if ($('#f-status').value) q.set('status', $('#f-status').value);
    if (state.trashed) q.set('trashed', 1);

    try {
      const res = await api('/admin/venues?' + q);
      cache.clear();
      res.data.forEach((v) => cache.set(v.id, v));
      renderRows(res.data);
      renderPager(res.meta);
    } catch (e) {
      rows.innerHTML = `<tr><td colspan="5" class="empty">${esc(e.message)}</td></tr>`;
      pager.innerHTML = '';
    }
  }

  function actionsFor(v) {
    if (state.trashed) {
      return `<button class="btn btn-ghost btn-sm" data-act="restore" data-id="${v.id}">Pulihkan</button>`;
    }
    const out = [`<button class="btn btn-ghost btn-sm" data-act="detail" data-id="${v.id}">Detail</button>`];
    out.push(v.status === 'blocked'
      ? `<button class="btn btn-ghost btn-sm" data-act="unblock" data-id="${v.id}">Aktifkan</button>`
      : `<button class="btn btn-danger btn-sm" data-act="block" data-id="${v.id}">Blokir</button>`);
    out.push(`<button class="btn btn-danger btn-sm" data-act="delete" data-id="${v.id}">Hapus</button>`);
    return out.join('');
  }

  function renderRows(list) {
    if (!list.length) {
      rows.innerHTML = `<tr><td colspan="5" class="empty">${
        state.trashed ? 'Belum ada lapangan yang dihapus.' : 'Tidak ada lapangan yang cocok. Ubah kata kunci atau filter.'
      }</td></tr>`;
      return;
    }
    rows.innerHTML = list.map((v) => `
      <tr>
        <td class="name"><strong>${esc(v.name)}</strong><span>${esc(v.sport?.name)} · ${esc(v.city)}</span></td>
        <td class="name"><strong>${esc(v.owner?.name ?? '–')}</strong><span>${esc(v.owner?.email ?? '')}</span></td>
        <td>${rupiah(v.price_per_hour)}</td>
        <td><span class="badge badge-${esc(v.status)}">${esc(STATUS[v.status] ?? v.status)}</span></td>
        <td><div class="actions">${actionsFor(v)}</div></td>
      </tr>`).join('');
  }

  function renderPager(m) {
    if (!m || m.total === 0) { pager.innerHTML = ''; return; }
    pager.innerHTML = `
      <span>Halaman ${m.current_page} dari ${m.last_page} · ${m.total} lapangan</span>
      <div class="btns">
        <button class="btn btn-outline btn-sm" data-page="${m.current_page - 1}" ${m.current_page <= 1 ? 'disabled' : ''}>Sebelumnya</button>
        <button class="btn btn-outline btn-sm" data-page="${m.current_page + 1}" ${m.current_page >= m.last_page ? 'disabled' : ''}>Berikutnya</button>
      </div>`;
  }

  // ---------- Dialog detail & ubah ----------
  function showErrors(formEl, errors) {
    Object.entries(errors).forEach(([field, msgs]) => {
      const slot = formEl.querySelector(`[data-err="${field}"]`);
      if (slot) slot.textContent = msgs[0];
    });
  }
  function clearErrors(formEl) { formEl.querySelectorAll('[data-err]').forEach((p) => { p.textContent = ''; }); }

  function openDetail(v) {
    clearErrors(form);
    form.reset();
    state.editingId = v.id;
    $('#v-owner').textContent = `Pemilik: ${v.owner?.name ?? '–'} (${v.owner?.email ?? '–'})`;
    $('#v-name').value = v.name;
    $('#v-sport').value = v.sport?.id ?? '';
    $('#v-city').value = v.city;
    $('#v-address').value = v.address;
    $('#v-price').value = v.price_per_hour;
    $('#v-open').value = v.open_time;
    $('#v-close').value = v.close_time;
    $('#v-desc').value = v.description ?? '';

    const note = $('#v-note');
    if (v.status === 'blocked' && v.moderation_note) {
      note.textContent = 'Diblokir: ' + v.moderation_note;
      note.hidden = false;
    } else {
      note.hidden = true;
    }
    dlg.showModal();
  }

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    clearErrors(form);
    const body = Object.fromEntries(new FormData(form));
    body.sport_id = Number(body.sport_id);
    body.price_per_hour = Number(body.price_per_hour);

    const btn = $('#btn-save');
    btn.disabled = true;
    try {
      await api(`/admin/venues/${state.editingId}`, { method: 'PUT', body });
      dlg.close();
      toast('Perubahan disimpan');
      load();
    } catch (e) {
      if (e.status === 422) showErrors(form, e.errors); else toast(e.message, 'bad');
    } finally {
      btn.disabled = false;
    }
  });
  $('#btn-cancel').addEventListener('click', () => dlg.close());

  // ---------- Dialog blokir ----------
  function openBlock(v) {
    clearErrors(blockForm);
    blockForm.reset();
    state.blockingId = v.id;
    $('#block-target').textContent = `${v.name} milik ${v.owner?.name ?? '–'} tidak akan tampil di katalog sampai diaktifkan lagi.`;
    dlgBlock.showModal();
    $('#b-note').focus();
  }

  blockForm.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    clearErrors(blockForm);
    const btn = $('#btn-block-save');
    btn.disabled = true;
    try {
      await api(`/admin/venues/${state.blockingId}/status`, {
        method: 'PATCH',
        body: { status: 'blocked', note: $('#b-note').value.trim() },
      });
      dlgBlock.close();
      toast('Lapangan diblokir');
      load();
    } catch (e) {
      if (e.status === 422) showErrors(blockForm, e.errors); else toast(e.message, 'bad');
    } finally {
      btn.disabled = false;
    }
  });
  $('#btn-block-cancel').addEventListener('click', () => dlgBlock.close());

  // ---------- Aksi di baris ----------
  rows.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('[data-act]');
    if (!btn) return;
    const id = Number(btn.dataset.id);
    const venue = cache.get(id);
    const act = btn.dataset.act;

    if (act === 'detail') return openDetail(venue);
    if (act === 'block') return openBlock(venue);

    const jobs = {
      unblock: () => api(`/admin/venues/${id}/status`, { method: 'PATCH', body: { status: 'active' } }).then(() => 'Lapangan diaktifkan'),
      delete:  () => api(`/admin/venues/${id}`, { method: 'DELETE' }).then(() => 'Lapangan dihapus'),
      restore: () => api(`/admin/venues/${id}/restore`, { method: 'POST' }).then(() => 'Lapangan dipulihkan'),
    };
    if (!jobs[act]) return;

    if (act === 'delete' && !window.confirm(`Hapus ${venue.name}? Lapangan masih bisa dipulihkan dari tab Terhapus.`)) return;

    btn.disabled = true;
    try {
      toast(await jobs[act]());
      load();
    } catch (e) {
      toast(e.message, 'bad');
      btn.disabled = false;
    }
  });

  // ---------- Filter, tab, halaman ----------
  $('#f-search').addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { state.page = 1; load(); }, 300);
  });
  ['#f-sport', '#f-status'].forEach((sel) => $(sel).addEventListener('change', () => { state.page = 1; load(); }));

  document.querySelectorAll('.seg [data-view]').forEach((b) => b.addEventListener('click', () => {
    state.trashed = b.dataset.view === 'trashed';
    state.page = 1;
    document.querySelectorAll('.seg [data-view]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    load();
  }));

  pager.addEventListener('click', (ev) => {
    const b = ev.target.closest('[data-page]');
    if (!b || b.disabled) return;
    state.page = Number(b.dataset.page);
    load();
  });

  loadSports().then(load).catch((e) => toast(e.message, 'bad'));
})();
</script>
@endpush
