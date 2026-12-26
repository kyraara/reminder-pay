<?php

namespace App\Console\Commands;

use App\Support\Cadangan;
use Illuminate\Console\Command;
use RuntimeException;

class PulihkanCadangan extends Command
{
    protected $signature = 'cadangan:pulihkan {berkas? : Kosongkan untuk memakai yang terbaru} {--force}';

    protected $description = 'Ganti isi database dengan isi cadangan';

    public function handle(): int
    {
        $daftar = Cadangan::daftar();
        $berkas = $this->argument('berkas') ? collect($daftar)->first(fn ($f) => basename($f) === basename($this->argument('berkas'))) : ($daftar[0] ?? null);
        if (! $berkas) {
            $this->error('Cadangannya tidak ketemu. Yang ada: '.(implode(', ', array_map(basename(...), $daftar)) ?: 'belum ada').'.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm('Semua data sekarang diganti dengan isi '.basename($berkas).'. Lanjut?')) {
            return self::FAILURE;
        }
        $sekarang = Cadangan::buat(); // jaga-jaga kalau salah pilih
        try {
            Cadangan::pulihkan($berkas);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info('Sudah dipulihkan. Data sebelumnya tersimpan di '.basename($sekarang).'.');

        return self::SUCCESS;
    }
}
