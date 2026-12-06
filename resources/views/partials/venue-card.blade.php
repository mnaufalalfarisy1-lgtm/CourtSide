@php
    $cover = $venue->cover_url;
    $avg = $venue->reviews_avg_rating;
@endphp
<div class="card h-100 shadow-sm">
    @if($cover)
        <img src="{{ $cover }}" alt="{{ $venue->name }}" class="card-img-top object-fit-cover" style="height:160px;" loading="lazy">
    @else
        <div class="card-img-top bg-dark text-white-50 d-flex align-items-center justify-content-center fs-1 fw-bold" style="height:160px;">
            {{ strtoupper(substr($venue->name, 0, 1)) }}
        </div>
    @endif
    <div class="card-body d-flex flex-column">
        <div class="mb-2"><span class="badge text-bg-dark">{{ $venue->sport->name ?? '-' }}</span></div>
        <h5 class="card-title mb-0">{{ $venue->name }}</h5>
        <small class="text-muted">{{ $venue->city }} · {{ \App\Support\Format::time($venue->open_time) }}–{{ \App\Support\Format::time($venue->close_time) }}</small>

        <div class="small mt-2">
            @if($venue->reviews_count)
                <span class="text-warning">★</span> <strong>{{ number_format((float) $avg, 1) }}</strong>
                <span class="text-muted">({{ $venue->reviews_count }} ulasan)</span>
            @else
                <span class="text-muted">Belum ada ulasan</span>
            @endif
        </div>

        <div class="d-flex flex-wrap gap-1 mt-2 flex-grow-1 align-content-start">
            @foreach($venue->facilities->take(3) as $facility)
                <span class="badge text-bg-light border">{{ $facility->name }}</span>
            @endforeach
            @if($venue->facilities->count() > 3)
                <span class="badge text-bg-light border">+{{ $venue->facilities->count() - 3 }}</span>
            @endif
        </div>

        <div class="fw-bold mt-3">{{ \App\Support\Format::rupiah($venue->price_per_hour) }}<small class="fw-normal text-muted"> / jam</small></div>
    </div>
    <div class="card-footer bg-white border-top-0">
        <a href="{{ route('venues.show', $venue->slug) }}" class="btn btn-outline-dark btn-sm w-100">Lihat Detail</a>
    </div>
</div>
