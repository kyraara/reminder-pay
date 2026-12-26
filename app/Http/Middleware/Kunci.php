<?php

namespace App\Http\Middleware;

use App\Http\Controllers\PinController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Kunci
{
    public function handle(Request $request, Closure $next): Response
    {
        if (PinController::terkunci($request)) {
            // Gambar dan suara cukup ditolak. Mengalihkannya akan membuat halaman tujuan setelah PIN jadi salah.
            // Sec-Fetch-Dest tidak bisa dipakai, karena service worker mengubahnya.
            $halaman = str_contains((string) $request->header('Accept'), 'text/html');

            return $request->expectsJson() || ! $halaman
                ? response()->json(['message' => 'Aplikasinya terkunci.'], 423)
                : redirect()->guest(route('kunci'));
        }
        PinController::buka($request);

        return $next($request);
    }
}
