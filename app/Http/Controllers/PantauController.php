<?php

namespace App\Http\Controllers;

use App\Console\Commands\KirimPengingat;
use App\Models\Meal;
use App\Models\User;
use App\Support\Angka;
use App\Support\Cerita;
use App\Support\Harian;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PantauController extends Controller
{
    public function index(Request $request)
    {
        $member = $request->user()->partner;
        $profile = $member->profile;
        $now = CarbonImmutable::now();
        $today = $now->toDateString();
        $data = ProgresController::data($member);

        // Yang tidak dibagikan tidak ikut dikirim ke halaman, bukan sekadar disembunyikan.
        if (! $profile->share_weight) {
            $data = array_merge($data, ['berat' => [], 'target' => null, 'terlaluCepat' => false]);
        }
        $items = Harian::items($member, $now);
        $makanan = Meal::untuk($request->user())->where('date', $today)->orderBy('id')->get();

        return view('pantau', $data + [
            'member' => $member,
            'istirahat' => $istirahat = $member->dayLog($today)->rest,
            'aku' => $request->user()->dayLog($today),
            'cerita' => ! Cerita::kosong(Cerita::data($request->user(), Cerita::senin($now))),
            'profile' => $profile,
            'items' => $items,
            'air' => $member->dayLog($today)->water_ml,
            'ingatkan' => $istirahat ? [] : self::ingatkan($member, $items, $now),
            // Foto bisa dibagikan satu per satu walau catatan makannya tertutup.
            'makanan' => $profile->share_meals || $makanan->isNotEmpty() ? $makanan : null,
            'foto' => Meal::untuk($request->user())->whereNotNull('photo')->where('date', '>=', $now->subDay()->toDateString())->latest('id')->first(),
            'log' => $profile->share_mood ? $member->dayLog($today) : null,
            'mesinMati' => app()->isProduction() && KirimPengingat::mati(),
            'adaPerangkat' => $member->pushSubscriptions()->exists(),
        ]);
    }

    /**
     * Yang jamnya sudah lewat tapi belum beres, paling banyak tiga.
     *
     * @return array<array{0: string, 1: string, 2: string}> judul, keterangan, soal
     */
    private static function ingatkan(User $member, Collection $items, CarbonImmutable $now): array
    {
        $hasil = $items->filter(fn ($i) => ! $i->done && $i->time <= $now->format('H:i'))->reverse()->take(2)
            ->map(fn ($i) => [$i->title, 'Jam '.Angka::jam($i->time).', belum dicentang', match (true) {
                isset(CatatController::SLOT[$i->kind]) => 'makan',
                $i->kind === 'olahraga' => 'olahraga',
                default => 'semangat',
            }])->values()->all();

        if (KirimPengingat::perluDikirim('air_kurang', $member, $now)) {
            $air = $member->dayLog($now->toDateString())->water_ml;
            array_unshift($hasil, ['Minum', 'Baru '.Angka::kg($air / 250).' dari '.ceil($member->profile->water_target_ml / 250).' gelas', 'minum']);
        }

        return $hasil;
    }
}
