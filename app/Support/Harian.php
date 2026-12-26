<?php

namespace App\Support;

use App\Models\Check;
use App\Models\ScheduleItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Menghitung jadwal dan centang per hari. */
class Harian
{
    /** Jadwal untuk satu hari, urut jam, dengan atribut `done`. */
    public static function items(User $member, CarbonImmutable $date): Collection
    {
        $items = $member->scheduleItems()->orderBy('time')->orderBy('id')->get()
            ->filter(fn (ScheduleItem $item) => in_array($date->dayOfWeekIso, $item->days))
            ->values();

        $done = Check::whereIn('schedule_item_id', $items->pluck('id'))
            ->where('date', $date->toDateString())
            ->pluck('schedule_item_id')->flip();

        return $items->each(fn (ScheduleItem $item) => $item->setAttribute('done', $done->has($item->id)));
    }

    /**
     * Ringkasan tiap hari, termasuk jadwal yang sudah dihapus tapi masih berlaku saat itu.
     *
     * @return array<string, array{done: int, total: int, istirahat: bool}>
     */
    public static function ringkasan(User $member, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $items = $member->scheduleItems()->withTrashed()->get();
        $checks = Check::whereIn('schedule_item_id', $items->pluck('id'))
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get()
            ->groupBy('date');

        $istirahat = self::istirahat($member, $from, $to);

        $hasil = [];
        for ($day = $from->startOfDay(); $day <= $to; $day = $day->addDay()) {
            $date = $day->toDateString();
            $checked = ($checks[$date] ?? collect())->pluck('schedule_item_id');
            $berlaku = $items->filter(fn (ScheduleItem $item) => $checked->contains($item->id) || (
                in_array($day->dayOfWeekIso, $item->days)
                && $item->created_at->toDateString() <= $date
                && ($item->deleted_at === null || $item->deleted_at->toDateString() > $date)
            ));
            // Hari istirahat tidak dihitung bolong. Yang tetap dikerjakan masih kelihatan jumlahnya.
            $libur = $istirahat->contains($date);
            $hasil[$date] = ['done' => $checked->count(), 'total' => $libur ? 0 : $berlaku->count(), 'istirahat' => $libur];
        }

        return $hasil;
    }

    /**
     * Dua hal yang menonjol minggu ini, dihitung sendiri tanpa AI.
     *
     * @return array<array{0: string, 1: string, 2: string}> warna kartu, judul, keterangan
     */
    public static function sorotan(User $member, CarbonImmutable $now): array
    {
        $senin = $now->startOfWeek();
        $rentang = [$senin->toDateString(), $now->toDateString()];
        $istirahat = self::istirahat($member, $senin, $now);
        $hari = collect(range(0, $now->dayOfWeekIso - 1))->map(fn ($n) => $senin->addDays($n))
            ->reject(fn ($d) => $istirahat->contains($d->toDateString()));
        $items = $member->scheduleItems()->get();
        $checks = Check::whereIn('schedule_item_id', $items->pluck('id'))->whereBetween('date', $rentang)->get();

        $rajin = $items->map(function (ScheduleItem $item) use ($hari, $checks, $now) {
            $beres = $checks->where('schedule_item_id', $item->id)->pluck('date')->intersect($hari->map->toDateString());
            // Hari ini baru dihitung kalau sudah dicentang, karena harinya belum selesai.
            $berlaku = $hari->filter(fn ($d) => in_array($d->dayOfWeekIso, $item->days)
                && $item->created_at->toDateString() <= $d->toDateString()
                && (! $d->isSameDay($now) || $beres->contains($d->toDateString())))->count();

            return ['judul' => $item->title, 'beres' => min($beres->count(), $berlaku), 'total' => $berlaku];
        })
            ->filter(fn ($i) => $i['total'] >= 2 && $i['beres'] / $i['total'] >= .6)
            ->sortByDesc(fn ($i) => $i['beres'] / $i['total'] * 100 + $i['total'])
            ->first();

        $hasil = $rajin ? [['kuning', "Paling rajin: {$rajin['judul']}", "Beres {$rajin['beres']} dari {$rajin['total']} hari minggu ini"]] : [];

        $target = $member->profile?->water_target_ml;
        if ($target && $hari->count() >= 2) {
            $cukup = $member->dayLogs()->whereIn('date', $hari->map->toDateString())->where('water_ml', '>=', $target)->count();
            $hasil[] = ['biru', $cukup * 2 >= $hari->count() ? 'Minumnya bagus' : 'Minum masih sering kurang', "Sampai target {$cukup} dari {$hari->count()} hari minggu ini"];
        }

        return $hasil;
    }

    /** @return Collection<int, string> tanggal yang ditandai istirahat */
    public static function istirahat(User $member, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $member->dayLogs()->whereBetween('date', [$from->toDateString(), $to->toDateString()])->where('rest', true)->pluck('date');
    }

    /** Centang otomatis saat Pay Pay mencatat makan atau berat badan. */
    public static function centang(User $member, string $kind, string $date): void
    {
        $day = CarbonImmutable::parse($date);
        self::items($member, $day)
            ->filter(fn (ScheduleItem $item) => $item->kind === $kind && ! $item->done)
            ->each(fn (ScheduleItem $item) => Check::firstOrCreate(['schedule_item_id' => $item->id, 'date' => $date]));
    }
}
