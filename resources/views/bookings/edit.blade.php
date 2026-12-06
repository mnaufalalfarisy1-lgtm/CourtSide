@extends('layouts.app')

@section('title', 'Ubah Jadwal - Courtside')

@section('content')
<a href="{{ route('bookings.show', $booking->code) }}" class="btn btn-sm btn-outline-secondary mb-3">&larr; Kembali ke Detail</a>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white fw-semibold">Ubah Jadwal · <span class="font-monospace">{{ $booking->code }}</span></div>
            <div class="card-body">
                <p class="text-muted small">
                    {{ $booking->venue->name }} · saat ini
                    {{ \App\Support\Format::date($booking->booking_date) }},
                    {{ \App\Support\Format::time($booking->start_time) }}–{{ \App\Support\Format::time($booking->end_time) }}
                </p>

                <form method="GET" action="{{ route('bookings.edit', $booking->code) }}" class="mb-1">
                    <label for="date" class="form-label small fw-semibold">Tanggal baru</label>
                    <input id="date" type="date" name="date" value="{{ $date }}" min="{{ $minDate }}" max="{{ $maxDate }}"
                           class="form-control form-control-sm" onchange="this.form.submit()">
                    <noscript><button type="submit" class="btn btn-sm btn-outline-dark mt-2">Lihat slot</button></noscript>
                </form>
                <div class="small text-muted mb-3">{{ \App\Support\Format::date($date) }}</div>

                <form method="POST" action="{{ route('bookings.update', $booking->code) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="date" value="{{ $date }}">

                    @include('partials.slot-picker', ['slots' => $slots, 'selected' => (array) old('slots', $selected), 'price' => $booking->price_per_hour])

                    @if($booking->payment_status === 'paid')
                        <div class="form-text mt-2">Booking sudah dibayar, jadi durasi harus tetap {{ rtrim(rtrim(number_format($booking->duration_hours, 1), '0'), '.') }} jam.</div>
                    @endif

                    <div class="d-flex gap-2 mt-4">
                        <button id="slot-submit" type="submit" class="btn btn-dark flex-grow-1">Simpan Jadwal</button>
                        <a href="{{ route('bookings.show', $booking->code) }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
