<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\NullSessionHandler;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sesinya cuma dibaca, tidak disimpan lagi. Untuk permintaan yang jalan di belakang halaman, supaya tidak
 * menimpa sesi milik halaman yang dibuka bersamaan, dan tidak ikut memperpanjang waktu kunci PIN.
 */
class SesiBaca
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->session()->setHandler(new NullSessionHandler);

        return $next($request);
    }
}
