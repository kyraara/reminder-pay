<?php

namespace App\Http\Controllers;

use App\Support\Cerita;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class CeritaController extends Controller
{
    public function __invoke(Request $request)
    {
        $cerita = Cerita::data($request->user(), Cerita::senin(CarbonImmutable::now()));

        return Cerita::kosong($cerita)
            ? redirect('/')->with('ok', 'Ceritanya belum ada. Tunggu satu minggu dulu ya.')
            : view('cerita', $cerita);
    }
}
