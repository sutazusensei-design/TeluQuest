<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Di belakang proxy HTTPS (Railway): baca X-Forwarded-* agar URL file & redirect memakai https
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
        $middleware->append(\App\Http\Middleware\UseRequestHostForFiles::class);
        $middleware->alias([
            'player.active' => \App\Http\Middleware\EnsurePlayerActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API selalu menjawab JSON (aplikasi Unity tidak bisa membaca halaman error HTML)
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());
    })->create();
