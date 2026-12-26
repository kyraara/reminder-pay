<?php

namespace App\Console\Commands;

use App\Models\Invite;
use App\Models\User;
use Illuminate\Console\Command;

class UndangPayPay extends Command
{
    protected $signature = 'undang:paypay {--kalau-kosong : Diam kalau sudah ada akun atau undangan yang masih berlaku}';

    protected $description = 'Buat tautan daftar untuk Pay Pay, sekali pakai dan berlaku 7 hari';

    public function handle(): int
    {
        if ($this->option('kalau-kosong') && (User::exists() || Invite::where('role', 'member')->whereNull('used_at')->where('expires_at', '>', now())->exists())) {
            return self::SUCCESS;
        }
        if (User::where('role', 'member')->exists()) {
            $this->warn(User::where('role', 'coach')->exists()
                ? 'Dua akunnya sudah lengkap, jadi pendaftaran tertutup.'
                : 'Pay Pay sudah punya akun. Undangan pendamping dibuat Pay Pay dari halaman Akun.');

            return self::FAILURE;
        }
        $this->info('Kirim tautan ini ke Pay Pay. Berlaku 7 hari dan hanya bisa dipakai sekali:');
        $this->line(Invite::buat('member', 7 * 24));

        return self::SUCCESS;
    }
}
