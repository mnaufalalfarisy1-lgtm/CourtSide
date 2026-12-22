<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD data master cabang olahraga untuk admin.
 */
class SportController extends Controller
{
    /** GET /api/admin/sports */
    public function index(Request $request): JsonResponse
    {
        // Tanpa page/per_page, kirim semua data untuk dropdown halaman Lapangan.
        if (! $request->filled('page') && ! $request->filled('per_page')) {
            $sports = Sport::orderBy('name')->get(['id', 'name']);

            return response()->json(['data' => $sports]);
        }

        $query = Sport::withCount('venues')->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where('name', 'like', "%{$search}%");
        }

        $perPage = (int) $request->query('per_page', 10);
        $perPage = min(max($perPage, 1), 50);

        return response()->json($query->paginate($perPage));
    }

    /** POST /api/admin/sports */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:sports,name'],
        ], [
            'name.required' => 'Nama cabang olahraga wajib diisi.',
            'name.max'      => 'Nama cabang olahraga maksimal 50 karakter.',
            'name.unique'   => 'Nama cabang olahraga sudah ada.',
        ]);

        $sport = Sport::create($data);

        return response()->json([
            'message' => 'Cabang olahraga berhasil ditambahkan.',
            'data'    => $sport,
        ], 201);
    }

    /** GET /api/admin/sports/{sport} */
    public function show(Sport $sport): JsonResponse
    {
        $sport->loadCount('venues');

        return response()->json(['data' => $sport]);
    }

    /** PUT|PATCH /api/admin/sports/{sport} */
    public function update(Request $request, Sport $sport): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('sports', 'name')->ignore($sport->id)],
        ], [
            'name.required' => 'Nama cabang olahraga wajib diisi.',
            'name.max'      => 'Nama cabang olahraga maksimal 50 karakter.',
            'name.unique'   => 'Nama cabang olahraga sudah ada.',
        ]);

        $sport->update($data);

        return response()->json([
            'message' => 'Cabang olahraga berhasil diperbarui.',
            'data'    => $sport,
        ]);
    }

    /** DELETE /api/admin/sports/{sport} */
    public function destroy(Sport $sport): JsonResponse
    {
        if ($sport->venues()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'Cabang olahraga tidak bisa dihapus karena masih dipakai oleh lapangan.',
            ], 409);
        }

        if ($sport->communities()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'Cabang olahraga tidak bisa dihapus karena masih dipakai oleh komunitas.',
            ], 409);
        }

        $sport->delete();

        return response()->json([
            'message' => "Cabang olahraga {$sport->name} berhasil dihapus.",
        ]);
    }
}
