@extends('layouts.admin')
@section('title', 'Voucher')

@push('head')
<style>
  .voucher-toolbar { grid-template-columns: minmax(200px, 1fr) 220px; }
  .voucher-table th:last-child { text-align: right; }
  .voucher-table td:nth-child(4) { white-space: nowrap; }
  @media (max-width: 900px) {
    .voucher-toolbar { grid-template-columns: 1fr; }
  }
</style>
@endpush

@section('content')
  <header class="page-head">
    <div>
      <h1>Voucher</h1>
      <p class="sub">Kelola kode promo dan diskon untuk booking lapangan.</p>
    </div>
    <button type="button" class="btn btn-primary" id="btn-new">Tambah voucher</button>
  </header>

  <div class="toolbar voucher-toolbar">
    <input type="search" id="f-search" class="input" placeholder="Cari kode atau judul voucher" aria-label="Cari voucher">
    <select id="f-status" class="input" aria-label="Filter status voucher">
      <option value="">Semua status</option>
      <option value="1">Aktif</option>
      <option value="0">Nonaktif</option>
    </select>
  </div>

  <div class="table-wrap">
    <table class="table voucher-table">
      <thead>
        <tr>
          <th>Kode &amp; Judul</th>
          <th>Diskon</th>
          <th>Kuota</th>
          <th>Periode berlaku</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody id="rows"></tbody>
    </table>
  </div>
  <div class="pager" id="pager"></div>

  <dialog id="dlg" aria-labelledby="dlg-title">
    <form id="voucher-form" novalidate>
      <h2 id="dlg-title">Tambah voucher</h2>
      <div class="dlg-grid">
        <div class="field">
          <label for="v-code">Kode voucher</label>
          <input id="v-code" name="code" class="input" maxlength="40" placeholder="Contoh: HEMAT20" autocomplete="off">
          <p class="hint">Otomatis diubah menjadi huruf besar.</p>
          <p class="field-error" data-err="code"></p>
        </div>
        <div class="field">
          <label for="v-active">Status</label>
          <select id="v-active" name="is_active" class="input">
            <option value="1">Aktif</option>
            <option value="0">Nonaktif</option>
          </select>
          <p class="field-error" data-err="is_active"></p>
        </div>
        <div class="field full">
          <label for="v-title">Judul promo</label>
          <input id="v-title" name="title" class="input" maxlength="120" placeholder="Contoh: Diskon 20% Booking Pertama" autocomplete="off">
          <p class="field-error" data-err="title"></p>
        </div>
        <div class="field">
          <label for="v-type">Tipe diskon</label>
          <select id="v-type" name="discount_type" class="input">
            <option value="percent">Persen (%)</option>
            <option value="fixed">Nominal (Rp)</option>
          </select>
          <p class="field-error" data-err="discount_type"></p>
        </div>
        <div class="field">
          <label for="v-value">Nilai diskon</label>
          <input id="v-value" name="discount_value" type="number" min="1" class="input" placeholder="20">
          <p class="hint" id="value-hint">Maksimal 100 untuk diskon persen.</p>
          <p class="field-error" data-err="discount_value"></p>
        </div>
        <div class="field full">
          <label for="v-quota">Kuota</label>
          <input id="v-quota" name="quota" type="number" min="0" class="input" placeholder="100">
          <p class="field-error" data-err="quota"></p>
        </div>
        <div class="field">
          <label for="v-start">Mulai berlaku</label>
          <input id="v-start" name="starts_at" type="date" class="input">
          <p class="field-error" data-err="starts_at"></p>
        </div>
        <div class="field">
          <label for="v-end">Berakhir pada</label>
          <input id="v-end" name="ends_at" type="date" class="input">
          <p class="field-error" data-err="ends_at"></p>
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

  let currentPage = 1;
  let editingId = null;
  let items = [];
  let searchTimer = null;

  const searchInput = document.getElementById('f-search');
  const statusFilter = document.getElementById('f-status');
  const rows = document.getElementById('rows');
  const pager = document.getElementById('pager');
  const btnNew = document.getElementById('btn-new');
  const dlg = document.getElementById('dlg');
  const form = document.getElementById('voucher-form');
  const dlgTitle = document.getElementById('dlg-title');
  const codeInput = document.getElementById('v-code');
  const titleInput = document.getElementById('v-title');
  const typeInput = document.getElementById('v-type');
  const valueInput = document.getElementById('v-value');
  const valueHint = document.getElementById('value-hint');
  const quotaInput = document.getElementById('v-quota');
  const startInput = document.getElementById('v-start');
  const endInput = document.getElementById('v-end');
  const activeInput = document.getElementById('v-active');
  const btnCancel = document.getElementById('btn-cancel');
  const btnSave = document.getElementById('btn-save');

  function formatDiscount(voucher) {
    if (voucher.discount_type === 'percent') {
      return voucher.discount_value + '%';
    }
    return 'Rp ' + Number(voucher.discount_value).toLocaleString('id-ID');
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

  function updateValueHint() {
    if (typeInput.value === 'percent') {
      valueHint.textContent = 'Maksimal 100 untuk diskon persen.';
      valueInput.placeholder = '20';
    } else {
      valueHint.textContent = 'Potongan nominal dalam rupiah.';
      valueInput.placeholder = '20000';
    }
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

  async function loadData() {
    rows.innerHTML = '<tr><td colspan="6" class="empty">Memuat…</td></tr>';

    const params = new URLSearchParams({
      page: currentPage,
      per_page: 10,
    });

    const keyword = searchInput.value.trim();
    if (keyword) {
      params.set('search', keyword);
    }

    if (statusFilter.value !== '') {
      params.set('is_active', statusFilter.value);
    }

    try {
      const res = await api('/admin/vouchers?' + params.toString());
      items = res.data || [];
      renderRows(items);
      renderPager(res);
    } catch (err) {
      rows.innerHTML = '<tr><td colspan="6" class="empty">' + esc(err.message) + '</td></tr>';
      pager.innerHTML = '';
    }
  }

  function renderRows(list) {
    if (list.length === 0) {
      rows.innerHTML = '<tr><td colspan="6" class="empty">Belum ada voucher yang cocok.</td></tr>';
      return;
    }

    rows.innerHTML = list.map((v) => {
      const badgeClass = v.is_active ? 'badge-active' : 'badge-inactive';
      const statusLabel = v.is_active ? 'Aktif' : 'Nonaktif';

      return `
        <tr>
          <td class="name">
            <strong>${esc(v.code)}</strong>
            <span>${esc(v.title)}</span>
          </td>
          <td>${esc(formatDiscount(v))}</td>
          <td>${Number(v.quota).toLocaleString('id-ID')}</td>
          <td>${esc(formatDate(v.starts_at))} – ${esc(formatDate(v.ends_at))}</td>
          <td><span class="badge ${badgeClass}">${statusLabel}</span></td>
          <td>
            <div class="actions">
              <button type="button" class="btn btn-ghost btn-sm" data-act="edit" data-id="${v.id}">Edit</button>
              <button type="button" class="btn btn-danger btn-sm" data-act="delete" data-id="${v.id}">Hapus</button>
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
      <span>Halaman ${res.current_page} dari ${res.last_page} · ${res.total} voucher</span>
      <div class="btns">
        <button type="button" class="btn btn-outline btn-sm" data-page="${res.current_page - 1}" ${prevDisabled}>Sebelumnya</button>
        <button type="button" class="btn btn-outline btn-sm" data-page="${res.current_page + 1}" ${nextDisabled}>Berikutnya</button>
      </div>
    `;
  }

  function openModal(voucher) {
    clearErrors();
    form.reset();

    if (voucher) {
      editingId = voucher.id;
      dlgTitle.textContent = 'Edit voucher';
      codeInput.value = voucher.code;
      titleInput.value = voucher.title;
      typeInput.value = voucher.discount_type;
      valueInput.value = voucher.discount_value;
      quotaInput.value = voucher.quota;
      startInput.value = String(voucher.starts_at || '').slice(0, 10);
      endInput.value = String(voucher.ends_at || '').slice(0, 10);
      activeInput.value = voucher.is_active ? '1' : '0';
    } else {
      editingId = null;
      dlgTitle.textContent = 'Tambah voucher';
      typeInput.value = 'percent';
      activeInput.value = '1';
    }

    updateValueHint();
    dlg.showModal();
    codeInput.focus();
  }

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    clearErrors();

    const isEdit = editingId !== null;
    const body = {
      code: codeInput.value.trim().toUpperCase(),
      title: titleInput.value.trim(),
      discount_type: typeInput.value,
      discount_value: valueInput.value === '' ? '' : Number(valueInput.value),
      quota: quotaInput.value === '' ? '' : Number(quotaInput.value),
      starts_at: startInput.value,
      ends_at: endInput.value,
      is_active: activeInput.value === '1',
    };

    btnSave.disabled = true;
    try {
      const endpoint = isEdit ? '/admin/vouchers/' + editingId : '/admin/vouchers';
      await api(endpoint, {
        method: isEdit ? 'PUT' : 'POST',
        body,
      });

      dlg.close();
      toast(isEdit ? 'Perubahan disimpan' : 'Voucher ditambahkan');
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

  typeInput.addEventListener('change', updateValueHint);
  btnNew.addEventListener('click', () => openModal(null));
  btnCancel.addEventListener('click', () => dlg.close());

  rows.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('[data-act]');
    if (!btn) return;

    const id = Number(btn.dataset.id);
    const act = btn.dataset.act;
    const voucher = items.find((x) => x.id === id);
    if (!voucher) return;

    if (act === 'edit') {
      openModal(voucher);
      return;
    }

    if (act === 'delete') {
      const ok = window.confirm('Hapus voucher "' + voucher.code + '"?');
      if (!ok) return;

      btn.disabled = true;
      try {
        await api('/admin/vouchers/' + id, { method: 'DELETE' });
        toast('Voucher dihapus');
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

  statusFilter.addEventListener('change', () => {
    currentPage = 1;
    loadData();
  });

  pager.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-page]');
    if (!btn || btn.disabled) return;

    currentPage = Number(btn.dataset.page);
    loadData();
  });

  loadData();
})();
</script>
@endpush
