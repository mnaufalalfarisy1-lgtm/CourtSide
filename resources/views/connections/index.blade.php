@extends('layouts.app')

@section('title', 'Teman Main - Courtside')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0 fw-bold">Teman Main</h2>
        <p class="text-muted mb-0">Kelola permintaan dan catatan teman main.</p>
    </div>
    <a href="{{ route('open-plays.index') }}" class="btn btn-outline-dark">Lihat Open Play</a>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white fw-semibold">Permintaan Masuk</div>
            <div class="list-group list-group-flush">
                @forelse($incoming as $connection)
                    @php
                        $profile = $profiles->get((string) $connection->user_id);
                    @endphp
                    <div class="list-group-item">
                        <div class="fw-semibold">{{ $profile?->name ?? 'Pengguna tidak tersedia' }}</div>
                        @if($connection->catatan)<div class="small text-muted">{{ $connection->catatan }}</div>@endif
                        <div class="d-flex gap-2 mt-2">
                            <form method="POST" action="{{ route('connections.accept', $connection->getIdString()) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-success">Terima</button>
                            </form>
                            <form method="POST" action="{{ route('connections.destroy', $connection->getIdString()) }}" onsubmit="return confirm('Tolak permintaan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Tolak</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-muted text-center">Tidak ada permintaan masuk.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Permintaan Terkirim</div>
            <div class="list-group list-group-flush">
                @forelse($sent as $connection)
                    @php
                        $profile = $profiles->get((string) $connection->target_user_id);
                    @endphp
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ $profile?->name ?? 'Pengguna tidak tersedia' }}</div>
                            <div class="small text-muted">Menunggu respons</div>
                        </div>
                        <form method="POST" action="{{ route('connections.destroy', $connection->getIdString()) }}" onsubmit="return confirm('Batalkan permintaan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Batalkan</button>
                        </form>
                    </div>
                @empty
                    <div class="list-group-item text-muted text-center">Belum ada permintaan terkirim.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Teman Main</div>
            <div class="list-group list-group-flush">
                @forelse($friends as $connection)
                    @php
                        $friendId = $connection->getOtherUserId((string) auth()->id());
                        $profile = $profiles->get($friendId);
                        $catatan = $connection->isPengirim((string) auth()->id())
                            ? ($connection->catatan_pengirim ?? $connection->catatan)
                            : ($connection->catatan_penerima ?? $connection->catatan);
                    @endphp
                    <div class="list-group-item">
                        <div class="fw-semibold">{{ $profile?->name ?? 'Pengguna tidak tersedia' }}</div>
                        <form method="POST" action="{{ route('connections.note.update', $connection->getIdString()) }}" class="mt-2">
                            @csrf
                            @method('PATCH')
                            <input type="text" name="catatan" value="{{ old('catatan', $catatan) }}" maxlength="255" class="form-control form-control-sm @error('catatan') is-invalid @enderror" placeholder="Catatan">
                            @error('catatan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <button type="submit" class="btn btn-sm btn-outline-primary mt-2">Simpan Catatan</button>
                        </form>
                        <form method="POST" action="{{ route('connections.destroy', $connection->getIdString()) }}" class="mt-2" onsubmit="return confirm('Hapus teman main ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </div>
                @empty
                    <div class="list-group-item text-muted text-center">Belum ada teman main.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mt-4">
    <div class="card-header fw-semibold">Tambah Teman Main</div>
    <div class="card-body">
        @forelse($nearbyUsers as $user)
            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                <div>
                    <div class="fw-semibold">{{ $user->name }}</div>
                    <div class="small text-muted">{{ $user->phone ?: $user->email }}</div>
                </div>
                <form method="POST" action="{{ route('connections.store') }}" class="d-flex gap-2">
                    @csrf
                    <input type="hidden" name="target_user_id" value="{{ (string) $user->getKey() }}">
                    <input type="text" name="catatan" value="{{ old('target_user_id') === (string) $user->getKey() ? old('catatan') : '' }}" maxlength="255" class="form-control form-control-sm" placeholder="Catatan opsional">
                    <button type="submit" class="btn btn-sm btn-dark">Tambah Teman Main</button>
                </form>
            </div>
        @empty
            <div class="text-muted text-center py-2">Tidak ada pengguna lain yang tersedia.</div>
        @endforelse
    </div>
</div>
@endsection
