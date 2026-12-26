<?php

use App\Http\Middleware\CobaJam;
use App\Http\Middleware\HeaderAman;
use App\Http\Middleware\Kunci;
use App\Http\Middleware\Peran;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['peran' => Peran::class, 'kunci' => Kunci::class]);
        // Tombol di notifikasi tidak punya token halaman. Tautannya sendiri yang bertanda tangan.
        $middleware->preventRequestForgery(except: ['alarm/*', 'gelas/*']);
        $middleware->web(append: [HeaderAman::class, CobaJam::class]);
        $middleware->redirectGuestsTo('/masuk');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['kode', 'pin', 'pin_confirmation', 'sandi_pin', 'sandi_kode']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->expectsJson(),
        );
    })->create();
