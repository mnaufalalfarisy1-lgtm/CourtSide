@extends('layouts.app')

@section('title', 'Cari Lapangan - Courtside')

@section('content')
<div class="mb-4">
    <h2 class="mb-0 fw-bold">Cari Lapangan</h2>
    <p class="text-muted mb-0">Temukan lapangan, pilih slot, dan pesan dalam hitungan menit.</p>
</div>

<div class="row g-4">
    {{-- Filter --}}
    <div class="col-lg-3">
        <form method="GET" action="{{ route('venues.index') }}" class="card card-body">
            <div class="mb-3">
                <label for="q" class="form-label small fw-semibold">Kata kunci</label>
                <input id="q" type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama, alamat, atau kota" class="form-control form-control-sm">
            </div>

            <div class="mb-3">
                <label for="sport_id" class="form-label small fw-semibold">Olahraga</label>
                <select id="sport_id" name="sport_id" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach($sports as $sport)
                        <option value="{{ $sport->id }}" @selected((string) ($filters['sport_id'] ?? '') === (string) $sport->id)>{{ $sport->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label for="city" class="form-label small fw-semibold">Kota</label>
                <select id="city" name="city" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach($cities as $city)
                        <option value="{{ $city }}" @selected(($filters['city'] ?? '') === $city)>{{ $city }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Harga per jam (Rp)</label>
                <div class="input-group input-group-sm">
                    <input type="number" min="0" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="Min" class="form-control">
                    <input type="number" min="0" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="Maks" class="form-control">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Fasilitas</label>
                @foreach($facilities as $facility)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="facilities[]" value="{{ $facility->id }}" id="fac-{{ $facility->id }}"
                               @checked(in_array((string) $facility->id, array_map('strval', $filters['facilities'] ?? []), true))>
                        <label class="form-check-label small" for="fac-{{ $facility->id }}">{{ $facility->name }}</label>
                    </div>
                @endforeach
            </div>

            <div class="mb-3">
                <label for="sort" class="form-label small fw-semibold">Urutkan</label>
                <select id="sort" name="sort" class="form-select form-select-sm">
                    @foreach(['newest' => 'Terbaru', 'price_asc' => 'Harga terendah', 'price_desc' => 'Harga tertinggi', 'rating' => 'Rating tertinggi'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm flex-grow-1">Terapkan</button>
                <a href="{{ route('venues.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    {{-- Hasil --}}
    <div class="col-lg-9">
        <p class="small text-muted">{{ $venues->total() }} lapangan ditemukan</p>

        @if($venues->isEmpty())
            <div class="alert alert-secondary text-center">Belum ada lapangan yang cocok. Coba ubah atau reset filter.</div>
        @else
            <div class="row g-4">
                @foreach($venues as $venue)
                    <div class="col-md-6 col-xl-4">
                        @include('partials.venue-card', ['venue' => $venue])
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $venues->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
</div>
@endsection
