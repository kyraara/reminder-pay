<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use App\Models\User;
use App\Services\Push;
use App\Support\Foto;
use App\Support\Harian;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CatatController extends Controller
{
    public const SLOT = ['sarapan' => 'Sarapan', 'makan_siang' => 'Makan siang', 'camilan' => 'Camilan', 'makan_malam' => 'Makan malam'];

    public const PORSI = ['kecil' => 'Kecil', 'sedang' => 'Sedang', 'besar' => 'Besar'];

    public const MOOD = [1 => 'Sedih', 2 => 'Capek', 3 => 'Biasa', 4 => 'Baik', 5 => 'Senang'];

    public function index(Request $request)
    {
        $user = $request->user();
        $today = today()->toDateString();

        return view('catat', [
            'log' => $user->dayLog($today),
            'makanan' => $user->meals()->where('date', $today)->orderBy('id')->get(),
            'berat' => $user->weights()->where('date', $today)->first(),
            'beratTerakhir' => $user->weights()->orderByDesc('date')->first(),
            'slotSekarang' => self::slotSekarang($request->query('slot')),
            'sering' => self::sering($user, $today),
        ]);
    }

    /** Makanan 30 hari terakhir yang bisa dicatat lagi, yang paling sering lebih dulu. */
    public static function sering(User $user, string $today): Collection
    {
        return $user->meals()->whereBetween('date', [now()->subDays(30)->toDateString(), $today])->where('description', '!=', '')->orderByDesc('id')->get()
            ->groupBy(fn (Meal $m) => $m->slot.'|'.mb_strtolower($m->description))
            ->reject(fn (Collection $g) => $g->first()->date === $today)
            ->sortByDesc(fn (Collection $g) => $g->count() * 1e6 + $g->first()->id)
            ->take(5)->map->first()->values();
    }

    /** Catat ulang makanan yang pernah dimakan. Fotonya tidak ikut, karena itu foto hari lain. */
    public function ulangi(Request $request, int $meal)
    {
        $user = $request->user();
        $lama = $user->meals()->where('description', '!=', '')->findOrFail($meal);
        $today = today()->toDateString();
        $user->meals()->create(['date' => $today] + $lama->only(['slot', 'description', 'portion']));
        Harian::centang($user, $lama->slot, $today);

        return back(fallback: route('catat'))->with('ok', self::SLOT[$lama->slot].' tercatat lagi.');
    }

    /** Waktu makan yang paling mungkin sekarang, kecuali sudah dipilih. */
    public static function slotSekarang(mixed $pilihan = null): string
    {
        $jam = now()->hour;

        return match (true) {
            is_string($pilihan) && isset(self::SLOT[$pilihan]) => $pilihan,
            $jam < 10 => 'sarapan',
            $jam < 15 => 'makan_siang',
            $jam < 18 => 'camilan',
            default => 'makan_malam',
        };
    }

    public function makan(Request $request)
    {
        $data = $request->validate([
            'slot' => 'required|in:'.implode(',', array_keys(self::SLOT)),
            'description' => 'required_without:foto|nullable|string|max:200',
            'portion' => 'required|in:'.implode(',', array_keys(self::PORSI)),
            'foto' => 'bail|nullable|file|mimes:jpg,png,webp|max:6144|dimensions:max_width=4096,max_height=4096',
            'bagikan' => 'boolean',
        ]);
        $user = $request->user();
        $today = today()->toDateString();
        $foto = $request->file('foto');
        $meal = $user->meals()->create([
            'date' => $today,
            'slot' => $data['slot'],
            'description' => $data['description'] ?? '',
            'portion' => $data['portion'],
            'photo' => $foto ? Foto::simpan($foto, $user->id) : null,
            'shared' => $foto ? $request->boolean('bagikan') : null,
        ]);
        Harian::centang($user, $data['slot'], $today);

        if ($meal->photo && $meal->shared && $user->partner) {
            defer(fn () => app(Push::class)->kirim($user->partner, "{$user->name}, ".mb_strtolower($meal->waktuMakan()), $meal->description ?: 'Ada foto baru.', '/pantau'));
        }
        $ok = self::SLOT[$data['slot']].' tercatat.';
        if ($request->expectsJson()) {
            $request->session()->flash('ok', $ok);
            $request->session()->flash('baru', $meal->id);

            return response()->json(['ke' => route('hari-ini')]);
        }

        return redirect()->route('catat')->with('ok', $ok);
    }

    public function hapusMakan(Request $request, int $meal)
    {
        $request->user()->meals()->findOrFail($meal)->delete();

        return back(fallback: route('catat'))->with('ok', 'Catatan makan dihapus.');
    }

    public function berat(Request $request)
    {
        self::rapikanAngka($request, ['kg', 'waist_cm']);
        $data = $request->validate([
            'kg' => 'required|numeric|between:25,300',
            'waist_cm' => 'nullable|numeric|between:40,200',
        ]);
        $today = today()->toDateString();
        $request->user()->weights()->updateOrCreate(['date' => $today], $data);
        Harian::centang($request->user(), 'timbang', $today);

        return redirect()->route('progres')->with('ok', 'Berat badan tercatat.');
    }

    public function hari(Request $request)
    {
        self::rapikanAngka($request, ['sleep_hours']);
        $data = $request->validate([
            'sleep_hours' => 'nullable|numeric|between:0,24',
            'mood' => 'nullable|integer|between:1,5',
            'note' => 'nullable|string|max:500',
        ]);
        $request->user()->dayLog(today()->toDateString())->fill($data)->save();
        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('catat')->with('ok', 'Catatan hari ini tersimpan.');
    }

    /** Orang Indonesia menulis 61,5, bukan 61.5. */
    public static function rapikanAngka(Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => str_replace(',', '.', trim($request->input($field))) ?: null]);
            }
        }
    }
}
