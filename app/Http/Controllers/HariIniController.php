<?php

namespace App\Http\Controllers;

use App\Models\Alarm;
use App\Models\Check;
use App\Models\Message;
use App\Models\ScheduleItem;
use App\Models\User;
use App\Services\JamWeker;
use App\Support\Angka;
use App\Support\Harian;
use App\Support\Langit;
use App\Support\Menu;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class HariIniController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->isCoach()) {
            return redirect()->route('pantau');
        }
        if (! $user->profile?->onboarded_at) {
            return redirect()->route('kenalan');
        }

        $now = CarbonImmutable::now();
        $items = Harian::items($user, $now);

        return view('hari-ini', self::atas($user, $items, $now) + [
            'items' => $items,
            'log' => $user->dayLog($now->toDateString()),
            'rencana' => $user->menuPlans()->where('date', $now->toDateString())->pluck('name', 'slot'),
            'alarm' => self::alarm($request, $user, $now),
            'teman' => $user->partner?->dayLog($now->toDateString()),
            'targetAir' => $user->profile->water_target_ml,
            'foto' => $user->meals()->where('date', $now->toDateString())->whereNotNull('photo')->orderByDesc('id')->get(),
            'makanan' => $user->meals()->where('date', $now->toDateString())->where('description', '!=', '')->orderBy('id')->pluck('description', 'slot'),
            'pesan' => Message::with('from')->where('to_id', $user->id)->whereNull('read_at')->latest('id')->first(),
            'sapaan' => $now->hour < 4 ? 'Belum tidur' : ucfirst(Langit::fase($now)),
        ]);
    }

    /** Alarm yang dibuka dari notifikasi, atau yang baru saja berbunyi. */
    private static function alarm(Request $request, User $user, CarbonImmutable $now): ?array
    {
        $alarm = Alarm::with('item')->where('date', $now->toDateString())
            ->whereIn('schedule_item_id', $user->scheduleItems()->select('id'))
            ->when($request->integer('alarm'), fn ($q, $id) => $q->whereKey($id), fn ($q) => $q->whereNotNull('next_at')->where('next_at', '>', $now->addMinutes(Alarm::JEDA_MENIT - 2)))
            ->latest('updated_at')->first();
        if (! $alarm?->item || Cache::has("tunda:{$alarm->id}:{$alarm->rings}") || Check::where(['schedule_item_id' => $alarm->schedule_item_id, 'date' => $alarm->date])->exists()) {
            return null;
        }
        [$judul, $isi] = JamWeker::kalimat($alarm, $alarm->item, $user, $now);

        return ['item' => $alarm->schedule_item_id, 'jenis' => $alarm->item->kind, 'jam' => Angka::jam($alarm->item->time), 'judul' => $judul, 'isi' => $isi, 'aksi' => JamWeker::aksi($alarm, $alarm->item)];
    }

    /** Istirahat mulai hari ini. Nol hari berarti lanjut lagi. */
    public function istirahat(Request $request)
    {
        $hari = (int) $request->validate(['hari' => 'required|integer|in:0,1,3,7'])['hari'];
        $user = $request->user();
        $user->dayLogs()->where('date', '>=', today()->toDateString())->update(['rest' => false]);
        for ($i = 0; $i < $hari; $i++) {
            $user->dayLog(today()->addDays($i)->toDateString())->fill(['rest' => true])->save();
        }

        return redirect()->route('hari-ini')->with('ok', match ($hari) {
            0 => 'Lanjut lagi. Pelan-pelan aja.',
            1 => 'Selamat istirahat. Alarmnya diam sampai besok.',
            default => 'Selamat istirahat. Alarmnya diam sampai '.today()->addDays($hari)->translatedFormat('l').'.',
        });
    }

    public function centang(Request $request, ScheduleItem $item)
    {
        $user = $request->user();
        abort_unless($item->user_id === $user->id, 404);
        $today = CarbonImmutable::now();
        abort_unless(in_array($today->dayOfWeekIso, $item->days), 422);

        $kunci = ['schedule_item_id' => $item->id, 'date' => $today->toDateString()];
        $request->boolean('done') ? Check::firstOrCreate($kunci) : Check::where($kunci)->delete();

        $items = Harian::items($user, $today);
        // Halaman yang dibuka sore tetap bertata letak sore, walau dicentangnya sudah malam.
        $fase = isset(Langit::WARNA[$request->input('fase')]) ? $request->input('fase') : Langit::fase($today);

        return response()->json(self::kemajuan($items) + ['atas' => view('partials.berikut', self::atas($user, $items, $today) + ['fase' => $fase])->render()]);
    }

    public function air(Request $request)
    {
        $data = $request->validate(['ml' => 'required|integer|between:-6000,6000|multiple_of:250']);
        $log = $request->user()->dayLog(today()->toDateString());
        $log->water_ml = min(6000, max(0, $log->water_ml + $data['ml']));
        $log->save();

        return response()->json(['ml' => $log->water_ml]);
    }

    /** Pendamping ikut jalan. */
    public function jalan(Request $request)
    {
        $data = $request->validate(['jalan' => 'required|boolean']);
        $request->user()->dayLog(today()->toDateString())->fill(['walked' => (bool) $data['jalan']])->save();

        return response()->json(['jalan' => (bool) $data['jalan']]);
    }

    /** @return array{done: int, total: int, kalimat: string} */
    public static function kemajuan($items): array
    {
        $done = $items->where('done', true)->count();
        $total = $items->count();

        return ['done' => $done, 'total' => $total, 'kalimat' => match (true) {
            $total === 0 => 'Hari ini bebas',
            $done === $total => 'Semua beres',
            default => "$done dari $total beres",
        }];
    }

    /** Isi bagian langit: jadwal berikutnya dan ajakan yang cocok. */
    private static function atas(User $user, Collection $items, CarbonImmutable $now): array
    {
        $k = self::kemajuan($items);
        if ($user->dayLog($now->toDateString())->rest) {
            return ['kemajuan' => $k, 'berikut' => [
                'judul' => 'Hari istirahat', 'waktu' => 'Alarm diam, harinya tidak dihitung bolong', 'ide' => 'Pulihkan tenaga dulu', 'ket' => 'Makan dan minum tetap bisa dicatat',
                'aksi' => null, 'item' => null, 'lain' => null, 'lama' => true, 'istirahat' => true,
            ]];
        }
        // Jadwal pertama yang belum selesai dan jamnya belum lewat lebih dari satu jam.
        $batas = max($now->subHour(), $now->startOfDay())->format('H:i');
        $item = $items->first(fn ($i) => ! $i->done && $i->time >= $batas);

        if (! $item) {
            [$judul, $waktu, $ide, $ket] = match (true) {
                $k['total'] === 0 => ['Hari bebas', 'Tidak ada jadwal hari ini', 'Istirahat dulu', 'Atau tambahkan jadwal baru'],
                $k['done'] === $k['total'] => ['Semua beres', 'Istirahat yang cukup ya', 'Jadwal hari ini selesai', 'Sampai ketemu besok'],
                default => [$k['kalimat'], 'Yang kelewat nggak apa-apa', 'Besok mulai lagi, pelan-pelan', 'Jadwal hari ini sudah lewat semua'],
            };
            $aksi = $k['total'] === 0 ? ['Atur jadwal', route('jadwal')] : ['Lihat progres', route('progres')];

            return ['kemajuan' => $k, 'berikut' => compact('judul', 'waktu', 'ide', 'ket', 'aksi') + ['item' => null, 'lain' => null, 'lama' => true]];
        }

        $selisih = (int) round($now->startOfMinute()->diffInMinutes($now->setTimeFromTimeString($item->time)));
        $makan = isset(CatatController::SLOT[$item->kind]);
        $rencana = $makan ? $user->menuPlans()->where('date', $now->toDateString())->where('slot', $item->kind)->first() : null;
        $menu = $makan && ! $rencana ? Menu::harian($item->kind, $user->profile?->avoid_foods, $now->dayOfYear) : null;
        [$ide, $ket, $aksi] = match (true) {
            $makan => [$rencana->name ?? $menu['nama'] ?? 'Makan yang kamu suka', $rencana ? 'Menu pilihanmu' : ($menu ? 'Ide dari menu simpanan' : 'Jangan lupa sayur dan protein'), ['Catat '.mb_strtolower(CatatController::SLOT[$item->kind]), route('catat', ['slot' => $item->kind]).'#makan']],
            $item->kind === 'timbang' => ['Timbang sebelum sarapan', 'Naik turun sedikit itu wajar', ['Catat berat', route('catat').'#berat']],
            $item->kind === 'olahraga' => ['Pelan juga boleh', 'Sepuluh menit tetap dihitung', null],
            default => ['Tandai kalau sudah', 'Sekali ketuk saja', null],
        };

        return ['kemajuan' => $k, 'berikut' => [
            'item' => $item,
            'judul' => $item->title,
            'waktu' => 'Jam '.Angka::jam($item->time).', '.self::sisa($selisih),
            'ide' => $ide,
            'ket' => $ket,
            'aksi' => $aksi,
            'lain' => $makan ? ['Ide lain', route('menu', ['slot' => $item->kind])] : null,
            'lama' => $selisih > 60,
        ]];
    }

    private static function sisa(int $menit): string
    {
        $lama = fn (int $m) => trim((intdiv($m, 60) ? intdiv($m, 60).' jam ' : '').($m % 60 ? ($m % 60).' menit' : ''));

        return match (true) {
            $menit > 0 => $lama($menit).' lagi',
            $menit > -5 => 'sekarang',
            default => 'lewat '.$lama(-$menit),
        };
    }
}
