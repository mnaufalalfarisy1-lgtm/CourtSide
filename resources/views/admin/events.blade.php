@extends('layouts.admin')
@section('title', 'Event & Turnamen')

@push('head')
<style>
  .event-table th:last-child { text-align: right; }
  .event-table td:nth-child(3),
  .event-table td:nth-child(4),
  .event-table td:nth-child(5) { white-space: nowrap; }
</style>
@endpush

@section('content')
  <header class="page-head">
    <div>
      <h1>Event &amp; Turnamen</h1>
      <p class="sub">Kelola jadwal event, turnamen, dan coaching clinic di Courtside.</p>
    </div>
    <button type="button" class="btn btn-primary" id="btn-new">Tambah event</button>
  </header>

  <div class="toolbar toolbar-3">
    <input type="search" id="f-search" class="input" placeholder="Cari judul event" aria-label="Cari event">
    <select id="f-sport" class="input" aria-label="Filter olahraga">
      <option value="">Semua olahraga</option>
    </select>
    <select id="f-status" class="input" aria-label="Filter status">
      <option value="">Semua status</option>
      <option value="draft">Draft</option>
      <option value="open">Dibuka</option>
      <option value="closed">Ditutup</option>
    </select>
  </div>

  <div class="table-wrap">
    <table class="table event-table">
      <thead>
        <tr>
          <th>Event &amp; Olahraga</th>
          <th>Lokasi</th>
          <th>Tanggal</th>
          <th>Biaya</th>
          <th>Kuota</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody id="rows"></tbody>
    </table>
  </div>
  <div class="pager" id="pager"></div>

  <dialog id="dlg" aria-labelledby="dlg-title">
    <form id="event-form" novalidate>
      <h2 id="dlg-title">Tambah event</h2>
      <div class="dlg-grid">
        <div class="field full">
          <label for="e-title">Judul event</label>
          <input id="e-title" name="title" class="input" maxlength="150" placeholder="Contoh: Turnamen Futsal Courtside Cup" autocomplete="off">
          <p class="field-error" data-err="title"></p>
        </div>
        <div class="field">
          <label for="e-sport">Olahraga</label>
          <select id="e-sport" name="sport_id" class="input"></select>
          <p class="field-error" data-err="sport_id"></p>
        </div>
        <div class="field">
          <label for="e-status">Status</label>
          <select id="e-status" name="status" class="input">
            <option value="draft">Draft</option>
            <option value="open">Dibuka</option>
            <option value="closed">Ditutup</option>
          </select>
          <p class="field-error" data-err="status"></p>
        </div>
        <div class="field full">
          <label for="e-venue">Lapangan (opsional)</label>
          <select id="e-venue" name="venue_id" class="input">
            <option value="">Belum ditentukan (TBA)</option>
          </select>
          <p class="field-error" data-err="venue_id"></p>
        </div>
        <div class="field">
          <label for="e-date">Tanggal event</label>
          <input id="e-date" name="event_date" type="date" class="input">
          <p class="field-error" data-err="event_date"></p>
        </div>
        <div class="field">
          <label for="e-quota">Kuota peserta</label>
          <input id="e-quota" name="max_participants" type="number" min="1" class="input" placeholder="16">
          <p class="field-error" data-err="max_participants"></p>
        </div>
        <div class="field full">
          <label for="e-fee">Biaya pendaftaran (Rp)</label>
          <input id="e-fee" name="registration_fee" type="number" min="0" step="1000" class="input" placeholder="0">
          <p class="hint">Isi 0 jika event gratis.</p>
          <p class="field-error" data-err="registration_fee"></p>
        </div>
        <div class="field full">
          <label for="e-desc">Deskripsi (opsional)</label>
          <textarea id="e-desc" name="description" class="input" placeholder="Info singkat aturan, hadiah, atau kontak panitia"></textarea>
          <p class="field-error" data-err="description"></p>
        </div>
      </div>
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

  const STATUS_LABEL = {
    draft: 'Draft',
    open: 'Dibuka',
    closed: 'Ditutup',
  };

  const STATUS_BADGE = {
    draft: 'badge-pending',
    open: 'badge-active',
    closed: 'badge-inactive',
  };

  let currentPage = 1;
  let editingId = null;
  let items = [];
  let sports = [];
  let venues = [];
  let searchTimer = null;

  const searchInput = document.getElementById('f-search');
  const sportFilter = document.getElementById('f-sport');
  const statusFilter = document.getElementById('f-status');
  const rows = document.getElementById('rows');
  const pager = document.getElementById('pager');
  const btnNew = document.getElementById('btn-new');
  const dlg = document.getElementById('dlg');
  const form = document.getElementById('event-form');
  const dlgTitle = document.getElementById('dlg-title');
  const titleInput = document.getElementById('e-title');
  const sportInput = document.getElementById('e-sport');
  const venueInput = document.getElementById('e-venue');
  const dateInput = document.getElementById('e-date');
  const quotaInput = document.getElementById('e-quota');
  const feeInput = document.getElementById('e-fee');
  const statusInput = document.getElementById('e-status');
  const descInput = document.getElementById('e-desc');
  const btnCancel = document.getElementById('btn-cancel');
  const btnSave = document.getElementById('btn-save');

  function formatFee(fee) {
    const amount = Number(fee || 0);
    if (amount === 0) return 'Gratis';
    return 'Rp ' + amount.toLocaleString('id-ID');
  }

  function formatDate(dateStr) {
    if (!dateStr) return '-';
    const parts = String(dateStr).slice(0, 10).split('-');
    const date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    return date.toLocaleDateString('id-ID', {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    });
  }

  function clearErrors() {
    form.querySelectorAll('[data-err]').forEach((el) => {
      el.textContent = '';
    });
  }

  function showErrors(errors) {
    Object.keys(errors).forEach((field) => {
      const el = form.querySelector('[data-err="' + field + '"]');
      if (el) {
        el.textContent = errors[field][0];
      }
    });
  }

  async function loadOptions() {
    const [sportRes, venueRes] = await Promise.all([
      api('/admin/sports'),
      api('/admin/venues?status=active&per_page=50'),
    ]);

    sports = sportRes.data || [];
    venues = venueRes.data || [];

    sportFilter.innerHTML = '<option value="">Semua olahraga</option>'
      + sports.map((s) => `<option value="${s.id}">${esc(s.name)}</option>`).join('');

    sportInput.innerHTML = '<option value="">Pilih olahraga</option>'
      + sports.map((s) => `<option value="${s.id}">${esc(s.name)}</option>`).join('');

    venueInput.innerHTML = '<option value="">Belum ditentukan (TBA)</option>'
      + venues.map((v) => `<option value="${v.id}">${esc(v.name)}${v.city ? ' - ' + esc(v.city) : ''}</option>`).join('');
  }

  async function loadData() {
    rows.innerHTML = '<tr><td colspan="7" class="empty">Memuat…</td></tr>';

    const params = new URLSearchParams({
      page: currentPage,
      per_page: 10,
    });

    const keyword = searchInput.value.trim();
    if (keyword) params.set('search', keyword);
    if (sportFilter.value) params.set('sport_id', sportFilter.value);
    if (statusFilter.value) params.set('status', statusFilter.value);

    try {
      const res = await api('/admin/events?' + params.toString());
      items = res.data || [];
      renderRows(items);
      renderPager(res);
    } catch (err) {
      rows.innerHTML = '<tr><td colspan="7" class="empty">' + esc(err.message) + '</td></tr>';
      pager.innerHTML = '';
    }
  }

  function renderRows(list) {
    if (list.length === 0) {
      rows.innerHTML = '<tr><td colspan="7" class="empty">Belum ada event yang cocok.</td></tr>';
      return;
    }

    rows.innerHTML = list.map((item) => {
      const sportName = item.sport ? item.sport.name : '-';
      const locationHtml = item.venue
        ? `<td class="name"><strong>${esc(item.venue.name)}</strong><span>${esc(item.venue.city || '')}</span></td>`
        : '<td>TBA</td>';
      const badgeClass = STATUS_BADGE[item.status] || 'badge-inactive';
      const statusText = STATUS_LABEL[item.status] || item.status;

      return `
        <tr>
          <td class="name">
            <strong>${esc(item.title)}</strong>
            <span>${esc(sportName)}</span>
          </td>
          ${locationHtml}
          <td>${esc(formatDate(item.event_date))}</td>
          <td>${esc(formatFee(item.registration_fee))}</td>
          <td>${Number(item.max_participants).toLocaleString('id-ID')}</td>
          <td><span class="badge ${badgeClass}">${esc(statusText)}</span></td>
          <td>
            <div class="actions">
              <button type="button" class="btn btn-ghost btn-sm" data-act="edit" data-id="${item.id}">Edit</button>
              <button type="button" class="btn btn-danger btn-sm" data-act="delete" data-id="${item.id}">Hapus</button>
            </div>
          </td>
        </tr>
      `;
    }).join('');
  }

  function renderPager(res) {
    if (!res || !res.total) {
      pager.innerHTML = '';
      return;
    }

    const prevDisabled = res.current_page <= 1 ? 'disabled' : '';
    const nextDisabled = res.current_page >= res.last_page ? 'disabled' : '';

    pager.innerHTML = `
      <span>Halaman ${res.current_page} dari ${res.last_page} · ${res.total} event</span>
      <div class="btns">
        <button type="button" class="btn btn-outline btn-sm" data-page="${res.current_page - 1}" ${prevDisabled}>Sebelumnya</button>
        <button type="button" class="btn btn-outline btn-sm" data-page="${res.current_page + 1}" ${nextDisabled}>Berikutnya</button>
      </div>
    `;
  }

  function openModal(item) {
    clearErrors();
    form.reset();

    if (item) {
      editingId = item.id;
      dlgTitle.textContent = 'Edit event';
      titleInput.value = item.title;
      sportInput.value = item.sport_id || '';
      venueInput.value = item.venue_id || '';
      dateInput.value = String(item.event_date || '').slice(0, 10);
      quotaInput.value = item.max_participants;
      feeInput.value = item.registration_fee;
      statusInput.value = item.status;
      descInput.value = item.description || '';
    } else {
      editingId = null;
      dlgTitle.textContent = 'Tambah event';
      statusInput.value = 'draft';
      feeInput.value = 0;
    }

    dlg.showModal();
    titleInput.focus();
  }

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    clearErrors();

    const isEdit = editingId !== null;
    const body = {
      title: titleInput.value.trim(),
      sport_id: sportInput.value ? Number(sportInput.value) : '',
      venue_id: venueInput.value ? Number(venueInput.value) : null,
      event_date: dateInput.value,
      registration_fee: feeInput.value === '' ? 0 : Number(feeInput.value),
      max_participants: quotaInput.value === '' ? '' : Number(quotaInput.value),
      status: statusInput.value,
      description: descInput.value.trim() || null,
    };

    btnSave.disabled = true;
    try {
      const endpoint = isEdit ? '/admin/events/' + editingId : '/admin/events';
      await api(endpoint, {
        method: isEdit ? 'PUT' : 'POST',
        body,
      });

      dlg.close();
      toast(isEdit ? 'Perubahan disimpan' : 'Event ditambahkan');
      loadData();
    } catch (err) {
      if (err.status === 422) {
        showErrors(err.errors);
      } else {
        toast(err.message, 'bad');
      }
    } finally {
      btnSave.disabled = false;
    }
  });

  btnNew.addEventListener('click', () => openModal(null));
  btnCancel.addEventListener('click', () => dlg.close());

  rows.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('[data-act]');
    if (!btn) return;

    const id = Number(btn.dataset.id);
    const act = btn.dataset.act;
    const item = items.find((x) => x.id === id);
    if (!item) return;

    if (act === 'edit') {
      openModal(item);
      return;
    }

    if (act === 'delete') {
      const ok = window.confirm('Hapus event "' + item.title + '"?');
      if (!ok) return;

      btn.disabled = true;
      try {
        await api('/admin/events/' + id, { method: 'DELETE' });
        toast('Event dihapus');
        if (items.length === 1 && currentPage > 1) {
          currentPage--;
        }
        loadData();
      } catch (err) {
        toast(err.message, 'bad');
        btn.disabled = false;
      }
    }
  });

  searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      currentPage = 1;
      loadData();
    }, 300);
  });

  [sportFilter, statusFilter].forEach((el) => {
    el.addEventListener('change', () => {
      currentPage = 1;
      loadData();
    });
  });

  pager.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-page]');
    if (!btn || btn.disabled) return;

    currentPage = Number(btn.dataset.page);
    loadData();
  });

  loadOptions().then(loadData).catch((err) => toast(err.message, 'bad'));
})();
</script>
@endpush
