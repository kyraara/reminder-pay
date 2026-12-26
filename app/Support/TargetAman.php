<?php

namespace App\Support;

use App\Models\User;

/** Batas aman untuk target berat badan. */
class TargetAman
{
    public const IMT_MINIMAL = 18.5;

    public const KG_PER_MINGGU = 0.5;

    public static function beratMinimal(int $heightCm): float
    {
        return ceil(self::IMT_MINIMAL * ($heightCm / 100) ** 2 * 10) / 10;
    }

    /** Alasan target ini ditolak, atau null kalau aman. */
    public static function masalah(int $birthYear, ?int $heightCm, ?float $sekarang, ?float $target, bool $needsDoctor): ?string
    {
        if ($target === null) {
            return null;
        }
        if (now()->year - $birthYear <= 18) {
            return 'Target berat hanya untuk usia di atas 18 tahun. Kosongkan targetnya, kebiasaan sehatnya tetap bisa dicatat.';
        }
        if ($needsDoctor) {
            return 'Bicarakan dulu target berat dengan dokter. Untuk sekarang kosongkan targetnya.';
        }
        if ($heightCm === null || $sekarang === null) {
            return 'Isi tinggi dan berat sekarang dulu supaya targetnya bisa dicek aman atau tidak.';
        }
        $minimal = self::beratMinimal($heightCm);
        if ($target < $minimal) {
            return 'Untuk tinggi '.$heightCm.' cm, target paling rendah yang sehat sekitar '.Angka::kg($minimal).' kg.';
        }

        return null;
    }

    /** Perkiraan minggu sampai target dengan laju aman, atau null kalau tidak ada yang perlu diturunkan. */
    public static function perkiraanMinggu(?float $sekarang, ?float $target): ?int
    {
        return $sekarang === null || $target === null || $sekarang <= $target
            ? null
            : (int) ceil(($sekarang - $target) / self::KG_PER_MINGGU);
    }

    /** Berat turun lebih dari 1 kg per minggu, dihitung dari rata-rata dua minggu terakhir. */
    public static function terlaluCepat(User $member): bool
    {
        $rata = fn (int $dari, int $sampai) => $member->weights()
            ->where('date', '>', now()->subDays($dari)->toDateString())
            ->where('date', '<=', now()->subDays($sampai)->toDateString())
            ->avg('kg');
        $lalu = $rata(14, 7);
        $kini = $rata(7, 0);

        return $lalu !== null && $kini !== null && $lalu - $kini > 1;
    }
}
