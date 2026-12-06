@extends('layouts.app')

@section('title', 'Buat Komunitas - Courtside')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white fw-semibold">Buat Komunitas Baru</div>
            <div class="card-body">
                <form action="{{ route('communities.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Nama Komunitas</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Olahraga</label>
                            <select name="sport_id" class="form-select @error('sport_id') is-invalid @enderror" required>
                                <option value="">Pilih Olahraga</option>
                                @foreach($sports as $sport)
                                    <option value="{{ $sport->id }}" @selected(old('sport_id') == $sport->id)>{{ $sport->name }}</option>
                                @endforeach
                            </select>
                            @error('sport_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Area / Kota</label>
                            <input type="text" name="area" value="{{ old('area') }}" class="form-control @error('area') is-invalid @enderror" placeholder="Bandung Selatan" required>
                            @error('area') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tipe Komunitas</label>
                        <select name="type" class="form-select @error('type') is-invalid @enderror" required>
                            <option value="open" @selected(old('type') === 'open')>Terbuka (Bisa minta gabung)</option>
                            <option value="invite" @selected(old('type') === 'invite')>Undangan (Khusus diundang)</option>
                        </select>
                        @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" rows="3" class="form-control">{{ old('description') }}</textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Logo (Opsional)</label>
                        <input type="file" name="logo" class="form-control @error('logo') is-invalid @enderror" accept="image/*">
                        @error('logo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('communities.index') }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-dark">Simpan Komunitas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection