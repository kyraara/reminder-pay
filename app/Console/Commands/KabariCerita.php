<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Push;
use App\Support\Cerita;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class KabariCerita extends Command
{
    protected $signature = 'cerita:kabari';

    protected $description = 'Kabari Pay Pay kalau cerita minggu ini sudah jadi';

    public function handle(Push $push): int
    {
        $member = User::firstWhere('role', 'member');
        if ($member && ! Cerita::kosong($cerita = Cerita::data($member, Cerita::senin(CarbonImmutable::now())))) {
            $push->kirim($member, 'Cerita minggumu sudah jadi', "{$cerita['beres']} jadwal beres dan {$cerita['gelas']} gelas air. Lihat, yuk.", '/cerita');
        }

        return self::SUCCESS;
    }
}
