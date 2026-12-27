@extends('layouts.app')

@section('title', 'Buat Open Play - Courtside')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h3 class="fw-bold mb-4">Buat Open Play</h3>
                <form method="POST" action="{{ route('open-plays.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Judul Aktivitas</label>
                        <input type="text" name="judul_aktivitas" value="{{ old('judul_aktivitas') }}" class="form-control @error('judul_aktivitas') is-invalid @enderror" maxlength="120">
                        @error('judul_aktivitas')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" rows="4" class="form-control @error('deskripsi') is-invalid @enderror" maxlength="1000">{{ old('deskripsi') }}</textarea>
                        @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Lokasi</label>
                        <input type="text" name="nama_lokasi" value="{{ old('nama_lokasi') }}" class="form-control @error('nama_lokasi') is-invalid @enderror" maxlength="150">
                        @error('nama_lokasi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Waktu Main</label>
                        <input type="datetime-local" name="jam_main" value="{{ old('jam_main') }}" class="form-control @error('jam_main') is-invalid @enderror">
                        @error('jam_main')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis Kuota</label>
                        <select id="tipe-kuota" name="tipe_kuota" class="form-select @error('tipe_kuota') is-invalid @enderror">
                            <option value="terbatas" @selected(old('tipe_kuota', 'terbatas') === 'terbatas')>Terbatas</option>
                            <option value="bebas" @selected(old('tipe_kuota') === 'bebas')>Bebas</option>
                        </select>
                        @error('tipe_kuota')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4" id="kuota-field">
                        <label class="form-label">Kuota Maksimal</label>
                        <input type="number" name="kuota_maksimal" value="{{ old('kuota_maksimal') }}" min="1" max="100" class="form-control @error('kuota_maksimal') is-invalid @enderror">
                        @error('kuota_maksimal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-dark">Simpan</button>
                        <a href="{{ route('open-plays.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const tipeKuota = document.getElementById('tipe-kuota');
    const kuotaField = document.getElementById('kuota-field');
    const kuotaInput = kuotaField.querySelector('input');

    function toggleKuota() {
        const terbatas = tipeKuota.value === 'terbatas';
        kuotaField.classList.toggle('d-none', !terbatas);
        kuotaInput.disabled = !terbatas;
    }

    tipeKuota.addEventListener('change', toggleKuota);
    toggleKuota();
</script>
@endpush
