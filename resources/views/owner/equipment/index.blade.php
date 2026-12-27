@extends('layouts.app')

@section('title', 'Perlengkapan Sewa - Courtside')

@section('content')
<div class="d-flex justify-content-between align-items-end mb-4">
    <h2 class="cs-title mb-0">Perlengkapan Sewa</h2>
    <a href="{{ route('owner.equipment.create') }}" class="btn btn-dark">Tambah Perlengkapan</a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Nama</th><th>Lapangan</th><th>Harga sewa</th><th>Stok</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse($items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->venue->name }}</td>
                    <td>{{ \App\Support\Format::rupiah($item->price) }}</td>
                    <td>{{ $item->stock }}</td>
                    <td>{{ $item->is_available ? 'Tersedia' : 'Tidak tersedia' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('owner.equipment.edit', $item) }}" class="btn btn-outline-dark btn-sm">Ubah</a>
                        <form method="POST" action="{{ route('owner.equipment.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Hapus data ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada perlengkapan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $items->links('pagination::bootstrap-5') }}</div>
@endsection
