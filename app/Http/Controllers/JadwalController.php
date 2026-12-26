<?php

namespace App\Http\Controllers;

use App\Models\Alarm;
use App\Models\ScheduleItem;
use Illuminate\Http\Request;

/** Jadwal milik Pay Pay, tapi bisa diatur dari dua sisi. Alarmnya hanya diatur Pay Pay. */
class JadwalController extends Controller
{
    public function index(Request $request)
    {
        $items = $request->user()->member()->scheduleItems()->orderBy('time')->get();

        return view('jadwal', [
            'items' => $items,
            'ubah' => $items->firstWhere('id', (int) $request->query('ubah')),
            'member' => $request->user()->member(),
        ]);
    }

    public function simpan(Request $request)
    {
        $item = $request->user()->member()->scheduleItems()->create($this->validasi($request));
        self::aturUlangAlarm($item);

        return redirect()->route('jadwal')->with('ok', 'Jadwal ditambahkan.');
    }

    public function ubah(Request $request, int $item)
    {
        $item = $request->user()->member()->scheduleItems()->findOrFail($item);
        $item->update($this->validasi($request));
        if ($item->wasChanged('time')) {
            self::aturUlangAlarm($item);
        }

        return redirect()->route('jadwal')->with('ok', 'Jadwal diperbarui.');
    }

    public function alarm(Request $request, int $item)
    {
        $data = $request->validate(['alarm' => 'required|boolean']);
        $item = $request->user()->scheduleItems()->findOrFail($item);
        $item->update(['alarm' => (bool) $data['alarm']]);
        self::aturUlangAlarm($item);

        return response()->json(['alarm' => $item->alarm]);
    }

    public function hapus(Request $request, int $item)
    {
        $request->user()->member()->scheduleItems()->findOrFail($item)->delete();

        return redirect()->route('jadwal')->with('ok', 'Jadwal dihapus.');
    }

    /** Jam yang baru dan masih nanti boleh berbunyi lagi hari ini. Yang sudah lewat menunggu besok. */
    public static function aturUlangAlarm(ScheduleItem $item): void
    {
        $kunci = ['schedule_item_id' => $item->id, 'date' => today()->toDateString()];
        $item->time > now()->format('H:i')
            ? Alarm::where($kunci)->delete()
            : Alarm::updateOrCreate($kunci, ['next_at' => null]);
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:80',
            'kind' => 'required|in:'.implode(',', array_keys(ScheduleItem::KINDS)),
            'time' => 'required|date_format:H:i',
            'days' => 'required|array|min:1',
            'days.*' => 'integer|between:1,7|distinct',
        ]);
        $data['days'] = array_map(intval(...), array_values($data['days']));
        if (! $request->user()->isCoach()) {
            $data['alarm'] = $request->boolean('alarm');
        }

        return $data;
    }
}
