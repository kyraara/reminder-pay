<?php

namespace App\Console\Commands;

use App\Models\Message;
use App\Models\Reminder;
use App\Models\User;
use App\Services\JamWeker;
use App\Services\Push;
use App\Support\Harian;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class KirimPengingat extends Command
{
    protected $signature = 'pengingat:kirim';

    protected $description = 'Kirim pengingat yang jamnya sudah tiba';

    /** Kalau server sempat mati, pengingat yang telat lebih dari ini dilewati. */
    public const TELAT_MAKSIMAL_MENIT = 20;

    private const DETAK = 'pengingat:terakhir-jalan';

    /** Cron di server berhenti atau belum dipasang. */
    public static function mati(): bool
    {
        return now()->timestamp - (int) Cache::get(self::DETAK, 0) > 600;
    }

    public function handle(Push $push, JamWeker $weker): int
    {
        $now = CarbonImmutable::now();
        $today = $now->toDateString();
        $paling_awal = max($now->subMinutes(self::TELAT_MAKSIMAL_MENIT), $now->startOfDay());

        $reminders = Reminder::with(['from', 'to.profile'])
            ->where('active', true)
            ->whereBetween('time', [$paling_awal->format('H:i'), $now->format('H:i')])
            ->where(fn ($q) => $q->whereNull('last_handled_on')->orWhere('last_handled_on', '<', $today))
            ->get()
            ->filter(fn (Reminder $r) => in_array($now->dayOfWeekIso, $r->days));

        $terkirim = 0;
        foreach ($reminders as $reminder) {
            // Klaim dulu supaya dua proses yang jalan bersamaan tidak mengirim dua kali.
            $klaim = Reminder::whereKey($reminder->id)
                ->where(fn ($q) => $q->whereNull('last_handled_on')->orWhere('last_handled_on', '<', $today))
                ->update(['last_handled_on' => $today]);
            // Di hari istirahat, yang tetap dikirim cuma pengingat tanpa syarat.
            $istirahat = $reminder->condition !== 'selalu' && $reminder->to->dayLog($today)->rest;
            if (! $klaim || $istirahat || ! self::perluDikirim($reminder->condition, $reminder->to, $now)) {
                continue;
            }

            Message::create([
                'from_id' => $reminder->from_id,
                'to_id' => $reminder->to_id,
                'body' => $reminder->body,
                'is_reminder' => true,
            ]);
            $push->kirim($reminder->to, 'Dari '.$reminder->from->name, $reminder->body, lain: $reminder->condition === 'air_kurang' ? ['aksi' => JamWeker::aksiGelas($reminder->to)] : []);
            $terkirim++;
        }

        if ($member = User::with('profile')->firstWhere('role', 'member')) {
            $terkirim += $weker->bunyikan($member, $now);
        }
        Cache::put(self::DETAK, $now->timestamp, $now->addMonth());
        $this->info("$terkirim pengingat dikirim.");

        return self::SUCCESS;
    }

    public static function perluDikirim(string $condition, User $member, CarbonImmutable $now): bool
    {
        $today = $now->toDateString();
        $items = fn () => Harian::items($member, $now);

        return match ($condition) {
            'selalu' => true,
            'air_kurang' => $member->dayLog($today)->water_ml < self::airSeharusnya($member, $now),
            'belum_catat' => $items()->where('done', true)->isEmpty()
                && $member->dayLog($today)->water_ml === 0
                && ! $member->meals()->where('date', $today)->exists(),
            default => $items()->where('kind', substr($condition, strlen('belum_')))->contains('done', false),
        };
    }

    /** Target minum dibagi rata dari jam 7 sampai 21. */
    private static function airSeharusnya(User $member, CarbonImmutable $now): int
    {
        $target = $member->profile?->water_target_ml ?? 2000;
        $bagian = min(1, max(0, ($now->hour + $now->minute / 60 - 7) / 14));

        return (int) round($target * $bagian);
    }
}
