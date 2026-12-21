@extends('layouts.admin')
@section('title', 'Master Data')

@push('head')
<style>
  .master-toolbar { grid-template-columns: minmax(200px, 1fr) auto; }
  .master-table th:last-child { text-align: right; }
  @media (max-width: 900px) {
    .master-toolbar { grid-template-columns: 1fr; }
  }
</style>
@endpush

@section('content')
  <header class="page-head">
    <div>
      <h1>Master Data</h1>
      <p class="sub">Kelola cabang olahraga dan fasilitas lapangan.</p>
    </div>
    <button type="button" class="btn btn-primary" id="btn-new">Tambah olahraga</button>
  </header>

  <div class="toolbar master-toolbar">
    <input type="search" id="f-search" class="input" placeholder="Cari nama olahraga" aria-label="Cari data master">
    <div class="seg" role="group" aria-label="Jenis master data">
      <button type="button" data-tab="sports" aria-pressed="true">Olahraga</button>
      <button type="button" data-tab="facilities" aria-pressed="false">Fasilitas</button>
    </div>
  </div>

  <div class="table-wrap">
    <table class="table master-table">
      <thead>
        <tr>
          <th>Nama</th>
          <th>Jumlah Lapangan</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody id="rows"></tbody>
    </table>
  </div>
  <div class="pager" id="pager"></div>

  <dialog id="dlg" aria-labelledby="dlg-title">
    <form id="master-form" novalidate>
      <h2 id="dlg-title">Tambah olahraga</h2>
      <div class="field">
        <label for="m-name">Nama</label>
        <input id="m-name" name="name" class="input" maxlength="50" autocomplete="off">
        <p class="field-error" data-err="name"></p>
      </div>
      <div class="field" id="field-icon" hidden>
        <label for="m-icon">Ikon (opsional)</label>
        <input id="m-icon" name="icon" class="input" maxlength="50" placeholder="Contoh: car, wifi, toilet" autocomplete="off">
        <p class="hint">Isi nama ikon singkat jika diperlukan.</p>
        <p class="field-error" data-err="icon"></p>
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

  const tabs = {
    sports: {
      url: '/admin/sports',
      label: 'olahraga',
      title: 'cabang olahraga',
    },
    facilities: {
      url: '/admin/facilities',
      label: 'fasilitas',
      title: 'fasilitas',
    },
  };

  let currentTab = 'sports';
  let currentPage = 1;
  let editingId = null;
  let items = [];
  let searchTimer = null;

  const searchInput = document.getElementById('f-search');
  const rows = document.getElementById('rows');
  const pager = document.getElementById('pager');
  const btnNew = document.getElementById('btn-new');
  const dlg = document.getElementById('dlg');
  const form = document.getElementById('master-form');
  const dlgTitle = document.getElementById('dlg-title');
  const nameInput = document.getElementById('m-name');
  const iconField = document.getElementById('field-icon');
  const iconInput = document.getElementById('m-icon');
  const btnCancel = document.getElementById('btn-cancel');
  const btnSave = document.getElementById('btn-save');
  const tabButtons = document.querySelectorAll('.seg [data-tab]');

  function getTab() {
    return tabs[currentTab];
  }

  function updateTabText() {
    const tab = getTab();
    btnNew.textContent = 'Tambah ' + tab.label;
    searchInput.placeholder = 'Cari nama ' + tab.label;
  }

  function clearErrors() {
    const errorTags = form.querySelectorAll('[data-err]');
    errorTags.forEach((el) => {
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

  // Ambil data dari API sesuai tab, kata kunci, dan halaman
  async function loadData() {
    const tab = getTab();
    rows.innerHTML = '<tr><td colspan="3" class="empty">Memuat…</td></tr>';

    const params = new URLSearchParams({
      page: currentPage,
      per_page: 10,
    });

    const keyword = searchInput.value.trim();
    if (keyword) {
      params.set('search', keyword);
    }

    try {
      const res = await api(tab.url + '?' + params.toString());
      items = res.data || [];
      renderRows(items);
      renderPager(res);
    } catch (err) {
      rows.innerHTML = '<tr><td colspan="3" class="empty">' + esc(err.message) + '</td></tr>';
      pager.innerHTML = '';
    }
  }

  function renderRows(list) {
    if (list.length === 0) {
      rows.innerHTML = '<tr><td colspan="3" class="empty">Belum ada data ' + esc(getTab().label) + ' yang cocok.</td></tr>';
      return;
    }

    rows.innerHTML = list.map((item) => {
      const count = item.venues_count ?? 0;
      const iconText = (currentTab === 'facilities' && item.icon)
        ? '<span>Ikon: ' + esc(item.icon) + '</span>'
        : '';

      return `
        <tr>
          <td class="name">
            <strong>${esc(item.name)}</strong>
            ${iconText}
          </td>
          <td>${count} lapangan</td>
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
      <span>Halaman ${res.current_page} dari ${res.last_page} · ${res.total} ${esc(getTab().label)}</span>
      <div class="btns">
        <button type="button" class="btn btn-outline btn-sm" data-page="${res.current_page - 1}" ${prevDisabled}>Sebelumnya</button>
        <button type="button" class="btn btn-outline btn-sm" data-page="${res.current_page + 1}" ${nextDisabled}>Berikutnya</button>
      </div>
    `;
  }

  function openModal(item) {
    const tab = getTab();
    clearErrors();
    form.reset();

    if (item) {
      editingId = item.id;
      dlgTitle.textContent = 'Edit ' + tab.title;
      nameInput.value = item.name;
      iconInput.value = item.icon || '';
    } else {
      editingId = null;
      dlgTitle.textContent = 'Tambah ' + tab.title;
      iconInput.value = '';
    }

    iconField.hidden = currentTab !== 'facilities';
    dlg.showModal();
    nameInput.focus();
  }

  // Simpan tambah / edit
  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    clearErrors();

    const tab = getTab();
    const isEdit = editingId !== null;
    const body = { name: nameInput.value.trim() };

    if (currentTab === 'facilities') {
      const iconValue = iconInput.value.trim();
      body.icon = iconValue ? iconValue : null;
    }

    btnSave.disabled = true;
    try {
      const endpoint = isEdit ? tab.url + '/' + editingId : tab.url;
      await api(endpoint, {
        method: isEdit ? 'PUT' : 'POST',
        body,
      });

      dlg.close();
      toast(isEdit ? 'Perubahan disimpan' : 'Data ditambahkan');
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

  // Tombol tambah & batal
  btnNew.addEventListener('click', () => openModal(null));
  btnCancel.addEventListener('click', () => dlg.close());

  // Klik tombol Edit / Hapus di tabel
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
      const ok = window.confirm('Hapus ' + getTab().label + ' "' + item.name + '"?');
      if (!ok) return;

      btn.disabled = true;
      try {
        await api(getTab().url + '/' + id, { method: 'DELETE' });
        toast('Data dihapus');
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

  // Ganti tab Olahraga / Fasilitas
  tabButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const nextTab = btn.dataset.tab;
      if (nextTab === currentTab) return;

      currentTab = nextTab;
      currentPage = 1;
      searchInput.value = '';

      tabButtons.forEach((b) => {
        b.setAttribute('aria-pressed', String(b === btn));
      });

      updateTabText();
      loadData();
    });
  });

  // Pencarian dengan jeda singkat
  searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      currentPage = 1;
      loadData();
    }, 300);
  });

  // Pagination
  pager.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-page]');
    if (!btn || btn.disabled) return;

    currentPage = Number(btn.dataset.page);
    loadData();
  });

  updateTabText();
  loadData();
})();
</script>
@endpush
