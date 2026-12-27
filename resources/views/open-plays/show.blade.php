@extends('layouts.app')

@section('title', 'Detail Open Play - Courtside')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h2 class="fw-bold">{{ $openPlay->judul_aktivitas }}</h2>
                        <div class="text-muted">oleh {{ $owner?->name ?? 'Pengguna tidak tersedia' }}</div>
                    </div>
                    <div class="d-flex gap-1">
                        @if($jamMainIsPast)
                            <span class="badge text-bg-light border text-secondary">Lewat</span>
                        @endif
                        <span class="badge {{ $openPlay->getStatusEfektif() === 'open' ? 'text-bg-success' : 'text-bg-secondary' }}">
                            {{ $openPlay->getLabelStatus() }}
                        </span>
                    </div>
                </div>
                <hr>
                <p>{{ $openPlay->deskripsi }}</p>
                <div><strong>Lokasi:</strong> {{ $openPlay->nama_lokasi }}</div>
                <div><strong>Waktu:</strong> {{ $jamMain ? $jamMain->format('d M Y, H:i') : '-' }}</div>
                <div><strong>Peserta:</strong> {{ $openPlay->getLabelKuota() }}</div>
                <div class="mt-3">
                    <strong>Daftar Peserta</strong>
                    @if(count($pesertaIds) > 0)
                        <ul class="mb-0 mt-2">
                            @foreach($pesertaIds as $pesertaId)
                                <li>{{ $participants->get((string) $pesertaId)?->name ?? 'Pengguna tidak tersedia' }}</li>
                            @endforeach
                        </ul>
                    @else
                        <div class="text-muted small mt-1">Belum ada peserta.</div>
                    @endif
                </div>
                <div class="d-flex gap-2 mt-4">
                    <a href="{{ route('open-plays.index') }}" class="btn btn-outline-secondary">Kembali</a>
                    @if((string) $openPlay->user_id === (string) auth()->id())
                        <a href="{{ route('open-plays.edit', (string) $openPlay->getKey()) }}" class="btn btn-primary">Edit</a>
                        <form method="POST" action="{{ route('open-plays.status', (string) $openPlay->getKey()) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn {{ $openPlay->status === 'open' ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                                {{ $openPlay->status === 'open' ? 'Tutup Manual' : 'Buka Kembali' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('open-plays.destroy', (string) $openPlay->getKey()) }}" onsubmit="return confirm('Hapus open play ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>
                    @elseif(!$jamMainIsPast)
                        @if($openPlay->isPeserta((string) auth()->id()))
                            <form method="POST" action="{{ route('open-plays.leave', (string) $openPlay->getKey()) }}" onsubmit="return confirm('Batalkan partisipasi?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger">Batal Gabung</button>
                            </form>
                        @elseif($openPlay->cekKelayakanGabung((string) auth()->id())['boleh'])
                            <form method="POST" action="{{ route('open-plays.join', (string) $openPlay->getKey()) }}">
                                @csrf
                                <button type="submit" class="btn btn-dark">Gabung</button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
