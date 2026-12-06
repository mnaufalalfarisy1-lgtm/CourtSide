@extends('layouts.app')

@section('title', 'Masuk - Courtside')

@section('content')
<div class="text-center mb-4">
    <h2 class="cs-title">Masuk ke Courtside</h2>
    <p class="text-muted mb-0">Pilih peranmu. Penyewa dan pemilik lapangan punya halaman masuk yang berbeda.</p>
</div>

<div class="row g-4 justify-content-center">
    <div class="col-md-5">
        <div class="card cs-role-card shadow-sm">
            <div class="card-body p-4 d-flex flex-column">
                <h4 class="mb-1">Penyewa</h4>
                <p class="text-muted">Cari lapangan, pilih slot, bayar, dan gabung komunitas olahraga.</p>
                <div class="mt-auto d-grid gap-2">
                    <a href="{{ route('login.renter') }}" class="btn btn-dark">Masuk sebagai Penyewa</a>
                    <a href="{{ route('register.renter') }}" class="btn btn-outline-dark">Daftar Penyewa</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card cs-role-card shadow-sm">
            <div class="card-body p-4 d-flex flex-column">
                <h4 class="mb-1">Pemilik Lapangan</h4>
                <p class="text-muted">Kelola lapangan, harga, jam operasional, blokir jadwal, dan pesanan masuk.</p>
                <div class="mt-auto d-grid gap-2">
                    <a href="{{ route('login.owner') }}" class="btn btn-dark">Masuk sebagai Pemilik</a>
                    <a href="{{ route('register.owner') }}" class="btn btn-outline-dark">Daftar Pemilik</a>
                </div>
            </div>
        </div>
    </div>
</div>

<p class="text-center small text-muted mt-4 mb-0">Pengelola Courtside? <a href="{{ route('login.admin') }}">Masuk sebagai Admin</a></p>
@endsection
