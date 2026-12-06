@extends('layouts.app')

@section('title', 'Pesanan Masuk - Courtside')

@section('content')
@php
    $tabs = ['pending' => 'Perlu Konfirmasi', 'confirmed' => 'Dikonfirmasi', 'history' => 'Riwayat', 'all' => 'Semua'];
@endphp

<div class="mb-4">
    <h2 class="mb-0 fw-bold">Pesanan Masuk</h2>
    <p class="text-muted mb-0">Terima atau tolak pesanan untuk lapangan Anda.</p>
</div>

<ul class="nav nav-tabs mb-4">
    @foreach($tabs as $key => $label)
        <li class="nav-item">
            <a class="nav-link {{ $tab === $key ? 'active fw-semibold' : 'text-dark' }}" href="{{ route('owner.bookings.index', ['tab' => $key]) }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>

@forelse($bookings as $booking)
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <div class="small text-muted font-monospace">{{ $booking->code }}</div>
                    <h5 class="mb-1">{{ $booking->venue->name ?? 'Lapangan' }}</h5>
                    <div class="small text-muted">
                        {{ \App\Support\Format::date($booking->booking_date) }} ·
                        {{ \App\Support\Format::time($booking->start_time) }}–{{ \App\Support\Format::time($booking->end_time) }}
                    </div>
                    <div class="small">Penyewa: <strong>{{ $booking->user->name ?? '-' }}</strong>@if($booking->user?->phone) · {{ $booking->user->phone }}@endif</div>
                    @if($booking->notes)
                        <div class="small text-muted">Catatan: {{ $booking->notes }}</div>
                    @endif
                    @if($booking->status === 'cancelled' && $booking->cancel_reason)
                        <div class="small text-danger">Alasan: {{ $booking->cancel_reason }}</div>
                    @endif
                </div>
                <div class="text-end">
                    @include('partials.status-badge', ['booking' => $booking])
                    <div class="fw-bold mt-1">{{ \App\Support\Format::rupiah($booking->total_price) }}</div>
                    <div class="small text-muted">{{ $booking->payment_label }} · {{ $booking->method_label }}</div>
                </div>
            </div>

            @if($booking->status === 'waiting_confirmation')
                <hr>
                <div class="d-flex flex-wrap gap-2 align-items-start">
                    <form method="POST" action="{{ route('owner.bookings.confirm', $booking->code) }}">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm">Terima</button>
                    </form>
                    <form method="POST" action="{{ route('owner.bookings.reject', $booking->code) }}" class="d-flex gap-2"
                          onsubmit="return confirm('Tolak pesanan ini? Dana penyewa akan dikembalikan.')">
                        @csrf
                        <input type="text" name="reason" maxlength="200" placeholder="Alasan penolakan (opsional)" class="form-control form-control-sm" style="width:240px;">
                        <button type="submit" class="btn btn-outline-danger btn-sm">Tolak</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@empty
    <div class="alert alert-secondary text-center">Tidak ada pesanan di tab ini.</div>
@endforelse

<div class="mt-4">{{ $bookings->links('pagination::bootstrap-5') }}</div>
@endsection
