<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pendaftaran terpisah untuk Penyewa dan Pemilik Lapangan.
 * Pembuatan akun lewat AuthService: penyewa langsung aktif, pemilik berstatus "pending"
 * sampai admin memverifikasi (halaman admin > Pengguna).
 */
class RegisterController extends Controller
{
    public function __construct(private AuthService $auth)
    {
    }

    public function showRenter()
    {
        return view('auth.register', ['role' => 'renter']);
    }

    public function showOwner()
    {
        return view('auth.register', ['role' => 'owner']);
    }

    public function storeRenter(Request $request)
    {
        return $this->store($request, 'renter');
    }

    public function storeOwner(Request $request)
    {
        return $this->store($request, 'owner');
    }

    private function store(Request $request, string $role)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone'    => ['nullable', 'regex:/^[0-9+\- ]{8,20}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required'      => 'Nama wajib diisi.',
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Format email tidak valid.',
            'email.unique'       => 'Email sudah terdaftar.',
            'phone.regex'        => 'No. HP hanya boleh berisi angka, spasi, + dan -, 8 sampai 20 karakter.',
            'password.required'  => 'Password wajib diisi.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $user = $this->auth->register($data + ['role' => $role]);

        // Pemilik masih "pending": belum boleh masuk sampai diverifikasi admin.
        if (! $user->isActive()) {
            return redirect()->route('login.owner')
                ->with('success', 'Pendaftaran berhasil. Akun pemilik lapangan akan aktif setelah admin memverifikasi data Anda.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('venues.index')->with('success', 'Akun penyewa dibuat. Selamat mencari lapangan.');
    }
}
