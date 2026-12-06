<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * [NAUFAL] Batasi route berdasarkan role.
 * Pemakaian: ->middleware('role:admin')  atau  ->middleware('role:owner,admin')
 * Pasang SETELAH middleware auth.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->loadMissing('role')->hasRole(...$roles)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Anda tidak punya akses ke halaman ini.'], 403);
            }

            abort(403, 'Anda tidak punya akses ke halaman ini.');
        }

        return $next($request);
    }
}
