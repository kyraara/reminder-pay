<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Foto makan. Disimpan di folder tertutup dan hanya keluar lewat FotoController. */
class Foto
{
    /** Sisi terpanjang dan mutu JPEG. */
    public const UKURAN = ['besar' => [1440, 82], 'kecil' => [800, 76]];

    /** Gambar ulang dari pikselnya saja, jadi lokasi dan data kamera di dalam berkas asli tidak ikut tersimpan. */
    public static function simpan(UploadedFile $file, int $userId): string
    {
        $asli = @imagecreatefromstring($file->getContent());
        if (! $asli) {
            throw ValidationException::withMessages(['foto' => 'Foto ini belum bisa dibaca. Coba foto lain.']);
        }

        $nama = "foto/$userId/".Str::random(40);
        [$w, $h] = [imagesx($asli), imagesy($asli)];
        foreach (self::UKURAN as $ukuran => [$sisi, $mutu]) {
            $skala = min(1, $sisi / max($w, $h));
            [$lebar, $tinggi] = [max(1, (int) round($w * $skala)), max(1, (int) round($h * $skala))];
            $baru = imagecreatetruecolor($lebar, $tinggi);
            imagefill($baru, 0, 0, imagecolorallocate($baru, 255, 255, 255));
            imagecopyresampled($baru, $asli, 0, 0, 0, 0, $lebar, $tinggi, $w, $h);
            ob_start();
            imagejpeg($baru, null, $mutu);
            Storage::put(self::berkas($nama, $ukuran), ob_get_clean());
        }

        return $nama;
    }

    public static function berkas(string $nama, string $ukuran): string
    {
        return "$nama-$ukuran.jpg";
    }

    public static function hapus(string $nama): void
    {
        Storage::delete(array_map(fn ($u) => self::berkas($nama, $u), array_keys(self::UKURAN)));
    }
}
