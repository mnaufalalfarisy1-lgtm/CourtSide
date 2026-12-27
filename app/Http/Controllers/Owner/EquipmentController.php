<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** CRUD Perlengkapan Sewa (role Pemilik). */
class EquipmentController extends Controller
{
    public function index(Request $request)
    {
        $items = Equipment::with('venue')
            ->whereHas('venue', fn ($q) => $q->where('owner_id', $request->user()->id)->whereNull('deleted_at'))
            ->when($request->query('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->latest('id')->paginate(10)->withQueryString();

        return view('owner.equipment.index', compact('items'));
    }

    public function create(Request $request)
    {
        return $this->form($request, new Equipment(['is_available' => true]));
    }

    public function store(Request $request)
    {
        Equipment::create($this->validated($request));

        return redirect()->route('owner.equipment.index')->with('success', 'Perlengkapan ditambahkan.');
    }

    public function edit(Request $request, Equipment $equipment)
    {
        $this->authorizeItem($equipment);

        return $this->form($request, $equipment);
    }

    public function update(Request $request, Equipment $equipment)
    {
        $this->authorizeItem($equipment);
        $equipment->update($this->validated($request));

        return redirect()->route('owner.equipment.index')->with('success', 'Perlengkapan diperbarui.');
    }

    public function destroy(Equipment $equipment)
    {
        $this->authorizeItem($equipment);
        $equipment->delete();

        return redirect()->route('owner.equipment.index')->with('success', 'Perlengkapan dihapus.');
    }

    private function form(Request $request, Equipment $item)
    {
        return view('owner.equipment.form', [
            'item'   => $item,
            'venues' => Venue::where('owner_id', $request->user()->id)->orderBy('name')->get(),
        ]);
    }

    private function authorizeItem(Equipment $equipment): void
    {
        abort_unless($equipment->venue, 404);
        Gate::authorize('manage', $equipment->venue);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'venue_id'    => ['required', 'integer'],
            'name'        => ['required', 'string', 'max:100'],
            'price'       => ['required', 'integer', 'min:0', 'max:10000000'],
            'stock'       => ['required', 'integer', 'min:0', 'max:10000'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'venue_id.required' => 'Pilih lapangan.',
            'name.required'     => 'Nama perlengkapan wajib diisi.',
            'price.required'    => 'Harga sewa wajib diisi.',
            'stock.required'    => 'Stok wajib diisi.',
        ]);

        Venue::where('owner_id', $request->user()->id)->findOrFail($data['venue_id']);
        $data['is_available'] = $request->boolean('is_available');

        return $data;
    }
}
