<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Login TERPISAH untuk Penyewa (renter), Pemilik Lapangan (owner), dan Admin.
 * Setiap halaman hanya menerima akun dengan role yang sesuai.
 * Pengecekan password & status akun (pending / diblokir / nonaktif) ada di AuthService,
 * supaya sama dengan login API.
 * Nama route `login` (halaman pilih peran) dan `logout` dipertahankan.
 */
class LoginController extends Controller
{
    private const ROLE_LABELS = ['renter' => 'Penyewa', 'owner' => 'Pemilik Lapangan', 'admin' => 'Admin'];

    public function __construct(private AuthService $auth)
    {
    }

    public function choose()
    {
        return view('auth.choose');
    }

    public function showRenter()
    {
        return view('auth.login', ['role' => 'renter']);
    }

    public function showOwner()
    {
        return view('auth.login', ['role' => 'owner']);
    }

    public function showAdmin()
    {
        return view('auth.login', ['role' => 'admin']);
    }

    public function attemptRenter(Request $request)
    {
        return $this->attempt($request, 'renter');
    }

    public function attemptOwner(Request $request)
    {
        return $this->attempt($request, 'owner');
    }

    public function attemptAdmin(Request $request)
    {
        return $this->attempt($request, 'admin');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('venues.index');
    }

    private function attempt(Request $request, string $role)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $throttleKey = $role . '|' . Str::lower($credentials['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik."]);
        }

        try {
            $user = $this->auth->verifyCredentials($credentials['email'], $credentials['password']);
        } catch (ValidationException $e) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withInput($request->only('email'))->withErrors($e->errors());
        }

        // Role harus cocok dengan halaman login yang dipakai.
        if (! $user->hasRole($role)) {
            $actual = self::ROLE_LABELS[$user->role?->name] ?? 'lain';
            $page = match ($user->role?->name) {
                'owner' => route('login.owner'),
                'admin' => route('login.admin'),
                default => route('login.renter'),
            };

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => "Akun ini terdaftar sebagai {$actual}. Silakan masuk lewat halaman masuk {$actual}."])
                ->with('login_hint', $page);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return match ($role) {
            'admin' => redirect()->intended(route('admin.dashboard')),
            'owner' => redirect()->intended(route('owner.venues.index')),
            default => redirect()->intended(route('venues.index')),
        };
    }
}
