<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** [NAUFAL] Logika daftar & cek login, dipakai oleh controller web dan API. */
class AuthService
{
    /** Role yang boleh dipilih saat daftar sendiri. Admin hanya dibuat oleh admin. */
    public const SELF_REGISTER_ROLES = [Role::OWNER, Role::RENTER];

    /**
     * Pemilik lapangan masuk status "pending" sampai diverifikasi admin.
     * Penyewa langsung aktif.
     */
    public function register(array $data): User
    {
        $role = Role::where('name', $data['role'])->firstOrFail();

        return User::create([
            'role_id'  => $role->id,
            'name'     => $data['name'],
            'email'    => $data['email'],
            'phone'    => $data['phone'] ?? null,
            'password' => $data['password'],
            'status'   => $role->name === Role::OWNER
                ? User::STATUS_PENDING
                : User::STATUS_ACTIVE,
        ])->load('role');
    }

    /** @throws ValidationException */
    public function verifyCredentials(string $email, string $password): User
    {
        $user = User::with('role')->where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        $blocked = match ($user->status) {
            User::STATUS_PENDING   => 'Akun Anda sedang menunggu verifikasi admin. Kami akan mengaktifkannya setelah data Anda diperiksa.',
            User::STATUS_SUSPENDED => 'Akun Anda diblokir oleh admin. Hubungi admin Courtside untuk bantuan.',
            User::STATUS_INACTIVE  => 'Akun Anda dinonaktifkan. Hubungi admin Courtside untuk mengaktifkannya kembali.',
            default                => null,
        };

        if ($blocked) {
            throw ValidationException::withMessages(['email' => $blocked]);
        }

        return $user;
    }
}
