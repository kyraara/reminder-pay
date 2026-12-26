<?php

namespace Database\Seeders;

use App\Http\Controllers\AuthController;
use App\Models\Check;
use App\Models\Message;
use App\Models\Reminder;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Data CONTOH untuk mencoba di laptop. Semua angkanya karangan.
 * Hapus dan mulai sungguhan dengan: php artisan migrate:fresh
 */
class DemoSeeder extends Seeder
{
    public const MEMBER = 'paypay';

    public const COACH = 'pendamping';

    public const SANDI = 'coba-pepaya';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('Data contoh hanya untuk laptop, bukan server online.');

            return;
        }
        if (User::exists()) {
            $this->command?->warn('Sudah ada akun, data contoh tidak ditambahkan.');

            return;
        }

        mt_srand(7);
        $member = User::create(['name' => 'Pay Pay', 'username' => self::MEMBER, 'password' => self::SANDI, 'role' => 'member']);
        $coach = User::create(['name' => 'Pendamping', 'username' => self::COACH, 'password' => self::SANDI, 'role' => 'coach', 'partner_id' => $member->id]);
        $member->update(['partner_id' => $coach->id]);
        $member->profile()->create([
            'birth_year' => 2000, 'height_cm' => 160, 'goal' => 'turun', 'target_weight' => 60, 'favorites' => 'Soto, tempe, pepaya',
            'avoid_foods' => 'Udang', 'share_weight' => true, 'share_meals' => true, 'ai_enabled' => true, 'onboarded_at' => now(),
        ]);

        AuthController::jadwalAwal($member);
        $today = CarbonImmutable::today();
        $mulai = $today->subWeeks(8);
        $member->scheduleItems()->update(['created_at' => $mulai]);
        $items = $member->scheduleItems()->get();

        for ($d = $mulai; $d < $today; $d = $d->addDay()) {
            foreach ($items as $item) {
                if (in_array($d->dayOfWeekIso, $item->days) && mt_rand(1, 100) <= 78) {
                    Check::create(['schedule_item_id' => $item->id, 'date' => $d->toDateString()]);
                }
            }
            $minggu = $mulai->diffInDays($d) / 7;
            if (in_array($d->dayOfWeekIso, [3, 7])) {
                $member->weights()->create(['date' => $d->toDateString(), 'kg' => round(67.4 - 0.4 * $minggu + mt_rand(-6, 6) / 10, 1)]);
            }
        }
        foreach ($items->whereIn('kind', ['sarapan', 'makan_siang']) as $item) {
            Check::create(['schedule_item_id' => $item->id, 'date' => $today->toDateString()]);
        }
        $member->dayLogs()->create(['date' => $today->toDateString(), 'water_ml' => 1000]);
        $member->meals()->create(['date' => $today->toDateString(), 'slot' => 'sarapan', 'description' => 'Ubi rebus, telur, pepaya', 'portion' => 'sedang']);
        $member->meals()->create(['date' => $today->toDateString(), 'slot' => 'makan_siang', 'description' => 'Soto ayam bening, nasi setengah', 'portion' => 'sedang']);

        foreach ([['Minum dulu ya, segelas aja', '10:00', 'air_kurang'], ['Udah waktunya makan siang nih', '13:00', 'belum_makan_siang'], ['Istirahat yang cukup ya malam ini', '22:00', 'selalu']] as [$body, $time, $condition]) {
            Reminder::create(['from_id' => $coach->id, 'to_id' => $member->id, 'body' => $body, 'time' => $time, 'days' => [1, 2, 3, 4, 5, 6, 7], 'condition' => $condition]);
        }
        Message::create(['from_id' => $coach->id, 'to_id' => $member->id, 'body' => 'Bangga sama kamu, minggu ini rajin banget!']);
        $this->command?->info('Data contoh siap. Nama pengguna dan kata sandinya ada di database/seeders/DemoSeeder.php.');
    }
}
