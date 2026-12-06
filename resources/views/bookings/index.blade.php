@extends('layouts.app')

@section('title', 'Booking Saya - Courtside')

@section('content')
@php
    $tabs = ['all' => 'Semua', 'active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0 fw-bold">Booking Saya</h2>
        <p class="text-muted mb-0">Riwayat pemesanan lapangan Anda.</p>
    </div>
    <a href="{{ route('venues.index') }}" class="btn btn-dark">+ Cari Lapangan</a>
</div>

<ul class="nav nav-tabs mb-4">
    @foreach($tabs as $key => $label)
        <li class="nav-item">
            <a class="nav-link {{ $tab === $key ? 'active fw-semibold' : 'text-dark' }}" href="{{ route('bookings.index', ['tab' => $key]) }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>

@forelse($bookings as $booking)
    <a href="{{ route('bookings.show', $booking->code) }}" class="card shadow-sm mb-3 text-decoration-none text-dark">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <div class="small text-muted font-monospace">{{ $booking->code }}</div>
                    <h5 class="mb-1">{{ $booking->venue->name ?? 'Lapangan' }}</h5>
                    <div class="small text-muted">
                        {{ $booking->venue->sport->name ?? '-' }} ·
                        {{ \App\Support\Format::date($booking->booking_date) }} ·
                        {{ \App\Support\Format::time($booking->start_time) }}–{{ \App\Support\Format::time($booking->end_time) }}
                    </div>
                </div>
                <div class="text-end">
                    @include('partials.status-badge', ['booking' => $booking])
                    <div class="fw-bold mt-1">{{ \App\Support\Format::rupiah($booking->total_price) }}</div>
                </div>
            </div>
            <div class="small text-muted mt-2 d-flex flex-wrap gap-3">
                <span>Pembayaran: {{ $booking->payment_label }}</span>
                @if($booking->status === 'waiting_payment')
                    <span class="text-warning-emphasis fw-semibold">Bayar sebelum {{ \App\Support\Format::dateTime($booking->paymentDeadline()) }}</span>
                @endif
                @if($booking->canReview())
                    <span class="text-primary fw-semibold">Beri ulasan</span>
                @endif
            </div>
        </div>
    </a>
@empty
    <div class="alert alert-secondary text-center">
        Belum ada booking di tab ini.
        <a href="{{ route('venues.index') }}" class="alert-link">Cari lapangan sekarang</a>
    </div>
@endforelse

<div class="mt-4">{{ $bookings->links('pagination::bootstrap-5') }}</div>
@endsection
