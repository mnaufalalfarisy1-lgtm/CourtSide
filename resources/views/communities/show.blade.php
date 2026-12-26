@extends('layouts.app')

@section('title', $community->name . ' - Courtside')

@section('content')
<a href="{{ route('communities.index') }}" class="btn btn-sm btn-outline-secondary mb-3">&larr; Kembali ke Daftar</a>

<div class="card shadow-sm mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div class="d-flex gap-3 align-items-center">
            @if($community->logo)
                <img src="{{ asset('storage/' . $community->logo) }}" class="rounded-circle object-fit-cover" width="72" height="72" alt="{{ $community->name }}">
            @else
                <div class="rounded-circle bg-dark text-white d-flex align-items-center justify-content-center fs-3 fw-bold" style="width:72px;height:72px;">
                    {{ strtoupper(substr($community->name, 0, 1)) }}
                </div>
            @endif
            <div>
                <h3 class="mb-1 fw-bold">{{ $community->name }}</h3>
                <div class="text-muted small mb-2">
                    {{ $community->sport->name }} · {{ $community->area }} · Ketua: <strong>{{ $community->leader->name }}</strong>
                </div>
                <span class="badge {{ $community->type === 'open' ? 'text-bg-success' : 'text-bg-secondary' }}">
                    {{ $community->type === 'open' ? 'Terbuka' : 'Khusus Undangan' }}
                </span>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if($isManager)
                <a href="{{ route('communities.edit', $community) }}" class="btn btn-outline-dark btn-sm">Edit Profil</a>
            @endif

            @if($isLeader)
                <form action="{{ route('communities.destroy', $community) }}" method="POST" onsubmit="return confirm('Yakin bubarkan komunitas ini?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm">Bubarkan</button>
                </form>
            @elseif($myMembership && $myMembership->status === 'active')
                <form action="{{ route('communities.members.leave', $community) }}" method="POST" onsubmit="return confirm('Keluar dari komunitas?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm">Keluar Komunitas</button>
                </form>
            @elseif($myMembership && $myMembership->status === 'requested')
                <button class="btn btn-secondary btn-sm" disabled>Menunggu Persetujuan</button>
            @elseif($myMembership && $myMembership->status === 'invited')
                <form action="{{ route('communities.members.respond-invite', $community) }}" method="POST">
                    @csrf @method('PATCH')
                    <input type="hidden" name="action" value="accept">
                    <button class="btn btn-success btn-sm">Terima Undangan</button>
                </form>
                <form action="{{ route('communities.members.respond-invite', $community) }}" method="POST">
                    @csrf @method('PATCH')
                    <input type="hidden" name="action" value="reject">
                    <button class="btn btn-outline-danger btn-sm">Tolak</button>
                </form>
            @elseif($community->type === 'open')
                <form action="{{ route('communities.members.join', $community) }}" method="POST">
                    @csrf
                    <button class="btn btn-dark btn-sm">Minta Gabung</button>
                </form>
            @endif
        </div>
    </div>
    <div class="card-footer bg-white d-flex flex-wrap align-items-center gap-2">
        @if($community->description)
            <span class="text-muted">{{ $community->description }}</span>
        @endif
        <span class="badge rounded-pill text-bg-light border text-secondary px-3 py-2">
            <span aria-hidden="true">◷</span>
            @if($community->jam_mulai && $community->jam_selesai)
                Jadwal Main: {{ $community->jam_mulai }} - {{ $community->jam_selesai }} ({{ $community->durasi_main }})
            @else
                Jadwal Main: Belum diatur
            @endif
        </span>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">Anggota Aktif ({{ $activeMembers->count() }})</div>
            <div class="list-group list-group-flush">
                @foreach($activeMembers as $member)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ $member->user->name }}</div>
                            <small class="text-muted text-uppercase">{{ $member->role }}</small>
                        </div>
                        <div class="d-flex gap-2 align-items-center">
                            @if($isLeader && $member->role !== 'leader')
                                <form action="{{ route('communities.members.role', [$community, $member]) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="role" value="{{ $member->role === 'admin' ? 'member' : 'admin' }}">
                                    <button class="btn btn-outline-secondary btn-sm">
                                        {{ $member->role === 'admin' ? 'Jadikan Member' : 'Jadikan Admin' }}
                                    </button>
                                </form>
                            @endif

                            @if($isManager && $member->role !== 'leader' && $member->user_id !== auth()->id())
                                <form action="{{ route('communities.members.kick', [$community, $member]) }}" method="POST" onsubmit="return confirm('Keluarkan anggota ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm">Keluarkan</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @if($isManager)
        <div class="col-md-5 d-flex flex-column gap-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-semibold">Undang Pengguna</div>
                <div class="card-body">
                    @if($invitableUsers->isEmpty())
                        <p class="text-muted small mb-0">Semua pengguna penyewa sudah tergabung atau diundang.</p>
                    @else
                        <form action="{{ route('communities.members.invite', $community) }}" method="POST" class="d-flex gap-2">
                            @csrf
                            <select name="user_id" class="form-select form-select-sm" required>
                                <option value="">Pilih pengguna...</option>
                                @foreach($invitableUsers as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                                @endforeach
                            </select>
                            <button class="btn btn-dark btn-sm">Undang</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white fw-semibold">Permintaan Gabung ({{ $pendingRequests->count() }})</div>
                <div class="list-group list-group-flush">
                    @forelse($pendingRequests as $req)
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <span>{{ $req->user->name }}</span>
                            <div class="d-flex gap-1">
                                <form action="{{ route('communities.members.respond-request', [$community, $req]) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="action" value="approve">
                                    <button class="btn btn-success btn-sm">Terima</button>
                                </form>
                                <form action="{{ route('communities.members.respond-request', [$community, $req]) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="action" value="reject">
                                    <button class="btn btn-outline-danger btn-sm">Tolak</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="list-group-item text-muted small">Belum ada permintaan gabung.</div>
                    @endforelse
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white fw-semibold">Jadwal Main</div>
                <div class="card-body">
                    <form action="{{ route('communities.schedule.update', $community) }}" method="POST">
                        @csrf @method('PATCH')
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small" for="jam_mulai">Jam Mulai</label>
                                <input type="time" id="jam_mulai" name="jam_mulai"
                                    value="{{ old('jam_mulai', $community->jam_mulai) }}"
                                    class="form-control form-control-sm @error('jam_mulai') is-invalid @enderror">
                                @error('jam_mulai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label small" for="jam_selesai">Jam Selesai</label>
                                <input type="time" id="jam_selesai" name="jam_selesai"
                                    value="{{ old('jam_selesai', $community->jam_selesai) }}"
                                    class="form-control form-control-sm @error('jam_selesai') is-invalid @enderror">
                                @error('jam_selesai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between mt-3">
                            <span class="badge rounded-pill text-bg-light border text-secondary px-3 py-2">
                                Durasi: <strong id="durasi-main-preview">-</strong>
                            </span>
                            <button type="submit" class="btn btn-dark btn-sm">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>

            @if($invitedMembers->isNotEmpty())
                <div class="card shadow-sm">
                    <div class="card-header bg-white fw-semibold">Menunggu Konfirmasi Undangan</div>
                    <div class="list-group list-group-flush">
                        @foreach($invitedMembers as $inv)
                            <div class="list-group-item small">{{ $inv->user->name }}</div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>
<script>
    function updateDurasiMain() {
        const mulai = document.getElementById('jam_mulai')?.value;
        const selesai = document.getElementById('jam_selesai')?.value;
        const preview = document.getElementById('durasi-main-preview');

        if (!preview) {
            return;
        }

        if (!mulai || !selesai) {
            preview.textContent = '-';
            return;
        }

        const [startHour, startMinute] = mulai.split(':').map(Number);
        const [endHour, endMinute] = selesai.split(':').map(Number);
        let duration = ((endHour * 60) + endMinute) - ((startHour * 60) + startMinute);

        if (duration < 0) {
            duration += 24 * 60;
        }

        const hours = Math.floor(duration / 60);
        const minutes = duration % 60;
        preview.textContent = minutes === 0
            ? `${hours} jam`
            : `${hours} jam ${minutes} menit`;
    }

    document.getElementById('jam_mulai')?.addEventListener('input', updateDurasiMain);
    document.getElementById('jam_selesai')?.addEventListener('input', updateDurasiMain);
    updateDurasiMain();
</script>
@endsection