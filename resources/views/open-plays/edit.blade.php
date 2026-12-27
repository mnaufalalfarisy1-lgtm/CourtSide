@extends('layouts.app')

@section('title', 'Edit Open Play - Courtside')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h3 class="fw-bold mb-4">Edit Open Play</h3>
                <form method="POST" action="{{ route('open-plays.update', (string) $openPlay->getKey()) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Judul Aktivitas</label>
                        <input type="text" name="judul_aktivitas" value="{{ old('judul_aktivitas', $openPlay->judul_aktivitas) }}" class="form-control @error('judul_aktivitas') is-invalid @enderror" maxlength="120">
                        @error('judul_aktivitas')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" rows="4" class="form-control @error('deskripsi') is-invalid @enderror" maxlength="1000">{{ old('deskripsi', $openPlay->deskripsi) }}</textarea>
                        @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Lokasi</label>
                        <input type="text" name="nama_lokasi" value="{{ old('nama_lokasi', $openPlay->nama_lokasi) }}" class="form-control @error('nama_lokasi') is-invalid @enderror" maxlength="150">
                        @error('nama_lokasi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Waktu Main</label>
                        <input type="datetime-local" name="jam_main" value="{{ old('jam_main', $jamMainValue) }}" class="form-control @error('jam_main') is-invalid @enderror">
                        @error('jam_main')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror">
                            <option value="open" @selected(old('status', $openPlay->status) === 'open')>Open</option>
                            <option value="full" @selected(old('status', $openPlay->status) === 'full')>Full</option>
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis Kuota</label>
                        <select id="tipe-kuota" name="tipe_kuota" class="form-select @error('tipe_kuota') is-invalid @enderror">
                            <option value="terbatas" @selected(old('tipe_kuota', $tipeKuota) === 'terbatas')>Terbatas</option>
                            <option value="bebas" @selected(old('tipe_kuota', $tipeKuota) === 'bebas')>Bebas</option>
                        </select>
                        @error('tipe_kuota')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4" id="kuota-field">
                        <label class="form-label">Kuota Maksimal</label>
                        <input type="number" name="kuota_maksimal" value="{{ old('kuota_maksimal', $kuotaMaksimal) }}" min="1" max="100" class="form-control @error('kuota_maksimal') is-invalid @enderror">
                        @error('kuota_maksimal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-dark">Simpan Perubahan</button>
                        <a href="{{ route('open-plays.show', (string) $openPlay->getKey()) }}" class="btn btn-outline-secondary">Batal</a>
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
