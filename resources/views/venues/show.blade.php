@extends('layouts.app')

@section('title', $venue->name . ' - Courtside')

@section('content')
@php
    $photos = $venue->photos;
    $avg = $venue->reviews_avg_rating;
    $user = auth()->user();
    $isRenter = $user && $user->hasRole('renter');
@endphp

<a href="{{ route('venues.index') }}" class="btn btn-sm btn-outline-secondary mb-3">&larr; Kembali ke Daftar</a>

<div class="row g-4">
    {{-- Informasi --}}
    <div class="col-lg-8">
        <div class="card shadow-sm mb-4">
            @if($photos->isNotEmpty())
                <img src="{{ $photos->first()->url }}" alt="{{ $venue->name }}" class="card-img-top object-fit-cover" style="max-height:340px;">
            @else
                <div class="card-img-top bg-dark text-white-50 d-flex align-items-center justify-content-center display-1 fw-bold" style="height:240px;">
                    {{ strtoupper(substr($venue->name, 0, 1)) }}
                </div>
            @endif

            @if($photos->count() > 1)
                <div class="row g-2 p-2">
                    @foreach($photos->skip(1)->take(4) as $photo)
                        <div class="col-3"><img src="{{ $photo->url }}" alt="Foto {{ $venue->name }}" class="img-fluid rounded object-fit-cover w-100" style="height:80px;" loading="lazy"></div>
                    @endforeach
                </div>
            @endif

            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <span class="badge text-bg-dark">{{ $venue->sport->name ?? '-' }}</span>
                        <h3 class="fw-bold mt-2 mb-1">{{ $venue->name }}</h3>
                        <div class="text-muted small">{{ $venue->address }}, {{ $venue->city }}</div>
                        <div class="mt-2 small">
                            @if($venue->reviews_count)
                                @include('partials.stars', ['rating' => $avg])
                                <strong>{{ number_format((float) $avg, 1) }}</strong>
                                <span class="text-muted">({{ $venue->reviews_count }} ulasan)</span>
                            @else
                                <span class="text-muted">Belum ada ulasan</span>
                            @endif
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="fs-4 fw-bold">{{ \App\Support\Format::rupiah($venue->price_per_hour) }}</div>
                        <div class="text-muted small">per jam</div>
                    </div>
                </div>

                <div class="row g-3 mt-2 small">
                    <div class="col-sm-4"><div class="border rounded p-2"><div class="text-muted">Jam operasional</div><div class="fw-semibold">{{ \App\Support\Format::time($venue->open_time) }} – {{ \App\Support\Format::time($venue->close_time) }}</div></div></div>
                    <div class="col-sm-4"><div class="border rounded p-2"><div class="text-muted">Pemilik</div><div class="fw-semibold">{{ $venue->owner->name ?? '-' }}</div></div></div>
                    <div class="col-sm-4"><div class="border rounded p-2"><div class="text-muted">Kota</div><div class="fw-semibold">{{ $venue->city }}</div></div></div>
                </div>
            </div>

            @if($venue->description)
                <div class="card-footer bg-white text-muted" style="white-space:pre-line;">{{ $venue->description }}</div>
            @endif
        </div>

        @if($venue->facilities->isNotEmpty())
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Fasilitas</div>
                <div class="card-body d-flex flex-wrap gap-2">
                    @foreach($venue->facilities as $facility)
                        <span class="badge text-bg-light border fs-6 fw-normal">{{ $facility->name }}</span>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">Ulasan</div>
            <div class="list-group list-group-flush">
                @forelse($reviews as $review)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <span class="fw-semibold">{{ $review->user->name ?? 'Pengguna' }}</span>
                            @include('partials.stars', ['rating' => $review->rating])
                        </div>
                        @if($review->comment)
                            <div class="small mt-1">{{ $review->comment }}</div>
                        @endif
                        <div class="small text-muted mt-1">{{ \App\Support\Format::date($review->created_at) }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-muted small">Belum ada ulasan untuk lapangan ini.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Panel booking --}}
    <div class="col-lg-4">
        <div class="card shadow-sm position-sticky" style="top:1rem;">
            <div class="card-header bg-dark text-white fw-semibold">Pilih jadwal</div>
            <div class="card-body">
                <form method="GET" action="{{ route('venues.show', $venue->slug) }}" class="mb-1">
                    <label for="date" class="form-label small fw-semibold">Tanggal</label>
                    <input id="date" type="date" name="date" value="{{ $date }}" min="{{ $minDate }}" max="{{ $maxDate }}"
                           class="form-control form-control-sm" onchange="this.form.submit()">
                    <noscript><button type="submit" class="btn btn-sm btn-outline-dark mt-2">Lihat</button></noscript>
                </form>
                <div class="small text-muted mb-3">{{ \App\Support\Format::date($date) }}</div>

                @guest
                    @include('partials.slot-picker', ['slots' => $slots, 'selected' => [], 'price' => $venue->price_per_hour])
                    <div class="d-grid mt-3"><a href="{{ route('login.renter') }}" class="btn btn-dark">Masuk untuk memesan</a></div>
                @else
                    @if($isRenter)
                        <form method="POST" action="{{ route('bookings.store', $venue->slug) }}">
                            @csrf
                            <input type="hidden" name="date" value="{{ $date }}">

                            @include('partials.slot-picker', ['slots' => $slots, 'selected' => (array) old('slots', []), 'price' => $venue->price_per_hour])

                            <div class="mt-3">
                                <label for="notes" class="form-label small fw-semibold">Catatan (opsional)</label>
                                <input id="notes" type="text" name="notes" maxlength="200" value="{{ old('notes') }}"
                                       class="form-control form-control-sm" placeholder="Mis. bawa bola sendiri">
                            </div>

                            <div class="d-grid mt-3">
                                <button id="slot-submit" type="submit" class="btn btn-dark" disabled>Pesan sekarang</button>
                            </div>
                            <div class="form-text">Pilih slot berurutan, maksimal {{ \App\Services\BookingService::MAX_HOURS }} jam. Bayar dalam {{ \App\Services\BookingService::HOLD_MINUTES }} menit setelah memesan.</div>
                        </form>
                    @else
                        @include('partials.slot-picker', ['slots' => $slots, 'selected' => [], 'price' => $venue->price_per_hour])
                        <div class="alert alert-secondary small mt-3 mb-0">Hanya akun Penyewa yang dapat memesan lapangan.</div>
                    @endif
                @endguest
            </div>
        </div>
    </div>
</div>
@endsection
