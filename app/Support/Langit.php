<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Latar langit yang ikut jam, dan letak jadwal di atasnya. */
class Langit
{
    /** Warna paling atas tiap fase, dipakai juga untuk bilah status HP. */
    public const WARNA = ['pagi' => '#bfe3f6', 'siang' => '#8ecdf0', 'sore' => '#f79f71', 'malam' => '#15204d'];

    private const TERBENAM = 18.5;

    public static function fase(?CarbonInterface $jam = null): string
    {
        $h = ($jam ?? now())->hour;

        return match (true) {
            $h < 4 => 'malam',
            $h < 11 => 'pagi',
            $h < 15 => 'siang',
            $h < 18 => 'sore',
            default => 'malam',
        };
    }

    /** Benar hanya di kunjungan pertama tiap fase, supaya matahari terbit sekali saja dan tidak di setiap halaman. */
    public static function baruBerganti(string $fase): bool
    {
        if (session('langit') === $fase) {
            return false;
        }
        session(['langit' => $fase]);

        return true;
    }

    /**
     * Titik jadwal di jalur matahari, dari pagi (kiri) sampai malam (kanan).
     *
     * @return array{titik: array<array{0: float, 1: float}>, surya: array{0: float, 1: float}}
     */
    public static function busur(Collection $items, CarbonInterface $now): array
    {
        $jam = fn (string $t) => (int) substr($t, 0, 2) + (int) substr($t, 3, 2) / 60;
        $n = $items->count();
        $celah = $n > 1 ? min(.062, .94 / ($n - 1)) : .062;
        $malam = $items->filter(fn ($i) => $jam($i->time) > self::TERBENAM)->count();
        $batas = $malam ? 1 - min(.35, .03 + $celah * $malam) : .97;
        $letak = fn (float $j) => $j <= self::TERBENAM
            ? min($batas, max(.03, $batas * ($j - 5) / (self::TERBENAM - 5)))
            : $batas + (.97 - $batas) * ($j - self::TERBENAM) / (24 - self::TERBENAM);

        $p = $items->map(fn ($i) => $letak($jam($i->time)))->values()->all();
        // Jadwal yang jamnya berdekatan digeser supaya titiknya tidak bertumpuk.
        for ($i = 1; $i < $n; $i++) {
            $p[$i] = max($p[$i], $p[$i - 1] + $celah);
        }
        for ($i = $n - 1, $maks = .97; $i >= 0; $i--) {
            $p[$i] = min($p[$i], $maks);
            $maks = $p[$i] - $celah;
        }
        $titik = fn (float $p) => [round(195 - 165 * cos(M_PI * $p), 1), round(330 - 190 * sin(M_PI * $p), 1)];

        return ['titik' => array_map($titik, $p), 'surya' => $titik($letak($now->hour + $now->minute / 60))];
    }

    /** @return array<array{0: float, 1: float}> satu bintang untuk satu jadwal */
    public static function bintang(int $n): array
    {
        $tinggi = [236, 172, 226, 156, 246, 190, 134, 214, 164, 250, 142, 204];
        $jarak = $n > 1 ? min(52, 196 / ($n - 1)) : 0;

        return array_map(fn ($i) => [round(42 + $i * $jarak, 1), $tinggi[$i % 12]], $n ? range(0, $n - 1) : []);
    }
}
