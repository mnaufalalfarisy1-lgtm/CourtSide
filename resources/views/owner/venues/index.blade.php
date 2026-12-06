@extends('layouts.app')

@section('title', 'Lapangan Saya - Courtside')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h2 class="cs-title">Lapangan Saya</h2>
        <p class="text-muted mb-0">Kelola lapangan, harga, jam operasional, dan jadwal yang diblokir.</p>
    </div>
    <a href="{{ route('owner.venues.create') }}" class="btn btn-dark">Tambah Lapangan</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="cs-stat"><div class="n">{{ $stats['total'] }}</div><div class="l">Total lapangan</div></div></div>
    <div class="col-6 col-md-3"><div class="cs-stat"><div class="n">{{ $stats['active'] }}</div><div class="l">Aktif di katalog</div></div></div>
    <div class="col-12 col-md-6">
        <a href="{{ route('owner.bookings.index') }}" class="text-decoration-none text-reset">
            <div class="cs-stat h-100"><div class="n">{{ $stats['pending'] }}</div><div class="l">Pesanan menunggu konfirmasi{{ $stats['pending'] > 0 ? ' · buka sekarang' : '' }}</div></div>
        </a>
    </div>
</div>

<form method="GET" action="{{ route('owner.venues.index') }}" class="card card-body mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label for="q" class="form-label small fw-semibold mb-1">Cari</label>
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama, alamat, atau kota" class="form-control form-control-sm">
        </div>
        <div class="col-6 col-md-3">
            <label for="sport_id" class="form-label small fw-semibold mb-1">Olahraga</label>
            <select id="sport_id" name="sport_id" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach($sports as $sport)
                    <option value="{{ $sport->id }}" @selected((string) ($filters['sport_id'] ?? '') === (string) $sport->id)>{{ $sport->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="status" class="form-label small fw-semibold mb-1">Status</label>
            <select id="status" name="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach(\App\Models\Venue::STATUS_LABELS as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-dark btn-sm flex-fill">Terapkan</button>
            @if(array_filter($filters))
                <a href="{{ route('owner.venues.index') }}" class="btn btn-outline-dark btn-sm">Reset</a>
            @endif
        </div>
    </div>
</form>

@if($venues->isEmpty())
    <div class="card text-center py-5">
        <div class="card-body">
            @if($stats['total'] === 0)
                <h4>Belum ada lapangan</h4>
                <p class="text-muted">Tambahkan lapangan pertamamu supaya penyewa bisa melihat dan memesan slotnya.</p>
                <a href="{{ route('owner.venues.create') }}" class="btn btn-dark">Tambah Lapangan</a>
            @else
                <h4>Tidak ada yang cocok</h4>
                <p class="text-muted mb-0">Ubah kata kunci atau filter, lalu coba lagi.</p>
            @endif
        </div>
    </div>
@else
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Lapangan</th><th>Olahraga</th><th>Harga / jam</th><th>Jam operasional</th><th>Booking aktif</th><th>Status</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                @foreach($venues as $venue)
                    <tr>
                        <td style="min-width:260px;">
                            <div class="d-flex align-items-center gap-3">
                                @if($venue->cover_url)
                                    <img src="{{ $venue->cover_url }}" alt="" class="cs-thumb" loading="lazy">
                                @else
                                    @include('partials.venue-placeholder', ['class' => 'cs-thumb'])
                                @endif
                                <div>
                                    <a href="{{ route('owner.venues.show', $venue) }}" class="fw-semibold text-decoration-none">{{ $venue->name }}</a>
                                    <div class="small text-muted">{{ $venue->city }} · {{ $venue->address }}</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $venue->sport->name ?? '-' }}</td>
                        <td>{{ \App\Support\Format::rupiah($venue->price_per_hour) }}</td>
                        <td>{{ \App\Support\Format::time($venue->open_time) }}–{{ \App\Support\Format::time($venue->close_time) }}</td>
                        <td>{{ $venue->active_bookings_count }}</td>
                        <td><span class="badge {{ $venue->status_badge }}">{{ $venue->status_label }}</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('owner.venues.show', $venue) }}" class="btn btn-outline-dark btn-sm">Detail</a>
                            <a href="{{ route('owner.venues.edit', $venue) }}" class="btn btn-outline-dark btn-sm">Ubah</a>
                            @if($venue->status !== 'blocked')
                                <form method="POST" action="{{ route('owner.venues.toggle', $venue) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-outline-secondary btn-sm">{{ $venue->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('owner.venues.destroy', $venue) }}" class="d-inline"
                                  onsubmit="return confirm('Hapus lapangan ini dari katalog? Riwayat booking tetap tersimpan.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $venues->links('pagination::bootstrap-5') }}</div>
@endif
@endsection
