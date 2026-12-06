@extends('layouts.app')

@php
    $isOwner = $role === 'owner';
    $label = $isOwner ? 'Pemilik Lapangan' : 'Penyewa';
    $action = $isOwner ? route('register.owner.store') : route('register.renter.store');
@endphp

@section('title', 'Daftar ' . $label . ' - Courtside')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <span class="badge text-bg-dark mb-2">{{ $label }}</span>
                <h3 class="cs-title">Daftar sebagai {{ $label }}</h3>
                <p class="text-muted">{{ $isOwner ? 'Daftarkan lapangan dan terima pesanan dari penyewa.' : 'Cari lapangan dan pesan slot dalam hitungan menit.' }}</p>

                <form method="POST" action="{{ $action }}">
                    @csrf
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama lengkap</label>
                        <input id="name" name="name" value="{{ old('name') }}" required maxlength="100" class="form-control @error('name') is-invalid @enderror">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required class="form-control @error('email') is-invalid @enderror">
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">No. HP <span class="text-muted small">(opsional)</span></label>
                        <input id="phone" name="phone" value="{{ old('phone') }}" inputmode="tel" class="form-control @error('phone') is-invalid @enderror">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
                        <div class="form-text">Minimal 8 karakter.</div>
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Ulangi password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="form-control">
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-dark">Daftar</button>
                    </div>
                </form>

                <hr>
                @if($isOwner)
                    <p class="small text-muted mb-2">Akun pemilik lapangan aktif setelah diverifikasi admin.</p>
                @endif
                <div class="small">Sudah punya akun? <a href="{{ $isOwner ? route('login.owner') : route('login.renter') }}">Masuk</a></div>
            </div>
        </div>
    </div>
</div>
@endsection
