<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GantiSandi extends Command
{
    protected $signature = 'langit:ganti-sandi {username}';

    protected $description = 'Ganti kata sandi kalau ada yang lupa';

    public function handle(): int
    {
        $user = User::where('username', $this->argument('username'))->first();
        if (! $user) {
            $this->error('Nama pengguna itu tidak ada.');

            return self::FAILURE;
        }
        $password = (string) $this->secret('Kata sandi baru (minimal 8 karakter)');
        if (mb_strlen($password) < 8) {
            $this->error('Kata sandi minimal 8 karakter.');

            return self::FAILURE;
        }
        $user->forceFill(['password' => $password, 'remember_token' => null])->save();
        $this->info('Kata sandi '.$user->name.' sudah diganti.');

        return self::SUCCESS;
    }
}
