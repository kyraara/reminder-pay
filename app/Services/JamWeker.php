<?php

namespace App\Services;

use App\Console\Commands\KirimPengingat;
use App\Http\Controllers\CatatController;
use App\Models\Alarm;
use App\Models\Check;
use App\Models\MenuPlan;
use App\Models\ScheduleItem;
use App\Models\User;
use App\Support\Angka;
use App\Support\Harian;
use App\Support\Menu;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/** Alarm milik Pay Pay: jadwal yang diberi alarm, dan minum yang ketinggalan. */
class JamWeker
{
    /** Notifikasi yang telat sampai lebih dari ini dibuang saja oleh server notifikasi. */
    private const BERLAKU_DETIK = 540;

    private const JAM_MINUM = ['10:00', '14:30', '17:30', '20:00'];

    public function __construct(private Push $push) {}

    public function bunyikan(User $member, CarbonImmutable $now): int
    {
        return $this->kabari($member, $this->jatuhTempo($member, $now), $now)
            + ($member->dayLog($now->toDateString())->rest ? 0 : $this->ingatkanMinum($member, $now));
    }

    /**
     * Alarm yang jamnya tiba sekarang. Tiap bunyi cuma diambil satu kali, jadi cron dan aplikasi yang lagi
     * terbuka boleh bertanya bersamaan.
     *
     * @return array<array{0: Alarm, 1: ScheduleItem}>
     */
    public function jatuhTempo(User $member, CarbonImmutable $now): array
    {
        $today = $now->toDateString();
        if ($member->dayLog($today)->rest) {
            return [];
        }
        $awal = self::palingAwal($now);
        $lagi = $now->startOfMinute()->addMinutes(Alarm::JEDA_MENIT);
        $items = Harian::items($member, $now)->where('alarm', true);
        $alarms = self::alarmHari($items, $today);
        $tiba = [];

        foreach ($items as $item) {
            $alarm = $alarms[$item->id] ?? null;
            if ($item->done) {
                $alarm?->next_at && $alarm->update(['next_at' => null]);

                continue;
            }
            if (! $alarm) {
                if ($item->time > $now->format('H:i') || $item->time < $awal->format('H:i')) {
                    continue;
                }
                $alarm = Alarm::firstOrCreate(['schedule_item_id' => $item->id, 'date' => $today], ['rings' => 1, 'next_at' => $lagi]);
                if (! $alarm->wasRecentlyCreated) {
                    continue; // proses lain sudah mengirimnya
                }
            } else {
                if (! $alarm->next_at || $alarm->next_at > $now) {
                    continue;
                }
                $ke = $alarm->rings + 1;
                $basi = $alarm->next_at < $awal; // servernya sempat mati, jangan membunyikan alarm yang sudah basi
                $klaim = Alarm::whereKey($alarm->id)->where('rings', $alarm->rings)->whereNotNull('next_at')->toBase()
                    ->update(['rings' => $ke, 'next_at' => $ke < Alarm::MAKSIMAL ? $lagi : null, 'updated_at' => $basi ? $alarm->updated_at : $now]);
                if (! $klaim || $basi) {
                    continue;
                }
                $alarm->refresh();
            }
            $tiba[] = [$alarm, $item];
        }

        return $tiba;
    }

    /** @param array<array{0: Alarm, 1: ScheduleItem}> $tiba */
    public function kabari(User $member, array $tiba, CarbonImmutable $now): int
    {
        foreach ($tiba as [$alarm, $item]) {
            [$judul, $isi] = self::kalimat($alarm, $item, $member, $now);
            $this->push->kirim($member, $judul, $isi, "/?alarm={$alarm->id}", [
                'tag' => "alarm-{$item->id}", 'alarm' => true, 'aksi' => self::aksi($alarm, $item), 'ttl' => self::BERLAKU_DETIK,
            ]);
        }

        return count($tiba);
    }

    /** Alarm yang lagi berbunyi, atau yang dibuka dari notifikasinya. */
    public static function sekarang(User $member, CarbonImmutable $now, int $id = 0): ?array
    {
        $today = $now->toDateString();
        $alarm = Alarm::with('item')->where('date', $today)
            ->whereIn('schedule_item_id', $member->scheduleItems()->select('id'))
            ->when($id, fn ($q) => $q->whereKey($id), fn ($q) => $q->where('updated_at', '>', $now->subMinutes(Alarm::JEDA_MENIT)))
            ->latest('updated_at')->first();
        if (! $alarm?->item || Cache::has("tunda:{$alarm->id}:{$alarm->rings}") || $member->dayLog($today)->rest
            || Check::where(['schedule_item_id' => $alarm->schedule_item_id, 'date' => $today])->exists()) {
            return null;
        }

        return self::muatan($alarm, $alarm->item, $member, $now) + ['umur' => (int) $alarm->updated_at->diffInSeconds($now), 'aksi' => self::aksi($alarm, $alarm->item)];
    }

    /** Alarm berikutnya hari ini. Halaman menyimpannya dulu, jadi bunyinya tepat waktu walau sinyalnya putus. */
    public static function berikut(User $member, CarbonImmutable $now): ?array
    {
        $today = $now->toDateString();
        if ($member->dayLog($today)->rest) {
            return null;
        }
        $items = Harian::items($member, $now)->where('alarm', true)->where('done', false);
        $alarms = self::alarmHari($items, $today);
        [$pada, $alarm, $item] = $items->map(fn ($i) => [
            isset($alarms[$i->id]) ? $alarms[$i->id]->next_at : $now->setTimeFromTimeString($i->time), $alarms[$i->id] ?? null, $i,
        ])->filter(fn ($c) => $c[0] && $c[0] >= self::palingAwal($now))->sortBy(fn ($c) => $c[0]->timestamp)->first() ?? [null, null, null];
        if (! $pada) {
            return null;
        }
        $nanti = new Alarm(['rings' => ($alarm->rings ?? 0) + 1]);

        return self::muatan($nanti, $item, $member, $now)
            + ['dalam' => max(0, $pada->timestamp - $now->timestamp), 'umur' => 0, 'aksi' => array_map(fn ($a) => ['title' => $a['title']], self::aksi($nanti->forceFill(['id' => 0]), $item))];
    }

    private static function muatan(Alarm $alarm, ScheduleItem $item, User $member, CarbonImmutable $now): array
    {
        [$judul, $isi] = self::kalimat($alarm, $item, $member, $now);

        return ['kunci' => "{$item->id}-{$alarm->rings}", 'item' => $item->id, 'jenis' => $item->kind, 'jam' => Angka::jam($item->time), 'judul' => $judul, 'isi' => $isi];
    }

    private static function palingAwal(CarbonImmutable $now): CarbonImmutable
    {
        return max($now->subMinutes(KirimPengingat::TELAT_MAKSIMAL_MENIT), $now->startOfDay());
    }

    private static function alarmHari(Collection $items, string $tanggal): Collection
    {
        return Alarm::whereIn('schedule_item_id', $items->pluck('id'))->where('date', $tanggal)->get()->keyBy('schedule_item_id');
    }

    private static function kataSudah(ScheduleItem $item): string
    {
        return match (true) {
            isset(CatatController::SLOT[$item->kind]) => 'Sudah makan',
            $item->kind === 'olahraga' => 'Sudah gerak',
            default => 'Sudah',
        };
    }

    /** @return array{0: string, 1: string} judul dan isi, tanpa menyalahkan */
    public static function kalimat(Alarm $alarm, ScheduleItem $item, User $member, CarbonImmutable $now): array
    {
        $judul = Str::lcfirst($item->title);

        return match (true) {
            $alarm->rings >= Alarm::MAKSIMAL => ["Pengingat terakhir: $judul", 'Setelah ini aku diam. Kalau belum sempat, nggak masalah.'],
            $alarm->rings === 2 => ["{$item->title}, yuk", isset(CatatController::SLOT[$item->kind]) ? 'Belum kamu tandai. Sedikit juga nggak apa-apa.' : 'Belum kamu tandai. Sebentar juga dihitung.'],
            default => ["Waktunya $judul", self::isiPertama($item, $member, $now)],
        };
    }

    private static function isiPertama(ScheduleItem $item, User $member, CarbonImmutable $now): string
    {
        if (isset(CatatController::SLOT[$item->kind])) {
            $rencana = $member->menuPlans()->where('date', $now->toDateString())->where('slot', $item->kind)->first();
            if ($rencana instanceof MenuPlan) {
                return $rencana->name.'. '.Str::limit(ucfirst(implode(', ', $rencana->ingredients)), 90);
            }
            $ide = Menu::harian($item->kind, $member->profile?->avoid_foods, $now->dayOfYear);

            return $ide ? "Belum ada ide? Coba {$ide['nama']}." : 'Jangan lupa sayur dan proteinnya.';
        }

        return $item->kind === 'olahraga' ? 'Pelan juga boleh. Sepuluh menit tetap dihitung.' : 'Tandai kalau sudah, ya.';
    }

    /** Tombol di notifikasi. Tautannya bertanda tangan, jadi jalan tanpa membuka aplikasi. */
    public static function aksi(Alarm $alarm, ScheduleItem $item): array
    {
        $tautan = fn (string $aksi) => URL::temporarySignedRoute('alarm.jawab', now()->addHours(3), ['alarm' => $alarm->id, 'aksi' => $aksi], false);

        return array_values(array_filter([
            ['action' => 'sudah', 'title' => self::kataSudah($item), 'url' => $tautan('sudah')],
            $alarm->masihBunyi() ? ['action' => 'tunda', 'title' => 'Tunda '.Alarm::JEDA_MENIT.' menit', 'url' => $tautan('tunda')] : null,
        ]));
    }

    /** Tombol "Tambah 1 gelas". Tiap notifikasi cuma bisa dipakai sekali. */
    public static function aksiGelas(User $member): array
    {
        return [['action' => 'gelas', 'title' => 'Tambah 1 gelas', 'url' => URL::temporarySignedRoute('gelas', now()->addHours(4), ['user' => $member->id, 'sekali' => Str::random(12)], false)]];
    }

    private function ingatkanMinum(User $member, CarbonImmutable $now): int
    {
        if (! $member->profile?->water_alarm) {
            return 0;
        }
        $jam = collect(self::JAM_MINUM)->last(fn ($j) => $j <= $now->format('H:i') && $j >= $now->subMinutes(5)->format('H:i'));
        if (! $jam || ! KirimPengingat::perluDikirim('air_kurang', $member, $now) || ! Cache::add("minum:{$member->id}:{$now->toDateString()}:$jam", true, 86400)) {
            return 0;
        }
        $gelas = Angka::kg($member->dayLog($now->toDateString())->water_ml / 250);
        $this->push->kirim($member, 'Minum segelas dulu, yuk', ($gelas === '0' ? 'Hari ini belum ada catatan minum' : "Baru $gelas dari ".ceil($member->profile->water_target_ml / 250).' gelas').'.', '/', [
            'tag' => 'minum', 'aksi' => self::aksiGelas($member), 'ttl' => 3600,
        ]);

        return 1;
    }
}
