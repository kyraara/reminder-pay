<?php

namespace App\Console\Commands;

use App\Models\Meal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BersihkanFoto extends Command
{
    protected $signature = 'langit:bersihkan-foto';

    protected $description = 'Hapus berkas foto yang catatannya sudah tidak ada';

    public function handle(): int
    {
        $dipakai = Meal::whereNotNull('photo')->pluck('photo')->flip();
        $sisa = collect(Storage::allFiles('foto'))
            ->reject(fn ($f) => $dipakai->has(preg_replace('/-(besar|kecil)\.jpg$/', '', $f)))
            // Foto yang baru saja diunggah mungkin catatannya belum selesai disimpan.
            ->filter(fn ($f) => $dipakai->isEmpty() || Storage::lastModified($f) < now()->subHour()->timestamp);
        Storage::delete($sisa->all());
        $this->info($sisa->count().' berkas foto dihapus.');

        return self::SUCCESS;
    }
}
