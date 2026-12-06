<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

/** [NAUFAL] Autentikasi API berbasis token Sanctum. */
class AuthController extends Controller
{
    public function __construct(private AuthService $auth)
    {
    }

    /** POST /api/register */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone'    => ['nullable', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role'     => ['required', Rule::in(AuthService::SELF_REGISTER_ROLES)],
        ]);

        $user = $this->auth->register($data);

        // Pemilik masih pending: belum dapat token sampai diverifikasi admin.
        if (! $user->isActive()) {
            return response()->json([
                'message' => 'Pendaftaran berhasil. Akun Anda akan aktif setelah diverifikasi admin.',
                'data'    => new UserResource($user),
            ], 201);
        }

        return response()->json([
            'message' => 'Pendaftaran berhasil.',
            'data'    => new UserResource($user),
            'token'   => $user->createToken('api')->plainTextToken,
        ], 201);
    }

    /** POST /api/login */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = $this->auth->verifyCredentials($credentials['email'], $credentials['password']);

        return response()->json([
            'data'  => new UserResource($user),
            'token' => $user->createToken('api')->plainTextToken,
        ]);
    }

    /** GET /api/me */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('role'));
    }

    /** POST /api/logout */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        // Saat dipanggil dari frontend (cookie sesi) tokennya bersifat sementara, tidak ada yang dihapus.
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Anda sudah keluar.']);
    }
}
