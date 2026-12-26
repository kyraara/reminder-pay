<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;
use Throwable;

class KunciNotifikasi extends Command
{
    protected $signature = 'langit:kunci-notifikasi';

    protected $description = 'Buat kunci notifikasi push dan simpan ke .env';

    public function handle(): int
    {
        if (filled(config('langit.vapid.public'))) {
            $this->warn('Kunci sudah ada. Kalau diganti, semua HP harus mengaktifkan notifikasi lagi, jadi tidak saya ubah.');

            return self::SUCCESS;
        }

        try {
            $keys = VAPID::createVapidKeys();
        } catch (Throwable) {
            $this->error('PHP tidak menemukan openssl.cnf. Di Windows, jalankan lewat jalankan.bat.');

            return self::FAILURE;
        }

        $path = $this->laravel->environmentFilePath();
        $env = file_get_contents($path);
        foreach (['VAPID_PUBLIC_KEY' => $keys['publicKey'], 'VAPID_PRIVATE_KEY' => $keys['privateKey']] as $name => $value) {
            $env = preg_match("/^$name=.*$/m", $env)
                ? preg_replace("/^$name=.*$/m", "$name=$value", $env)
                : rtrim($env)."\n$name=$value\n";
        }
        file_put_contents($path, $env);
        $this->info('Kunci notifikasi sudah disimpan di .env.');

        return self::SUCCESS;
    }
}
