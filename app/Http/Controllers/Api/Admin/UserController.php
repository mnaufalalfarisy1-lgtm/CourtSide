<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * [NAUFAL] CRUD Pengguna & Role (khusus admin).
 *
 * Hapus pengguna = soft delete (users memakai SoftDeletes), ditolak bila masih punya lapangan/booking/komunitas.
 *
 * Aturan verifikasi pemilik lapangan:
 *  - status "active"  pada owner  => otomatis terverifikasi (verified_at diisi)
 *  - status "pending" pada owner  => verifikasi dicabut
 */
class UserController extends Controller
{
    /** GET /api/admin/users?search=&role=&status=&per_page=10 */
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::with('role')
            ->search($request->query('search'))
            ->ofRole($request->query('role'))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest('id')
            ->paginate(min(max((int) $request->query('per_page', 10), 1), 50));

        return UserResource::collection($users);
    }

    /** POST /api/admin/users */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = new User($request->validated());
        $this->syncVerification($user, $request->user());
        $user->save();

        return (new UserResource($user->load('role')))
            ->response()
            ->setStatusCode(201);
    }

    /** GET /api/admin/users/{user} */
    public function show(User $user): UserResource
    {
        return new UserResource($user->load('role'));
    }

    /** PUT|PATCH /api/admin/users/{user} */
    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $data = $request->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $this->guardSelf($request->user(), $user, $data);

        $user->fill($data);
        $this->syncVerification($user, $request->user());
        $user->save();

        $this->revokeTokensIfBlocked($user);

        return new UserResource($user->load('role'));
    }

    /**
     * DELETE /api/admin/users/{user}
     * Akun dihapus lunak (soft delete) supaya riwayat tetap utuh. Pengguna yang masih punya
     * lapangan, booking, atau komunitas tidak boleh dihapus: blokir saja akunnya.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->guardSelf($request->user(), $user, ['status' => User::STATUS_INACTIVE]);

        $hasData = $user->venues()->withTrashed()->exists()
            || $user->bookings()->exists()
            || $user->ledCommunities()->withTrashed()->exists();

        if ($hasData) {
            return response()->json([
                'message' => 'Pengguna ini masih punya data lapangan, booking, atau komunitas, jadi belum bisa dihapus. '
                    . 'Blokir akunnya saja, atau hapus datanya lebih dulu.',
            ], 409);
        }

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->json(['message' => "Pengguna {$user->name} dihapus."]);
    }

    /** PATCH /api/admin/users/{user}/verify  (verifikasi akun pemilik) */
    public function verify(Request $request, User $user): UserResource
    {
        $user->forceFill([
            'status'      => User::STATUS_ACTIVE,
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
        ])->save();

        return new UserResource($user->load('role'));
    }

    /** PATCH /api/admin/users/{user}/status  body: {status: active|suspended|inactive} */
    public function status(Request $request, User $user): UserResource
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([
                User::STATUS_ACTIVE, User::STATUS_SUSPENDED, User::STATUS_INACTIVE,
            ])],
        ]);

        $this->guardSelf($request->user(), $user, $data);

        $user->status = $data['status'];
        $this->syncVerification($user, $request->user());
        $user->save();

        $this->revokeTokensIfBlocked($user);

        return new UserResource($user->load('role'));
    }

    // ------------------------------------------------------------------

    /** Admin tidak boleh mengunci dirinya sendiri (ubah role / nonaktifkan / hapus). */
    private function guardSelf(User $actor, User $target, array $data): void
    {
        if (! $actor->is($target)) {
            return;
        }

        if (isset($data['role_id']) && (int) $data['role_id'] !== $target->role_id) {
            throw ValidationException::withMessages([
                'role_id' => 'Anda tidak bisa mengubah role akun Anda sendiri.',
            ]);
        }

        if (isset($data['status']) && $data['status'] !== User::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'status' => 'Anda tidak bisa menonaktifkan atau menghapus akun Anda sendiri.',
            ]);
        }
    }

    private function syncVerification(User $user, User $actor): void
    {
        $isOwner = Role::whereKey($user->role_id)->value('name') === Role::OWNER;

        if (! $isOwner) {
            return;
        }

        if ($user->status === User::STATUS_ACTIVE && $user->verified_at === null) {
            $user->verified_at = now();
            $user->verified_by = $actor->id;
        } elseif ($user->status === User::STATUS_PENDING) {
            $user->verified_at = null;
            $user->verified_by = null;
        }
    }

    private function revokeTokensIfBlocked(User $user): void
    {
        if (in_array($user->status, [User::STATUS_SUSPENDED, User::STATUS_INACTIVE], true)) {
            $user->tokens()->delete();
        }
    }
}
