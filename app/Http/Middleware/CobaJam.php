<?php

namespace App\Http\Middleware;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/** Hanya di laptop: tambahkan ?jam=20.15 di alamat untuk melihat tampilan di jam itu. */
class CobaJam
{
    public function handle(Request $request, Closure $next): Response
    {
        $jam = $request->query('jam');
        if (app()->isLocal() && $request->isMethod('GET') && is_string($jam) && preg_match('/^([01]?\d|2[0-3])[.:]([0-5]\d)$/', $jam, $m)) {
            $waktu = CarbonImmutable::now()->setTime((int) $m[1], (int) $m[2]);
            Carbon::setTestNow($waktu);
            CarbonImmutable::setTestNow($waktu);
        }

        return $next($request);
    }
}
