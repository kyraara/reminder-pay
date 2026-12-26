<?php

namespace App\Support;

use App\Models\Meal;
use App\Models\User;
use Carbon\CarbonImmutable;

/** Rangkuman satu minggu, dihitung di sini tanpa AI. */
class Cerita
{
    /** Senin dari minggu yang diceritakan: minggu ini mulai Minggu sore, sebelum itu minggu lalu. */
    public static function senin(CarbonImmutable $now): CarbonImmutable
    {
        $senin = $now->startOfWeek();

        return $now->dayOfWeekIso === 7 && $now->hour >= 17 ? $senin : $senin->subWeek();
    }

    /** @param  User  $pembaca  pendamping hanya mendapat yang memang dibagikan */
    public static function data(User $pembaca, CarbonImmutable $senin): array
    {
        $member = $pembaca->member();
        $profile = $member->profile;
        $minggu = $senin->endOfWeek();
        $rentang = [$senin->toDateString(), $minggu->toDateString()];
        $harian = collect(Harian::ringkasan($member, $senin, min($minggu, CarbonImmutable::now())));
        $terbaik = $harian->filter(fn ($h) => $h['total'] > 0 && $h['done'] > 0)
            ->sortByDesc(fn ($h, $tgl) => $h['done'] / $h['total'] * 1000 + $h['done'])->keys()->first();
        $foto = Meal::untuk($pembaca)->whereNotNull('photo')->whereBetween('date', $rentang)->orderBy('id')->get();
        $gelas = fn (User $u) => (int) round($u->dayLogs()->whereBetween('date', $rentang)->sum('water_ml') / 250);
        $coach = $member->partner;
        $rata = fn (CarbonImmutable $a, CarbonImmutable $b) => $member->weights()->whereBetween('date', [$a->toDateString(), $b->toDateString()])->avg('kg');
        [$lalu, $kini] = [$rata($senin->subWeek(), $senin->subDay()), $rata($senin, $minggu)];
        $boleh = $pembaca->is($member) || $profile?->share_weight;

        return [
            'senin' => $senin,
            'minggu' => $minggu,
            'member' => $member,
            'beres' => $harian->sum('done'),
            'dari' => $harian->sum(fn ($h) => max($h['total'], $h['done'])),
            'harian' => $harian,
            'istirahat' => $harian->where('istirahat', true)->count(),
            'terbaik' => $terbaik ? CarbonImmutable::parse($terbaik) : null,
            'hasilTerbaik' => $terbaik ? $harian[$terbaik] : null,
            'foto' => $foto->sortByDesc(fn (Meal $m) => $m->hearted_at !== null)->take(4)->values(),
            'jumlahFoto' => $foto->count(),
            'gelas' => $gelas($member),
            'gelasCoach' => $coach ? $gelas($coach) : 0,
            'jalanCoach' => $coach ? $coach->dayLogs()->whereBetween('date', $rentang)->where('walked', true)->count() : 0,
            'coach' => $coach?->name,
            'tren' => ! $boleh || $lalu === null || $kini === null ? null : match (true) {
                abs($kini - $lalu) < .3 => 'stabil',
                $kini < $lalu => 'turun',
                default => 'naik',
            },
        ];
    }

    public static function kosong(array $c): bool
    {
        return $c['beres'] === 0 && $c['jumlahFoto'] === 0 && $c['gelas'] === 0;
    }
}
