<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * [NAUFAL] Menendang pengguna yang statusnya berubah jadi suspended/inactive/pending
 * saat sedang login. Pasang SETELAH middleware auth.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun Anda tidak aktif. Hubungi admin Courtside.'], 403);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun Anda tidak aktif. Hubungi admin Courtside.']);
        }

        return $next($request);
    }
}
