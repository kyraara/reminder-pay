<?php

namespace App\Http\Controllers;

use App\Services\JamWeker;
use App\Support\Kabar;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class KabarController extends Controller
{
    public function __invoke(Request $request, JamWeker $weker)
    {
        $user = $request->user();
        $now = CarbonImmutable::now();
        // Alarm yang jamnya tiba langsung dibunyikan di sini, tidak menunggu cron yang datangnya semenit sekali.
        if (! $user->isCoach() && $tiba = $weker->jatuhTempo($user, $now)) {
            defer(fn () => $weker->kabari($user, $tiba, $now));
        }

        return response()->json(Kabar::untuk($user, $now, terkunci: PinController::terkunci($request)))->header('Cache-Control', 'no-store');
    }
}
