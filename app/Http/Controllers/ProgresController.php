<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Cerita;
use App\Support\Harian;
use App\Support\TargetAman;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ProgresController extends Controller
{
    public function index(Request $request)
    {
        $now = CarbonImmutable::now();

        return view('progres', self::data($request->user()) + [
            'sorotan' => Harian::sorotan($request->user(), $now),
            'cerita' => Cerita::data($request->user(), Cerita::senin($now)),
            'sembunyi' => $request->user()->profile->hide_weight,
        ]);
    }

    /** Dipakai bersama halaman Pantau. */
    public static function data(User $member): array
    {
        $now = CarbonImmutable::now();
        // Mulai dari Senin supaya kolomnya sejajar dengan nama hari.
        $awal = $now->startOfWeek()->subWeeks(3);
        $ringkasan = Harian::ringkasan($member, $awal, $now);

        return [
            'awal' => $awal,
            'ringkasan' => $ringkasan,
            'mingguIni' => collect($ringkasan)->filter(fn ($_, $date) => $date >= $now->startOfWeek()->toDateString()),
            'berat' => self::titikBerat($member),
            'target' => $member->profile?->target_weight,
            'terlaluCepat' => TargetAman::terlaluCepat($member),
        ];
    }

    /** Berat harian plus rata-rata 7 hari, 90 hari terakhir. */
    private static function titikBerat(User $member): array
    {
        $semua = $member->weights()->where('date', '>=', now()->subDays(97)->toDateString())->orderBy('date')->get();

        return $semua->where('date', '>=', now()->subDays(90)->toDateString())->map(fn ($w) => [
            'tgl' => $w->date,
            'kg' => (float) $w->kg,
            'rata' => round($semua->whereBetween('date', [CarbonImmutable::parse($w->date)->subDays(6)->toDateString(), $w->date])->avg('kg'), 1),
        ])->values()->all();
    }
}
