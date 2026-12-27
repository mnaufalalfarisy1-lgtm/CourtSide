@extends('layouts.admin')
@section('title', 'Dashboard admin')

@section('content')
  <header class="page-head">
    <div>
      <h1>Dashboard admin</h1>
      <p class="sub">Ringkasan akun dan antrean verifikasi Courtside.</p>
    </div>
    <a href="{{ route('admin.users') }}" class="btn btn-outline">Kelola pengguna</a>
  </header>

  <section class="scoreboard" aria-label="Ringkasan">
    <div class="score"><div class="score-num" id="s-users">–</div><div class="score-label">Pengguna terdaftar</div></div>
    <div class="score score-alert"><div class="score-num" id="s-pending">–</div><div class="score-label">Menunggu verifikasi</div></div>
    <div class="score"><div class="score-num" id="s-suspended">–</div><div class="score-label">Akun diblokir</div></div>
  </section>

  <div class="split">
    <section class="panel">
      <h2>Antrean verifikasi</h2>
      <ul class="queue" id="queue"><li class="empty">Memuat…</li></ul>
    </section>

    <div>
      <section class="panel">
        <h2>Pengguna per role</h2>
        <ul class="bars" id="bars"></ul>
      </section>
      <section class="panel">
        <h2>Data platform</h2>
        <ul class="kv" id="modules"></ul>
      </section>
    </div>
  </div>
@endsection

@push('scripts')
<script>
(() => {
  const { api, esc, toast } = window.CS;
  const $ = (s) => document.querySelector(s);

  const MODULE_LABEL = {
    venues: 'Lapangan',
    blocked_venues: 'Lapangan diblokir',
    bookings: 'Booking',
    communities: 'Komunitas',
    sports: 'Cabang olahraga',
    facilities: 'Fasilitas',
    vouchers: 'Voucher',
    events: 'Event',
  };

  function render(d) {
    $('#s-users').textContent = d.totals.users;
    $('#s-pending').textContent = d.totals.pending_owners;
    $('#s-suspended').textContent = d.totals.suspended;

    const q = $('#queue');
    q.innerHTML = d.pending_owners.length
      ? d.pending_owners.map((u) => `
          <li>
            <div class="who"><strong>${esc(u.name)}</strong><span>${esc(u.email)} · ${esc(u.role?.label)}</span></div>
            <button class="btn btn-primary btn-sm" data-verify="${u.id}">Verifikasi</button>
          </li>`).join('')
      : '<li class="empty">Tidak ada akun yang menunggu verifikasi.</li>';

    const max = Math.max(1, ...d.by_role.map((r) => r.total));
    $('#bars').innerHTML = d.by_role.map((r) => `
      <li>
        <div class="row"><span>${esc(r.label)}</span><span>${r.total}</span></div>
        <div class="track"><div class="fill" style="width:${(r.total / max) * 100}%"></div></div>
      </li>`).join('');

    $('#modules').innerHTML = Object.entries(d.modules).map(([k, v]) => `
      <li><span>${esc(MODULE_LABEL[k] ?? k)}</span>
          <strong class="${v === null ? 'dim' : ''}">${v === null ? 'Belum tersedia' : v}</strong></li>`).join('');
  }

  async function load() {
    try {
      render((await api('/admin/dashboard')).data);
    } catch (e) {
      $('#queue').innerHTML = `<li class="empty">${esc(e.message)}</li>`;
    }
  }

  $('#queue').addEventListener('click', async (ev) => {
    const btn = ev.target.closest('[data-verify]');
    if (!btn) return;
    btn.disabled = true;
    try {
      await api(`/admin/users/${btn.dataset.verify}/verify`, { method: 'PATCH' });
      toast('Pengguna diverifikasi');
      load();
    } catch (e) {
      toast(e.message, 'bad');
      btn.disabled = false;
    }
  });

  load();
})();
</script>
@endpush
