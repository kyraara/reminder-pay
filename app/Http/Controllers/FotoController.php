<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use App\Services\Push;
use App\Support\Foto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class FotoController extends Controller
{
    public function index(Request $request)
    {
        $foto = Meal::untuk($request->user())->whereNotNull('photo')->orderByDesc('date')->orderByDesc('id')->simplePaginate(24);

        return view('foto', ['foto' => $foto, 'member' => $request->user()->member()]);
    }

    public function lihat(Request $request, int $meal, string $ukuran)
    {
        $meal = Meal::untuk($request->user())->whereNotNull('photo')->findOrFail($meal);
        $berkas = Foto::berkas($meal->photo, $ukuran);
        abort_unless(Storage::exists($berkas), 404);

        // Boleh disimpan browser, tapi izinnya selalu ditanyakan lagi. Jadi foto yang batal dibagikan langsung tertutup.
        $respons = response()->file(Storage::path($berkas), ['Content-Type' => 'image/jpeg']);
        $respons->setPrivate(); // bawaannya "public"
        $respons->headers->addCacheControlDirective('no-cache');
        $respons->setEtag(md5($berkas));
        $respons->isNotModified($request);

        return $respons;
    }

    public function bagikan(Request $request, int $meal)
    {
        $data = $request->validate(['bagikan' => 'required|boolean']);
        $request->user()->meals()->whereNotNull('photo')->findOrFail($meal)->update(['shared' => (bool) $data['bagikan']]);

        return response()->json(['ok' => true]);
    }

    public function hati(Request $request, int $meal)
    {
        $data = $request->validate(['suka' => 'required|boolean']);
        $coach = $request->user();
        $meal = Meal::untuk($coach)->whereNotNull('photo')->findOrFail($meal);
        $meal->update(['hearted_at' => $data['suka'] ? now() : null]);

        // Satu foto satu kabar, walau hatinya dinyalakan dan dimatikan berkali-kali.
        if ($data['suka'] && Cache::add("hati:{$meal->id}", true, now()->addWeek())) {
            $isi = 'Buat foto '.mb_strtolower($meal->waktuMakan()).' kamu.';
            defer(fn () => app(Push::class)->kirim($coach->partner, "{$coach->name} kasih hati", $isi, '/foto'));
        }

        return response()->json(['ok' => true]);
    }
}
