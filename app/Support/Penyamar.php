<?php

namespace App\Support;

/**
 * Penjaga data pribadi sebelum teks dikirim ke AI.
 *
 * Isi yang dikirim lewat paket gratis Gemini bisa dibaca peninjau dan dipakai Google
 * untuk melatih model, jadi nama, angka tubuh, dan kondisi kesehatan tidak boleh ikut.
 */
class Penyamar
{
    private const KESEHATAN = [
        'hamil', 'menyusui', 'diabetes', 'gula darah', 'insulin', 'hipertensi', 'darah tinggi', 'tekanan darah',
        'maag', 'gerd', 'asam lambung', 'kolesterol', 'asam urat', 'sakit jantung', 'penyakit', 'ginjal', 'tiroid',
        'kanker', 'autoimun', 'pcos', 'haid', 'menstruasi', 'obat', 'pil', 'suntik', 'pencahar', 'laksatif',
        'muntah', 'anoreksia', 'bulimia', 'gangguan makan', 'depresi', 'pingsan', 'diagnosa', 'diagnosis',
    ];

    public static function soalKesehatan(string $text): bool
    {
        return preg_match('/\b(?:'.implode('|', self::KESEHATAN).')(?:nya|ku|mu)?\b/iu', $text) === 1;
    }

    /** @param array<string> $names */
    public static function bersihkan(string $text, array $names): string
    {
        foreach ($names as $name) {
            $kata = array_filter([$name, ...preg_split('/\s+/', $name)], fn ($n) => mb_strlen($n) > 2);
            foreach ($kata as $n) {
                $text = preg_replace('/\b'.preg_quote($n, '/').'\b/iu', '', $text);
            }
        }
        $text = preg_replace('/\S+@\S+\.\S+/u', '', $text);
        $text = preg_replace('/\d+(?:[.,]\d+)?\s*(?:kg|kilo(?:gram)?|cm)\b/iu', '', $text);
        $text = preg_replace('/(?:\+?\d[\s-]?){9,}/u', '', $text);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
