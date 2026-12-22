<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD data voucher promo untuk admin.
 */
class VoucherController extends Controller
{
    /** GET /api/admin/vouchers */
    public function index(Request $request): JsonResponse
    {
        $query = Voucher::query()->latest('id');

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%");
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $perPage = (int) $request->query('per_page', 10);
        $perPage = min(max($perPage, 1), 50);

        return response()->json($query->paginate($perPage));
    }

    /** POST /api/admin/vouchers */
    public function store(Request $request): JsonResponse
    {
        if ($request->has('code') && is_string($request->input('code'))) {
            $request->merge([
                'code' => strtoupper(trim($request->input('code'))),
            ]);
        }

        $discountRules = ['required', 'integer', 'min:1'];
        if ($request->input('discount_type') === 'percent') {
            $discountRules[] = 'max:100';
        }

        $data = $request->validate([
            'code'           => ['required', 'string', 'max:40', 'unique:vouchers,code'],
            'title'          => ['required', 'string', 'max:120'],
            'discount_type'  => ['required', Rule::in(['percent', 'fixed'])],
            'discount_value' => $discountRules,
            'quota'          => ['required', 'integer', 'min:0'],
            'starts_at'      => ['required', 'date'],
            'ends_at'        => ['required', 'date', 'after_or_equal:starts_at'],
            'is_active'      => ['sometimes', 'boolean'],
        ], [
            'code.required'           => 'Kode voucher wajib diisi.',
            'code.max'                => 'Kode voucher maksimal 40 karakter.',
            'code.unique'             => 'Kode voucher sudah digunakan.',
            'title.required'          => 'Judul voucher wajib diisi.',
            'title.max'               => 'Judul voucher maksimal 120 karakter.',
            'discount_type.required'  => 'Tipe diskon wajib dipilih.',
            'discount_type.in'        => 'Tipe diskon harus persen atau nominal.',
            'discount_value.required' => 'Nilai diskon wajib diisi.',
            'discount_value.integer'  => 'Nilai diskon harus berupa angka bulat.',
            'discount_value.min'      => 'Nilai diskon minimal 1.',
            'discount_value.max'      => 'Diskon persen maksimal 100.',
            'quota.required'          => 'Kuota wajib diisi.',
            'quota.integer'           => 'Kuota harus berupa angka bulat.',
            'quota.min'               => 'Kuota minimal 0.',
            'starts_at.required'      => 'Tanggal mulai wajib diisi.',
            'starts_at.date'          => 'Format tanggal mulai tidak valid.',
            'ends_at.required'        => 'Tanggal berakhir wajib diisi.',
            'ends_at.date'            => 'Format tanggal berakhir tidak valid.',
            'ends_at.after_or_equal'  => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        $voucher = Voucher::create($data);

        return response()->json([
            'message' => 'Voucher berhasil ditambahkan.',
            'data'    => $voucher,
        ], 201);
    }

    /** GET /api/admin/vouchers/{voucher} */
    public function show(Voucher $voucher): JsonResponse
    {
        return response()->json(['data' => $voucher]);
    }

    /** PUT|PATCH /api/admin/vouchers/{voucher} */
    public function update(Request $request, Voucher $voucher): JsonResponse
    {
        if ($request->has('code') && is_string($request->input('code'))) {
            $request->merge([
                'code' => strtoupper(trim($request->input('code'))),
            ]);
        }

        $discountRules = ['required', 'integer', 'min:1'];
        if ($request->input('discount_type') === 'percent') {
            $discountRules[] = 'max:100';
        }

        $data = $request->validate([
            'code'           => ['required', 'string', 'max:40', Rule::unique('vouchers', 'code')->ignore($voucher->id)],
            'title'          => ['required', 'string', 'max:120'],
            'discount_type'  => ['required', Rule::in(['percent', 'fixed'])],
            'discount_value' => $discountRules,
            'quota'          => ['required', 'integer', 'min:0'],
            'starts_at'      => ['required', 'date'],
            'ends_at'        => ['required', 'date', 'after_or_equal:starts_at'],
            'is_active'      => ['sometimes', 'boolean'],
        ], [
            'code.required'           => 'Kode voucher wajib diisi.',
            'code.max'                => 'Kode voucher maksimal 40 karakter.',
            'code.unique'             => 'Kode voucher sudah digunakan.',
            'title.required'          => 'Judul voucher wajib diisi.',
            'title.max'               => 'Judul voucher maksimal 120 karakter.',
            'discount_type.required'  => 'Tipe diskon wajib dipilih.',
            'discount_type.in'        => 'Tipe diskon harus persen atau nominal.',
            'discount_value.required' => 'Nilai diskon wajib diisi.',
            'discount_value.integer'  => 'Nilai diskon harus berupa angka bulat.',
            'discount_value.min'      => 'Nilai diskon minimal 1.',
            'discount_value.max'      => 'Diskon persen maksimal 100.',
            'quota.required'          => 'Kuota wajib diisi.',
            'quota.integer'           => 'Kuota harus berupa angka bulat.',
            'quota.min'               => 'Kuota minimal 0.',
            'starts_at.required'      => 'Tanggal mulai wajib diisi.',
            'starts_at.date'          => 'Format tanggal mulai tidak valid.',
            'ends_at.required'        => 'Tanggal berakhir wajib diisi.',
            'ends_at.date'            => 'Format tanggal berakhir tidak valid.',
            'ends_at.after_or_equal'  => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
        ]);

        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $voucher->update($data);

        return response()->json([
            'message' => 'Voucher berhasil diperbarui.',
            'data'    => $voucher,
        ]);
    }

    /** DELETE /api/admin/vouchers/{voucher} */
    public function destroy(Voucher $voucher): JsonResponse
    {
        $voucher->delete();

        return response()->json([
            'message' => "Voucher {$voucher->code} berhasil dihapus.",
        ]);
    }
}
