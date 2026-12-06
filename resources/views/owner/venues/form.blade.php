@extends('layouts.app')

@php
    $isEdit = $venue->exists;
    $action = $isEdit ? route('owner.venues.update', $venue) : route('owner.venues.store');
    $blocked = $isEdit && $venue->status === 'blocked';
    $fmt = fn ($t) => \App\Support\Format::time($t);
@endphp

@section('title', ($isEdit ? 'Ubah' : 'Tambah') . ' Lapangan - Courtside')

@section('content')
<div class="mb-4">
    <p class="small text-muted mb-1"><a href="{{ route('owner.venues.index') }}">Lapangan Saya</a></p>
    <h2 class="cs-title">{{ $isEdit ? 'Ubah Lapangan' : 'Tambah Lapangan' }}</h2>
    <p class="text-muted mb-0">Harga dan jam operasional dipakai untuk menghitung slot yang bisa dipesan penyewa.</p>
</div>

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="card card-body shadow-sm">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-12">
            <label for="name" class="form-label fw-semibold">Nama lapangan</label>
            <input id="name" name="name" value="{{ old('name', $venue->name) }}" maxlength="150" required class="form-control @error('name') is-invalid @enderror">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6">
            <label for="sport_id" class="form-label fw-semibold">Jenis olahraga</label>
            <select id="sport_id" name="sport_id" required class="form-select @error('sport_id') is-invalid @enderror">
                <option value="">Pilih…</option>
                @foreach($sports as $sport)
                    <option value="{{ $sport->id }}" @selected((string) old('sport_id', $venue->sport_id) === (string) $sport->id)>{{ $sport->name }}</option>
                @endforeach
            </select>
            @error('sport_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6">
            <label for="price_per_hour" class="form-label fw-semibold">Harga per jam (Rp)</label>
            <input id="price_per_hour" name="price_per_hour" inputmode="numeric" placeholder="150000"
                   value="{{ old('price_per_hour', $venue->price_per_hour ? (int) $venue->price_per_hour : '') }}" required
                   class="form-control @error('price_per_hour') is-invalid @enderror">
            @error('price_per_hour')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-8">
            <label for="address" class="form-label fw-semibold">Alamat</label>
            <input id="address" name="address" value="{{ old('address', $venue->address) }}" maxlength="255" required class="form-control @error('address') is-invalid @enderror">
            @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label for="city" class="form-label fw-semibold">Kota</label>
            <input id="city" name="city" value="{{ old('city', $venue->city) }}" maxlength="80" required class="form-control @error('city') is-invalid @enderror">
            @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-3">
            <label for="open_time" class="form-label fw-semibold">Jam buka</label>
            <input id="open_time" type="time" name="open_time" value="{{ old('open_time', $fmt($venue->open_time)) }}" required class="form-control @error('open_time') is-invalid @enderror">
            @error('open_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-3">
            <label for="close_time" class="form-label fw-semibold">Jam tutup</label>
            <input id="close_time" type="time" name="close_time" value="{{ old('close_time', $fmt($venue->close_time)) }}" required class="form-control @error('close_time') is-invalid @enderror">
            @error('close_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="status" class="form-label fw-semibold">Status</label>
            @if($blocked)
                <input class="form-control" value="Diblokir admin" disabled>
                <input type="hidden" name="status" value="inactive">
                <div class="form-text">Lapangan ini diblokir admin. Hubungi admin Courtside untuk membukanya.</div>
            @else
                <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                    <option value="active" @selected(old('status', $venue->status) === 'active')>Aktif (tampil di katalog)</option>
                    <option value="inactive" @selected(old('status', $venue->status) === 'inactive')>Nonaktif (disembunyikan)</option>
                </select>
                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @endif
        </div>

        <div class="col-12">
            <label for="description" class="form-label fw-semibold">Deskripsi <span class="text-muted small fw-normal">(opsional)</span></label>
            <textarea id="description" name="description" rows="3" maxlength="2000" class="form-control @error('description') is-invalid @enderror">{{ old('description', $venue->description) }}</textarea>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
            <div class="form-label fw-semibold">Fasilitas</div>
            @php $chosen = collect(old('facilities', $selected))->map(fn ($v) => (int) $v)->all(); @endphp
            <div class="d-flex flex-wrap gap-3">
                @foreach($facilities as $facility)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="facilities[]" value="{{ $facility->id }}" id="fac-{{ $facility->id }}" @checked(in_array($facility->id, $chosen, true))>
                        <label class="form-check-label" for="fac-{{ $facility->id }}">{{ $facility->name }}</label>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="col-12">
            <label for="photos" class="form-label fw-semibold">{{ $isEdit ? 'Tambah foto' : 'Foto lapangan' }}</label>
            <input id="photos" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" class="form-control @error('photos') is-invalid @enderror @error('photos.*') is-invalid @enderror">
            @error('photos')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @error('photos.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text">
                JPG, PNG, atau WEBP, maks. 2 MB per foto, total maks. 8 foto. Foto pertama otomatis jadi sampul.
                @if($isEdit) Foto yang sudah ada dikelola di halaman detail. @endif
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-dark">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Lapangan' }}</button>
        <a href="{{ $isEdit ? route('owner.venues.show', $venue) : route('owner.venues.index') }}" class="btn btn-outline-dark">Batal</a>
    </div>
</form>
@endsection
