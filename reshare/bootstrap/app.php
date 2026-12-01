<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RoleMiddleware;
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
        // Alias middleware role: dipakai pada route sebagai role:admin atau role:admin,user
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        // Inertia dijalankan pada setiap request web agar shared props (auth, flash) tersedia
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        // Tamu pada /api/* langsung mendapat 401 (JSON); halaman web tetap diarahkan ke login
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('api/*') ? null : route('login')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Error pada /api/* selalu berformat JSON, halaman web tidak berubah
        $exceptions->shouldRenderJsonWhen(
            fn ($request, $e) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
