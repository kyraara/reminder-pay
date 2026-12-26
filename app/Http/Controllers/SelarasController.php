<?php

namespace App\Http\Controllers;

use App\Models\Check;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Menerima catatan yang dibuat waktu HP tidak ada sinyal. */
class SelarasController extends Controller
{
    private const MUNDUR_HARI = 3;

    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'aksi' => 'required|array|max:200',
            'aksi.*.kode' => 'required|string|max:40',
            'aksi.*.jenis' => 'required|in:centang,air',
            'aksi.*.tanggal' => 'required|date_format:Y-m-d',
            'aksi.*.item' => 'required_if:aksi.*.jenis,centang|integer',
            'aksi.*.done' => 'required_if:aksi.*.jenis,centang|boolean',
            'aksi.*.ml' => 'required_if:aksi.*.jenis,air|integer|between:-6000,6000|multiple_of:250',
        ]);
        $user = $request->user();
        $items = $user->scheduleItems()->withTrashed()->get()->keyBy('id');
        $awal = today()->subDays(self::MUNDUR_HARI)->toDateString();

        foreach ($data['aksi'] as $a) {
            if ($a['tanggal'] < $awal || $a['tanggal'] > today()->toDateString() || ! Cache::add("selaras:{$user->id}:{$a['kode']}", true, now()->addWeek())) {
                continue; // sudah basi, atau sudah pernah masuk
            }
            if ($a['jenis'] === 'air') {
                $log = $user->dayLog($a['tanggal']);
                $log->water_ml = min(6000, max(0, $log->water_ml + $a['ml']));
                $log->save();
            } elseif (in_array(CarbonImmutable::parse($a['tanggal'])->dayOfWeekIso, $items->get($a['item'])?->days ?? [])) {
                $kunci = ['schedule_item_id' => $a['item'], 'date' => $a['tanggal']];
                $a['done'] ? Check::firstOrCreate($kunci) : Check::where($kunci)->delete();
            }
        }

        return response()->json(['ok' => true]);
    }
}
