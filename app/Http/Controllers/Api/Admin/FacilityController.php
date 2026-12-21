<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD data master fasilitas lapangan untuk admin.
 */
class FacilityController extends Controller
{
    /** GET /api/admin/facilities */
    public function index(Request $request): JsonResponse
    {
        $query = Facility::withCount('venues')->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where('name', 'like', "%{$search}%");
        }

        $perPage = (int) $request->query('per_page', 10);
        $perPage = min(max($perPage, 1), 50);

        return response()->json($query->paginate($perPage));
    }

    /** POST /api/admin/facilities */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:facilities,name'],
            'icon' => ['nullable', 'string', 'max:50'],
        ], [
            'name.required' => 'Nama fasilitas wajib diisi.',
            'name.max'      => 'Nama fasilitas maksimal 50 karakter.',
            'name.unique'   => 'Nama fasilitas sudah ada.',
            'icon.max'      => 'Nama ikon maksimal 50 karakter.',
        ]);

        $facility = Facility::create($data);

        return response()->json([
            'message' => 'Fasilitas berhasil ditambahkan.',
            'data'    => $facility,
        ], 201);
    }

    /** GET /api/admin/facilities/{facility} */
    public function show(Facility $facility): JsonResponse
    {
        $facility->loadCount('venues');

        return response()->json(['data' => $facility]);
    }

    /** PUT|PATCH /api/admin/facilities/{facility} */
    public function update(Request $request, Facility $facility): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('facilities', 'name')->ignore($facility->id)],
            'icon' => ['nullable', 'string', 'max:50'],
        ], [
            'name.required' => 'Nama fasilitas wajib diisi.',
            'name.max'      => 'Nama fasilitas maksimal 50 karakter.',
            'name.unique'   => 'Nama fasilitas sudah ada.',
            'icon.max'      => 'Nama ikon maksimal 50 karakter.',
        ]);

        $facility->update($data);

        return response()->json([
            'message' => 'Fasilitas berhasil diperbarui.',
            'data'    => $facility,
        ]);
    }

    /** DELETE /api/admin/facilities/{facility} */
    public function destroy(Facility $facility): JsonResponse
    {
        if ($facility->venues()->exists()) {
            return response()->json([
                'message' => 'Fasilitas tidak bisa dihapus karena masih dipakai oleh lapangan.',
            ], 409);
        }

        $facility->delete();

        return response()->json([
            'message' => "Fasilitas {$facility->name} berhasil dihapus.",
        ]);
    }
}
