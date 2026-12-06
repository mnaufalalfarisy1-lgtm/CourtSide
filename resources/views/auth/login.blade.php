@extends('layouts.app')

@php
    $isOwner = $role === 'owner';
    $isAdmin = $role === 'admin';
    $label = $isAdmin ? 'Admin' : ($isOwner ? 'Pemilik Lapangan' : 'Penyewa');
    $action = match ($role) {
        'admin' => route('login.admin.attempt'),
        'owner' => route('login.owner.attempt'),
        default => route('login.renter.attempt'),
    };
@endphp

@section('title', 'Masuk ' . $label . ' - Courtside')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <span class="badge text-bg-dark mb-2">{{ $label }}</span>
                <h3 class="cs-title">Masuk sebagai {{ $label }}</h3>
                <p class="text-muted">{{ $isAdmin ? 'Kelola pengguna dan moderasi lapangan.' : ($isOwner ? 'Kelola lapangan dan pesanan masuk.' : 'Semua orang berhak kursi VIP.') }}</p>

                @if(session('login_hint'))
                    <div class="alert alert-warning py-2 small">
                        Salah halaman? <a href="{{ session('login_hint') }}">Buka halaman masuk yang sesuai</a>.
                    </div>
                @endif

                <form method="POST" action="{{ $action }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                               class="form-control @error('email') is-invalid @enderror">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input id="password" type="password" name="password" required autocomplete="current-password" class="form-control">
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
                        <label class="form-check-label" for="remember">Ingat saya</label>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-dark">Masuk</button>
                    </div>
                </form>

                <hr>
                <div class="small d-flex justify-content-between flex-wrap gap-2">
                    @if($isAdmin)
                        <span>Akun admin dibuat oleh admin lain, tidak ada pendaftaran.</span>
                        <a href="{{ route('login') }}">Bukan admin?</a>
                    @else
                        <span>Belum punya akun? <a href="{{ $isOwner ? route('register.owner') : route('register.renter') }}">Daftar</a></span>
                        <a href="{{ $isOwner ? route('login.renter') : route('login.owner') }}">
                            Masuk sebagai {{ $isOwner ? 'Penyewa' : 'Pemilik Lapangan' }}
                        </a>
                    @endif
                </div>
            </div>
        </div>

        @if(app()->environment('local'))
            <div class="card mt-3">
                <div class="card-body small">
                    <div class="fw-semibold mb-1">Akun contoh (password: <code>password</code>)</div>
                    <ul class="mb-0 text-muted ps-3">
                        @if($isAdmin)
                            <li>Admin: admin@courtside.test</li>
                        @elseif($isOwner)
                            <li>Pemilik: owner@courtside.test</li>
                            <li>Pemilik menunggu verifikasi: owner.baru@courtside.test (belum bisa masuk)</li>
                        @else
                            <li>Penyewa: renter@courtside.test</li>
                            <li>Penyewa 2: renter2@courtside.test</li>
                        @endif
                    </ul>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
