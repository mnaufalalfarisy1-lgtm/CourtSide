@extends('layouts.app')

@section('title', 'Eksplor Komunitas - Courtside')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0 fw-bold">Komunitas Olahraga</h2>
        <p class="text-muted mb-0">Temukan komunitas di areamu atau buat komunitas baru.</p>
    </div>
    <a href="{{ route('communities.create') }}" class="btn btn-dark">+ Buat Komunitas</a>
</div>

@if($myInvitations->isNotEmpty())
    <div class="card border-dark mb-4">
        <div class="card-header bg-dark text-white fw-semibold">Undangan Masuk</div>
        <div class="list-group list-group-flush">
            @foreach($myInvitations as $inv)
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <a href="{{ route('communities.show', $inv->community) }}" class="fw-semibold text-decoration-none text-dark">
                            {{ $inv->community->name }}
                        </a>
                        <div class="small text-muted">
                            {{ $inv->community->sport->name }} · {{ $inv->community->area }} · Diundang oleh {{ $inv->inviter?->name ?? 'Admin' }}
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <form action="{{ route('communities.members.respond-invite', $inv->community) }}" method="POST">
                            @csrf @method('PATCH')
                            <input type="hidden" name="action" value="accept">
                            <button class="btn btn-sm btn-success">Terima</button>
                        </form>
                        <form action="{{ route('communities.members.respond-invite', $inv->community) }}" method="POST">
                            @csrf @method('PATCH')
                            <input type="hidden" name="action" value="reject">
                            <button class="btn btn-sm btn-outline-danger">Tolak</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

<form method="GET" action="{{ route('communities.index') }}" class="card card-body mb-4">
    <div class="row g-2">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama komunitas...">
        </div>
        <div class="col-md-3">
            <select name="sport_id" class="form-select">
                <option value="">Semua Olahraga</option>
                @foreach($sports as $sport)
                    <option value="{{ $sport->id }}" @selected(request('sport_id') == $sport->id)>{{ $sport->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <input type="text" name="area" value="{{ request('area') }}" class="form-control" placeholder="Area / Kota (mis. Bandung)">
        </div>
        <div class="col-md-2 d-grid">
            <button class="btn btn-dark">Filter</button>
        </div>
    </div>
</form>

<div class="row g-4">
    @forelse($communities as $community)
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        @if($community->logo)
                            <img src="{{ asset('storage/' . $community->logo) }}" class="rounded-circle object-fit-cover" width="48" height="48" alt="{{ $community->name }}">
                        @else
                            <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center fw-bold" style="width:48px;height:48px;">
                                {{ strtoupper(substr($community->name, 0, 1)) }}
                            </div>
                        @endif
                        <div>
                            <h5 class="card-title mb-0">{{ $community->name }}</h5>
                            <small class="text-muted">{{ $community->sport->name }} · {{ $community->area }}</small>
                        </div>
                    </div>
                    <p class="card-text text-muted small flex-grow-1">
                        {{ \Illuminate\Support\Str::limit($community->description ?? 'Belum ada deskripsi.', 90) }}
                    </p>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span class="badge {{ $community->type === 'open' ? 'text-bg-success' : 'text-bg-secondary' }}">
                            {{ $community->type === 'open' ? 'Terbuka' : 'Undangan' }}
                        </span>
                        <small class="text-muted">{{ $community->active_members_count }} anggota</small>
                    </div>
                </div>
                <div class="card-footer bg-white border-top-0">
                    <a href="{{ route('communities.show', $community) }}" class="btn btn-outline-dark btn-sm w-100">Lihat Profil</a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="alert alert-secondary text-center">Belum ada komunitas yang sesuai.</div>
        </div>
    @endforelse
</div>

<div class="mt-4">
    {{ $communities->links('pagination::bootstrap-5') }}
</div>
@endsection