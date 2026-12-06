@extends('layouts.app')

@section('title', 'Edit Komunitas - Courtside')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white fw-semibold">Edit Profil Komunitas</div>
            <div class="card-body">
                <form action="{{ route('communities.update', $community) }}" method="POST" enctype="multipart/form-data">
                    @csrf @method('PUT')

                    <div class="mb-3">
                        <label class="form-label">Nama Komunitas</label>
                        <input type="text" name="name" value="{{ old('name', $community->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Olahraga</label>
                            <select name="sport_id" class="form-select" required>
                                @foreach($sports as $sport)
                                    <option value="{{ $sport->id }}" @selected(old('sport_id', $community->sport_id) == $sport->id)>{{ $sport->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Area / Kota</label>
                            <input type="text" name="area" value="{{ old('area', $community->area) }}" class="form-control" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tipe Komunitas</label>
                        <select name="type" class="form-select" required>
                            <option value="open" @selected(old('type', $community->type) === 'open')>Terbuka</option>
                            <option value="invite" @selected(old('type', $community->type) === 'invite')>Undangan</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" rows="3" class="form-control">{{ old('description', $community->description) }}</textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Ganti Logo (Opsional)</label>
                        <input type="file" name="logo" class="form-control" accept="image/*">
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('communities.show', $community) }}" class="btn btn-outline-secondary">Kembali</a>
                        <button type="submit" class="btn btn-dark">Update Profil</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection