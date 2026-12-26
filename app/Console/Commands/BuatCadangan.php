<?php

namespace App\Console\Commands;

use App\Support\Cadangan;
use Illuminate\Console\Command;

class BuatCadangan extends Command
{
    protected $signature = 'cadangan:buat';

    protected $description = 'Salin isi database ke storage/app/private/cadangan';

    public function handle(): int
    {
        $this->info('Tersimpan: '.Cadangan::buat());

        return self::SUCCESS;
    }
}
