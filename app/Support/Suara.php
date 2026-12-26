<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Pesan suara. Disimpan di folder tertutup, sama seperti foto. */
class Suara
{
    public const MAKSIMAL_DETIK = 60;

    /** Isi berkas yang diterima, dan ekstensi untuk menyimpannya. Rekaman WebM dan MP4 tanpa gambar tetap terbaca sebagai video. */
    public const JENIS = [
        'audio/mp4' => 'm4a', 'video/mp4' => 'm4a', 'audio/x-m4a' => 'm4a', 'video/quicktime' => 'm4a',
        'audio/webm' => 'webm', 'video/webm' => 'webm', 'audio/ogg' => 'ogg', 'application/ogg' => 'ogg',
    ];

    public const TIPE = ['m4a' => 'audio/mp4', 'webm' => 'audio/webm', 'ogg' => 'audio/ogg'];

    public static function simpan(UploadedFile $file): string
    {
        return $file->storeAs('suara', Str::random(40).'.'.self::JENIS[$file->getMimeType()]);
    }
}
