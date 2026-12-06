<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // [NAUFAL] Halaman admin memanggil /api/* memakai cookie sesi (Sanctum stateful)
        $middleware->statefulApi();

        $middleware->alias([
            'role'   => EnsureRole::class,          // contoh: role:admin  atau  role:owner,admin
            'active' => EnsureUserIsActive::class,  // tolak akun pending / suspended / inactive
        ]);

        // Tamu diarahkan ke halaman masuk sesuai area yang dituju.
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin', 'admin/*')) {
                return route('login.admin');
            }
            if ($request->is('pemilik', 'pemilik/*')) {
                return route('login.owner');
            }
            if ($request->is('booking', 'booking/*', 'lapangan/*/booking', 'communities', 'communities/*')) {
                return route('login.renter');
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
