@extends('layouts.app')

@section('title', $venue->name . ' - Courtside')

@section('content')
@php
    $fmt = fn ($t) => \App\Support\Format::time($t);
    $cover = $venue->photos->firstWhere('is_cover', true) ?? $venue->photos->first();
    $statusLabels = ['available' => 'Kosong', 'booked' => 'Terisi', 'blocked' => 'Ditutup', 'past' => 'Lewat'];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="small text-muted mb-1"><a href="{{ route('owner.venues.index') }}">Lapangan Saya</a></p>
        <h2 class="cs-title">{{ $venue->name }} <span class="badge {{ $venue->status_badge }} fs-6 align-middle">{{ $venue->status_label }}</span></h2>
        <p class="text-muted mb-0">{{ $venue->sport->name ?? '-' }} · {{ $venue->city }}</p>
    </div>
    <div class="d-flex gap-2">
        @if($venue->status === 'active')
            <a href="{{ route('venues.show', $venue->slug) }}" class="btn btn-outline-dark">Lihat di katalog</a>
        @endif
        <a href="{{ route('owner.venues.edit', $venue) }}" class="btn btn-dark">Ubah Lapangan</a>
    </div>
</div>

@if($venue->status === 'blocked')
    <div class="alert alert-danger">
        <strong>Lapangan ini diblokir admin.</strong>
        @if($venue->moderation_note) Alasan: {{ $venue->moderation_note }} @endif
        Perbaiki yang diminta, lalu hubungi admin Courtside untuk membukanya kembali.
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                @if($cover)
                    <img src="{{ $cover->url }}" alt="Foto {{ $venue->name }}" class="cs-hero mb-3">
                @else
                    @include('partials.venue-placeholder', ['class' => 'cs-hero mb-3', 'style' => 'height:220px;border-radius:10px;'])
                @endif

                <dl class="row mb-2">
                    <dt class="col-sm-4 text-muted fw-normal">Harga per jam</dt><dd class="col-sm-8 fw-semibold">{{ \App\Support\Format::rupiah($venue->price_per_hour) }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">Jam operasional</dt><dd class="col-sm-8 fw-semibold">{{ $fmt($venue->open_time) }}–{{ $fmt($venue->close_time) }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">Alamat</dt><dd class="col-sm-8">{{ $venue->address }}, {{ $venue->city }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">Ulasan</dt>
                    <dd class="col-sm-8">
                        @if($venue->reviews_count)
                            <span class="text-warning">★</span> <strong>{{ number_format((float) $venue->reviews_avg_rating, 1) }}</strong> ({{ $venue->reviews_count }} ulasan)
                        @else <span class="text-muted">Belum ada ulasan</span> @endif
                    </dd>
                    <dt class="col-sm-4 text-muted fw-normal">Booking aktif mendatang</dt><dd class="col-sm-8">{{ $upcomingBookings }}</dd>
                </dl>

                @if($venue->description)<p>{{ $venue->description }}</p>@endif

                <div class="d-flex flex-wrap gap-1">
                    @forelse($venue->facilities as $facility)
                        <span class="badge text-bg-light border">{{ $facility->name }}</span>
                    @empty
                        <span class="small text-muted">Belum ada fasilitas dipilih.</span>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="mb-1">Foto lapangan <span class="text-muted fs-6">({{ $venue->photos->count() }}/{{ \App\Http\Controllers\Owner\VenueController::MAX_PHOTOS }})</span></h5>
                <p class="small text-muted">Foto sampul tampil di katalog. Tambah foto lewat tombol Ubah Lapangan.</p>
                @if($venue->photos->isEmpty())
                    <p class="text-muted mb-0">Belum ada foto.</p>
                @else
                    <div class="cs-gallery">
                        @foreach($venue->photos as $photo)
                            <figure>
                                @if($photo->is_cover)<span class="cs-cover-tag">Sampul</span>@endif
                                <img src="{{ $photo->url }}" alt="Foto {{ $loop->iteration }}" loading="lazy">
                                <div class="acts">
                                    @unless($photo->is_cover)
                                        <form method="POST" action="{{ route('owner.venues.photos.cover', [$venue, $photo]) }}">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-outline-dark btn-sm w-100">Sampul</button>
                                        </form>
                                    @endunless
                                    <form method="POST" action="{{ route('owner.venues.photos.destroy', [$venue, $photo]) }}" onsubmit="return confirm('Hapus foto ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm w-100">Hapus</button>
                                    </form>
                                </div>
                            </figure>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h5 class="mb-0">Slot per tanggal</h5>
                    <form method="GET" action="{{ route('owner.venues.show', $venue) }}">
                        <input type="date" name="date" value="{{ $date }}" min="{{ $minDate }}" max="{{ $maxDate }}" onchange="this.form.submit()" class="form-control form-control-sm" aria-label="Pilih tanggal">
                    </form>
                </div>
                @if(count($slots) === 0)
                    <p class="small text-muted mb-0">Jam operasional belum membentuk slot satu jam penuh.</p>
                @else
                    <div class="row row-cols-2 row-cols-sm-3 g-2">
                        @foreach($slots as $slot)
                            <div class="col">
                                <div class="cs-slot {{ $slot['available'] ? 'free' : $slot['status'] }}">
                                    <strong>{{ $slot['start'] }}–{{ $slot['end'] }}</strong>
                                    <small>{{ $statusLabels[$slot['status']] ?? $slot['status'] }}</small>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="small text-muted mt-3 mb-0">Slot = jam operasional dikurangi booking aktif dan jadwal yang diblokir.</p>
                @endif
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="mb-1">Blokir jadwal</h5>
                <p class="small text-muted">Tutup jam tertentu untuk perawatan atau acara pribadi.</p>

                <form method="POST" action="{{ route('owner.venues.blocks.store', $venue) }}" class="row g-2 mb-3">
                    @csrf
                    <div class="col-12">
                        <label for="block_date" class="form-label small fw-semibold mb-1">Tanggal</label>
                        <input id="block_date" type="date" name="block_date" value="{{ old('block_date', $date) }}" min="{{ $minDate }}" required class="form-control form-control-sm @error('block_date') is-invalid @enderror">
                    </div>
                    <div class="col-6">
                        <label for="start_time" class="form-label small fw-semibold mb-1">Mulai</label>
                        <input id="start_time" type="time" name="start_time" value="{{ old('start_time', $fmt($venue->open_time)) }}" required class="form-control form-control-sm @error('start_time') is-invalid @enderror">
                    </div>
                    <div class="col-6">
                        <label for="end_time" class="form-label small fw-semibold mb-1">Selesai</label>
                        <input id="end_time" type="time" name="end_time" value="{{ old('end_time', $fmt($venue->close_time)) }}" required class="form-control form-control-sm @error('end_time') is-invalid @enderror">
                    </div>
                    <div class="col-12">
                        <label for="reason" class="form-label small fw-semibold mb-1">Alasan <span class="text-muted fw-normal">(opsional)</span></label>
                        <input id="reason" name="reason" value="{{ old('reason') }}" maxlength="150" placeholder="Perawatan lantai" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 d-grid"><button class="btn btn-dark btn-sm">Blokir jadwal</button></div>
                </form>

                @if($blocks->isEmpty())
                    <p class="small text-muted mb-0">Belum ada jadwal yang diblokir.</p>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach($blocks as $block)
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                                <div class="small">
                                    <div class="fw-semibold">{{ \App\Support\Format::date($block->block_date) }} · {{ $fmt($block->start_time) }}–{{ $fmt($block->end_time) }}</div>
                                    <div class="text-muted">{{ $block->reason ?: 'Tanpa alasan' }}</div>
                                </div>
                                <form method="POST" action="{{ route('owner.venues.blocks.destroy', [$venue, $block]) }}" onsubmit="return confirm('Buka kembali jadwal ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-outline-secondary btn-sm text-nowrap">Buka</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
