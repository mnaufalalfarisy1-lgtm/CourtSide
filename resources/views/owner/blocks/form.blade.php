@extends('layouts.app')

@section('title', 'Blokir Jadwal - Courtside')

@section('content')
<h2 class="cs-title mb-4">{{ $block->exists ? 'Ubah' : 'Tambah' }} Blokir Jadwal</h2>

<form method="POST" action="{{ $block->exists ? route('owner.blocks.update', $block) : route('owner.blocks.store') }}" class="card card-body" style="max-width:640px">
    @csrf
    @if($block->exists) @method('PUT') @endif

    <div class="mb-3">
        <label for="venue_id" class="form-label">Lapangan</label>
        <select id="venue_id" name="venue_id" class="form-select" required>
            <option value="">Pilih lapangan</option>
            @foreach($venues as $venue)
                <option value="{{ $venue->id }}" @selected((string) old('venue_id', $block->venue_id) === (string) $venue->id)>{{ $venue->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="mb-3">
        <label for="block_date" class="form-label">Tanggal</label>
        <input id="block_date" type="date" name="block_date" value="{{ old('block_date', $block->block_date) }}" class="form-control" required>
    </div>
    <div class="mb-3">
        <label for="start_time" class="form-label">Jam mulai</label>
        <input id="start_time" type="time" name="start_time" value="{{ old('start_time', substr((string) $block->start_time, 0, 5)) }}" class="form-control" required>
    </div>
    <div class="mb-3">
        <label for="end_time" class="form-label">Jam selesai</label>
        <input id="end_time" type="time" name="end_time" value="{{ old('end_time', substr((string) $block->end_time, 0, 5)) }}" class="form-control" required>
    </div>
    <div class="mb-3">
        <label for="reason" class="form-label">Alasan (opsional)</label>
        <input id="reason" type="text" name="reason" value="{{ old('reason', $block->reason) }}" class="form-control" maxlength="150">
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-dark">Simpan</button>
        <a href="{{ route('owner.blocks.index') }}" class="btn btn-outline-dark">Batal</a>
    </div>
</form>
@endsection
