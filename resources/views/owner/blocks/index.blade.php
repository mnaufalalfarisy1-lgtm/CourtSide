@extends('layouts.app')

@section('title', 'Blokir Jadwal - Courtside')

@section('content')
<div class="d-flex justify-content-between align-items-end mb-4">
    <h2 class="cs-title mb-0">Blokir Jadwal</h2>
    <a href="{{ route('owner.blocks.create') }}" class="btn btn-dark">Tambah Blokir</a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Lapangan</th><th>Tanggal</th><th>Jam</th><th>Alasan</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse($blocks as $block)
                <tr>
                    <td>{{ $block->venue->name }}</td>
                    <td>{{ \Carbon\Carbon::parse($block->block_date)->format('d/m/Y') }}</td>
                    <td>{{ substr($block->start_time, 0, 5) }}–{{ substr($block->end_time, 0, 5) }}</td>
                    <td>{{ $block->reason ?: '-' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('owner.blocks.edit', $block) }}" class="btn btn-outline-dark btn-sm">Ubah</a>
                        <form method="POST" action="{{ route('owner.blocks.destroy', $block) }}" class="d-inline" onsubmit="return confirm('Hapus data ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada jadwal yang diblokir.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $blocks->links('pagination::bootstrap-5') }}</div>
@endsection
