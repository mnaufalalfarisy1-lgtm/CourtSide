@extends('layouts.app')

@section('title', 'Perlengkapan - Courtside')

@section('content')
<h2 class="cs-title mb-4">{{ $item->exists ? 'Ubah' : 'Tambah' }} Perlengkapan</h2>

<form method="POST" action="{{ $item->exists ? route('owner.equipment.update', $item) : route('owner.equipment.store') }}" class="card card-body" style="max-width:640px">
    @csrf
    @if($item->exists) @method('PUT') @endif

    <div class="mb-3">
        <label for="venue_id" class="form-label">Lapangan</label>
        <select id="venue_id" name="venue_id" class="form-select" required>
            <option value="">Pilih lapangan</option>
            @foreach($venues as $venue)
                <option value="{{ $venue->id }}" @selected((string) old('venue_id', $item->venue_id) === (string) $venue->id)>{{ $venue->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="mb-3">
        <label for="name" class="form-label">Nama perlengkapan</label>
        <input id="name" type="text" name="name" value="{{ old('name', $item->name) }}" class="form-control" required>
    </div>
    <div class="mb-3">
        <label for="price" class="form-label">Harga sewa per sesi (Rp)</label>
        <input id="price" type="number" name="price" value="{{ old('price', $item->price) }}" class="form-control" min="0" required>
    </div>
    <div class="mb-3">
        <label for="stock" class="form-label">Stok</label>
        <input id="stock" type="number" name="stock" value="{{ old('stock', $item->stock) }}" class="form-control" min="0" required>
    </div>
    <div class="mb-3">
        <label for="description" class="form-label">Keterangan (opsional)</label>
        <input id="description" type="text" name="description" value="{{ old('description', $item->description) }}" class="form-control" maxlength="255">
    </div>
    <div class="form-check mb-3">
        <input id="is_available" type="checkbox" name="is_available" value="1" class="form-check-input" @checked(old('_token') ? old('is_available') : $item->is_available)>
        <label for="is_available" class="form-check-label">Tersedia untuk disewa</label>
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-dark">Simpan</button>
        <a href="{{ route('owner.equipment.index') }}" class="btn btn-outline-dark">Batal</a>
    </div>
</form>
@endsection
