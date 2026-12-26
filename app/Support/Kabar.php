<?php

namespace App\Support;

use App\Models\Message;
use App\Models\User;
use App\Services\JamWeker;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/** Yang ditanyakan halaman tiap beberapa detik, supaya alarm, pesan, dan pantauan muncul tanpa pindah halaman. */
class Kabar
{
    /** Tampilan disegarkan paling lambat tiap lima menit, karena kalimat seperti "20 menit lagi" juga berubah. */
    private const SEGARKAN_DETIK = 300;

    /** @param bool $terkunci isi pesan tidak ikut dikirim selama aplikasinya terkunci PIN */
    public static function untuk(User $user, CarbonImmutable $now, int $alarm = 0, bool $terkunci = false): array
    {
        $masuk = Message::with('from')->where('to_id', $user->id)->whereNull('read_at');
        $pesan = $terkunci ? null : $masuk->clone()->latest('id')->first();

        return [
            'fase' => Langit::fase($now),
            'belum' => $masuk->count(),
            'pesan' => $pesan ? ['id' => $pesan->id, 'dari' => $pesan->from->name, 'isi' => $pesan->audio ? 'Pesan suara' : Str::limit($pesan->body, 80)] : null,
            'sidik' => $terkunci ? null : self::sidik($user, $now),
        ] + ($user->isCoach() ? [] : ['alarm' => JamWeker::sekarang($user, $now, $alarm), 'berikut' => JamWeker::berikut($user, $now)]);
    }

    /** Berubah kalau ada yang baru di layar orang ini. Perbuatannya sendiri tidak dihitung, karena layarnya sudah menampilkannya. */
    private static function sidik(User $user, CarbonImmutable $now): string
    {
        $hari = $now->toDateString();
        $member = $user->isCoach() ? $user->partner : $user;
        $jejak = fn ($isi) => [$isi->count(), (string) $isi->max('updated_at')];
        $teman = $user->partner?->dayLog($hari);

        return hash('xxh128', json_encode([
            $hari, intdiv($now->timestamp, self::SEGARKAN_DETIK), $user->partner?->name,
            Message::where('to_id', $user->id)->max('id'),
            $jejak($member->scheduleItems()), $teman?->water_ml, $teman?->walked,
            $user->isCoach() ? [
                Harian::items($member, $now)->map(fn ($i) => [$i->id, $i->done, ! $i->done && $i->time <= $now->format('H:i')]),
                $teman->rest, $teman->sleep_hours, $teman->mood, $teman->note,
                $jejak($member->meals()), $jejak($member->weights()), (string) $member->profile?->updated_at, $member->pushSubscriptions()->exists(),
            ] : (string) $member->meals()->max('hearted_at'),
        ]));
    }
}
