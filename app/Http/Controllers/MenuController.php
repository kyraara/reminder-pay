<?php

namespace App\Http\Controllers;

use App\Services\Asisten;
use App\Services\Gemini;
use App\Services\GeminiException;
use App\Support\Angka;
use App\Support\Menu;
use App\Support\Penyamar;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class MenuController extends Controller
{
    private const JAM_BIASA = ['sarapan' => '07:00', 'makan_siang' => '12:30', 'camilan' => '16:00', 'makan_malam' => '19:00'];

    public function index(Request $request, Gemini $gemini)
    {
        $rencana = $request->user()->menuPlans()->whereBetween('date', [today()->toDateString(), today()->addDays(7)->toDateString()])->orderBy('date')->get();

        return view('menu', ['profile' => $request->user()->profile, 'kunciAda' => $gemini->siap(), 'rencana' => $rencana]);
    }

    public function ide(Request $request, Gemini $gemini, Asisten $asisten)
    {
        $data = $request->validate([
            'slot' => 'required|in:'.implode(',', array_keys(CatatController::SLOT)),
            'punya' => 'nullable|string|max:150',
            'seminggu' => 'boolean',
        ]);
        $banyak = $request->boolean('seminggu') ? 7 : 3;
        $user = $request->user();
        $profile = $user->profile;
        $catatan = null;

        if ($profile->mayUseAi() && $gemini->siap()) {
            try {
                if (Penyamar::soalKesehatan($data['punya'] ?? '')) {
                    throw new GeminiException('Kolom bahan sepertinya berisi soal kesehatan, jadi tidak saya kirim ke AI.');
                }
                self::pakaiKuota($user->id);
                $menu = $asisten->menu($data['slot'], self::tanpaKesehatan($profile->favorites), self::tanpaKesehatan($profile->avoid_foods), $data['punya'] ?? null, self::nama($user), $banyak);
                if ($menu !== []) {
                    // Kalau AI memberi kurang dari seminggu, sisanya diisi menu simpanan.
                    if ($banyak === 7) {
                        $menu = self::genapkan($menu, Menu::simpanan($data['slot'], $profile->avoid_foods, 7));
                    }

                    return response()->json(['menu' => $menu, 'dariAi' => true, 'catatan' => null]);
                }
                $catatan = 'Ide dari AI belum cocok buat programmu, jadi ini menu simpanan.';
            } catch (GeminiException $e) {
                $catatan = $e->getMessage().' Ini menu simpanan dulu.';
            }
        }

        $menu = Menu::simpanan($data['slot'], $profile->avoid_foods, $banyak);

        return response()->json(['menu' => $banyak === 7 ? self::genapkan($menu, $menu) : $menu, 'dariAi' => false, 'catatan' => $catatan]);
    }

    private static function genapkan(array $menu, array $cadangan): array
    {
        for ($i = 0; $cadangan && count($menu) < 7; $i++) {
            $menu[] = $cadangan[$i % count($cadangan)];
        }

        return array_slice($menu, 0, 7);
    }

    /** Pasang ide menu ke jadwal. Tanpa tanggal: hari ini, atau besok kalau jamnya sudah lewat. */
    public function pakai(Request $request)
    {
        $data = $request->validate([
            'slot' => 'required|in:'.implode(',', array_keys(CatatController::SLOT)),
            'menu' => 'required|array|min:1|max:7',
            'menu.*.nama' => 'required|string|max:200',
            'menu.*.bahan' => 'required|array|min:1|max:20',
            'menu.*.bahan.*' => 'required|string|max:200',
            'menu.*.cara' => 'required|string|max:2000',
        ]);
        $user = $request->user();
        $slot = $data['slot'];
        $nama = mb_strtolower(CatatController::SLOT[$slot]);
        $item = $user->scheduleItems()->where('kind', $slot)->orderBy('time')->first()
            ?? $user->scheduleItems()->create(['kind' => $slot, 'title' => CatatController::SLOT[$slot], 'time' => self::JAM_BIASA[$slot], 'days' => [1, 2, 3, 4, 5, 6, 7], 'alarm' => true]);

        // Mulai dari hari terdekat yang jadwalnya memang ada.
        $hari = CarbonImmutable::today();
        if ($item->time < now()->subHour()->format('H:i') && now()->hour > 0) {
            $hari = $hari->addDay();
        }
        $pertama = null;
        foreach ($data['menu'] as $m) {
            while (! in_array($hari->dayOfWeekIso, $item->days)) {
                $hari = $hari->addDay();
            }
            $pertama ??= $hari;
            $user->menuPlans()->updateOrCreate(['date' => $hari->toDateString(), 'slot' => $slot], ['name' => Str::limit($m['nama'], 77), 'ingredients' => array_values($m['bahan']), 'steps' => Str::limit($m['cara'], 497)]);
            $hari = $hari->addDay();
        }
        $kapan = $pertama->isToday() ? 'hari ini' : ($pertama->isTomorrow() ? 'besok' : $pertama->translatedFormat('l'));

        return response()->json(['teks' => count($data['menu']) > 1
            ? 'Menu '.$nama.' masuk jadwal mulai '.$kapan.'.'
            : "Masuk ke $nama $kapan jam ".Angka::jam($item->time).($item->alarm ? ', alarmnya menyala.' : '.')]);
    }

    public function lepas(Request $request, int $rencana)
    {
        $request->user()->menuPlans()->findOrFail($rencana)->delete();

        return redirect()->route('menu')->with('ok', 'Menu dilepas dari jadwal.');
    }

    public function tanya(Request $request, Gemini $gemini, Asisten $asisten)
    {
        $data = $request->validate(['pertanyaan' => 'required|string|min:5|max:300']);
        $user = $request->user();
        abort_unless($user->profile->mayUseAi() && $gemini->siap(), 403);

        if (Penyamar::soalKesehatan($data['pertanyaan'])) {
            return response()->json([
                'jawaban' => 'Pertanyaan ini menyangkut kondisi kesehatan, jadi tidak saya kirim ke AI. Lebih aman tanyakan ke dokter, puskesmas, atau ahli gizi.',
                'dariAi' => false,
            ]);
        }

        try {
            self::pakaiKuota($user->id);

            return response()->json(['jawaban' => $asisten->tanya($data['pertanyaan'], self::nama($user)), 'dariAi' => true]);
        } catch (GeminiException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }

    public static function pakaiKuota(int $userId): void
    {
        $kunci = 'ai:'.$userId.':'.today()->toDateString();
        if (RateLimiter::tooManyAttempts($kunci, config('langit.gemini.batas_harian'))) {
            throw new GeminiException('Jatah AI hari ini sudah habis. Besok bisa dipakai lagi.');
        }
        RateLimiter::hit($kunci, 86400);
    }

    /** Buang bagian yang menyebut kondisi kesehatan, misalnya "santan (maag)". */
    private static function tanpaKesehatan(?string $text): ?string
    {
        return collect(preg_split('/[,;()\n]+/', $text ?? ''))
            ->map(fn ($t) => trim($t))
            ->reject(fn ($t) => $t === '' || Penyamar::soalKesehatan($t))
            ->implode(', ') ?: null;
    }

    /** @return array<string> */
    private static function nama($user): array
    {
        return array_filter([$user->name, $user->username, $user->partner?->name, $user->partner?->username]);
    }
}
