@extends('layouts.app')

@section('title', 'Open Play - Courtside')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0 fw-bold">Open Play</h2>
        <p class="text-muted mb-0">Temukan teman main atau buka undangan baru.</p>
    </div>
    <a href="{{ route('open-plays.create') }}" class="btn btn-dark">+ Buat Open Play</a>
</div>

<div class="d-flex gap-2 mb-4">
    <a href="{{ route('open-plays.index', ['filter' => 'semua', 'search' => $search]) }}" class="btn btn-sm {{ $filter === 'semua' ? 'btn-dark' : 'btn-outline-dark' }}">Semua</a>
    <a href="{{ route('open-plays.index', ['filter' => 'open', 'search' => $search]) }}" class="btn btn-sm {{ $filter === 'open' ? 'btn-dark' : 'btn-outline-dark' }}">Open</a>
    <a href="{{ route('open-plays.index', ['filter' => 'mine', 'search' => $search]) }}" class="btn btn-sm {{ $filter === 'mine' ? 'btn-dark' : 'btn-outline-dark' }}">Milik Saya</a>
</div>

<form method="GET" action="{{ route('open-plays.index') }}" class="d-flex gap-2 mb-4">
    <input type="hidden" name="filter" value="{{ $filter }}">
    <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Cari judul, deskripsi, atau lokasi">
    <button type="submit" class="btn btn-outline-dark">Cari</button>
</form>

<div class="row g-3">
    @forelse($openPlays as $openPlay)
        @php
            $ownerId = (string) $openPlay->user_id;
            $owner = $owners->get($ownerId);
            $jamMain = $openPlay->_jam_main_parsed;
            $pesertaIds = $openPlay->getPesertaIdsNormalized();
            $statusEfektif = $openPlay->getStatusEfektif();
        @endphp
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <h5 class="fw-bold">{{ $openPlay->judul_aktivitas }}</h5>
                        <div class="d-flex gap-1">
                            @if($filter === 'mine' && $openPlay->_jam_main_is_past)
                                <span class="badge text-bg-light border text-secondary">Lewat</span>
                            @endif
                            <span class="badge {{ in_array($statusEfektif, ['open'], true) ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ $openPlay->getLabelStatus() }}
                            </span>
                        </div>
                    </div>
                    <p class="text-muted mb-2">{{ $openPlay->deskripsi }}</p>
                    <div class="small">
                        <div><strong>Lokasi:</strong> {{ $openPlay->nama_lokasi }}</div>
                        <div><strong>Waktu:</strong> {{ $jamMain ? $jamMain->format('d M Y, H:i') : '-' }}</div>
                        <div><strong>Pemilik:</strong> {{ $owner?->name ?? 'Pengguna tidak tersedia' }}</div>
                        <div><strong>Peserta:</strong> {{ $openPlay->getLabelKuota() }}</div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between">
                    <a href="{{ route('open-plays.show', (string) $openPlay->getKey()) }}" class="btn btn-sm btn-outline-dark">Lihat</a>
                    @if($ownerId === (string) auth()->id())
                        <div class="d-flex gap-2">
                            <a href="{{ route('open-plays.edit', (string) $openPlay->getKey()) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="{{ route('open-plays.destroy', (string) $openPlay->getKey()) }}" onsubmit="return confirm('Hapus open play ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="alert alert-secondary text-center">Belum ada open play.</div>
        </div>
    @endforelse
</div>
@endsection
