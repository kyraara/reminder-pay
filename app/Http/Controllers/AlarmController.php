<?php

namespace App\Http\Controllers;

use App\Models\Alarm;
use App\Models\Check;
use App\Models\User;
use App\Support\Angka;
use Illuminate\Support\Facades\Cache;

/** Jawaban dari tombol notifikasi. Yang memeriksa keasliannya adalah tanda tangan di tautannya, bukan sesi masuk. */
class AlarmController extends Controller
{
    public function jawab(Alarm $alarm, string $aksi)
    {
        $item = $alarm->item ?? abort(404);
        if ($alarm->date !== today()->toDateString()) {
            return response()->json(['judul' => 'Harinya sudah ganti', 'isi' => 'Alarm kemarin tidak dicatat.']);
        }
        if ($aksi === 'sudah') {
            Check::firstOrCreate(['schedule_item_id' => $item->id, 'date' => $alarm->date]);
            $alarm->update(['next_at' => null]);

            return response()->json(['judul' => 'Tercatat', 'isi' => "{$item->title} sudah dicentang."]);
        }
        if (Check::where(['schedule_item_id' => $item->id, 'date' => $alarm->date])->exists() || ! $alarm->masihBunyi()) {
            return response()->json(['judul' => 'Alarmnya sudah berhenti', 'isi' => 'Tidak ada yang perlu ditunda.']);
        }
        $alarm->update(['next_at' => $lagi = now()->startOfMinute()->addMinutes(Alarm::JEDA_MENIT)]);
        Cache::put("tunda:{$alarm->id}:{$alarm->rings}", true, now()->addDay()); // jangan muncul lagi di layar sebelum bunyi berikutnya

        return response()->json(['judul' => 'Oke, nanti lagi', 'isi' => "{$item->title} diingatkan lagi jam {$lagi->format('H.i')}."]);
    }

    public function gelas(User $user, string $sekali)
    {
        $log = $user->dayLog(today()->toDateString());
        if (Cache::add("gelas:$sekali", true, now()->addDay())) {
            $log->water_ml = min(6000, $log->water_ml + 250);
            $log->save();
        }

        return response()->json(['judul' => 'Segelas tercatat', 'isi' => 'Sekarang '.Angka::kg($log->water_ml / 250).' dari '.ceil(($user->profile?->water_target_ml ?? 2000) / 250).' gelas.']);
    }
}
