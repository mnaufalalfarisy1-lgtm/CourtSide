<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\JsonResponse;

/** [NAUFAL] Daftar role untuk dropdown (filter & form pengguna). */
class RoleController extends Controller
{
    /** GET /api/admin/roles */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Role::withCount('users')->orderBy('id')->get(['id', 'name', 'label']),
        ]);
    }
}
