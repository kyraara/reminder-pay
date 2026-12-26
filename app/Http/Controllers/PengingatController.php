<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Reminder;
use App\Services\Asisten;
use App\Services\Gemini;
use App\Services\GeminiException;
use App\Services\Push;
use Illuminate\Http\Request;

class PengingatController extends Controller
{
    private const TENTANG = [
        'makan' => 'makan teratur dengan sayur dan protein',
        'minum' => 'minum air putih',
        'olahraga' => 'bergerak atau jalan kaki sebentar',
        'tidur' => 'tidur cukup malam ini',
        'semangat' => 'semangat menjalani hari, tanpa menyinggung berat badan',
    ];

    private const GAYA = ['lembut' => 'lembut dan perhatian', 'lucu' => 'lucu dan ringan', 'singkat' => 'singkat dan jelas'];

    /** Pilihan siap pakai, jadi pengingat tetap bisa dikirim tanpa AI. */
    public const KALIMAT = [
        'minum' => ['Minum dulu ya, segelas aja.', 'Bumi aja butuh air, apalagi kamu. Minum dulu ya.', 'Airnya udah nunggu dari tadi, nih.'],
        'makan' => ['Udah makan belum? Jangan sampai kelewat ya.', 'Perutmu udah nunggu. Makan dulu ya.', 'Makan yang enak ya, jangan lupa sayurnya.'],
        'olahraga' => ['Jalan bentar yuk. Sepuluh menit juga dihitung.', 'Sepatunya udah kangen, tuh.', 'Udaranya enak. Keliling sebentar yuk.'],
        'tidur' => ['Istirahat yang cukup ya malam ini.', 'HP-nya ditaruh dulu, yuk tidur.', 'Udah malam. Besok lanjut lagi ya.'],
        'semangat' => ['Pelan-pelan aja, yang penting jalan.', 'Hari ini kamu udah usaha. Makasih ya.', 'Satu langkah kecil juga berarti.'],
    ];

    public function index(Request $request, Gemini $gemini)
    {
        $reminders = $this->milik($request)->orderBy('time')->get();

        return view('pengingat', [
            'reminders' => $reminders,
            'ubah' => $reminders->firstWhere('id', (int) $request->query('ubah')),
            'member' => $request->user()->partner,
            'aiSiap' => $gemini->siap(),
            'soal' => isset(self::KALIMAT[$request->query('soal')]) ? $request->query('soal') : 'minum',
        ]);
    }

    public function simpan(Request $request, Push $push)
    {
        if ($request->input('kapan') === 'sekarang') {
            $data = $request->validate(['body' => 'required|string|max:200']);
            $user = $request->user();
            Message::create(['from_id' => $user->id, 'to_id' => $user->partner_id, 'body' => $data['body'], 'is_reminder' => true]);
            $sampai = $push->kirim($user->partner, 'Dari '.$user->name, $data['body']);

            return redirect()->route('pengingat')->with('ok', $sampai
                ? "Terkirim ke HP {$user->partner->name}."
                : "Masuk ke aplikasi {$user->partner->name}, tapi notifikasinya belum sampai ke HP.");
        }
        Reminder::create($this->validasi($request) + ['from_id' => $request->user()->id, 'to_id' => $request->user()->partner_id]);

        return redirect()->route('pengingat')->with('ok', 'Pengingat tersimpan.');
    }

    public function ubah(Request $request, int $reminder)
    {
        $reminder = $this->milik($request)->findOrFail($reminder);
        $data = $this->validasi($request);
        // Jam digeser ke nanti: boleh terkirim lagi hari ini.
        if ($data['time'] > now()->format('H:i')) {
            $data['last_handled_on'] = null;
        }
        $reminder->update($data);

        return redirect()->route('pengingat')->with('ok', 'Pengingat diperbarui.');
    }

    public function aktif(Request $request, int $reminder)
    {
        $reminder = $this->milik($request)->findOrFail($reminder);
        $reminder->update(['active' => $request->boolean('active')]);

        return response()->json(['active' => $reminder->active]);
    }

    public function hapus(Request $request, int $reminder)
    {
        $this->milik($request)->findOrFail($reminder)->delete();

        return redirect()->route('pengingat')->with('ok', 'Pengingat dihapus.');
    }

    public function tulis(Request $request, Asisten $asisten)
    {
        $data = $request->validate([
            'tentang' => 'required|in:'.implode(',', array_keys(self::TENTANG)),
            'gaya' => 'required|in:'.implode(',', array_keys(self::GAYA)),
        ]);
        try {
            MenuController::pakaiKuota($request->user()->id);

            return response()->json(['kalimat' => $asisten->kalimatPengingat(self::TENTANG[$data['tentang']], self::GAYA[$data['gaya']])]);
        } catch (GeminiException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }

    private function milik(Request $request)
    {
        return Reminder::where('from_id', $request->user()->id);
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'body' => 'required|string|max:200',
            'time' => 'required|date_format:H:i',
            'days' => 'required|array|min:1',
            'days.*' => 'integer|between:1,7|distinct',
            'condition' => 'required|in:'.implode(',', array_keys(Reminder::CONDITIONS)),
        ]);
        $data['days'] = array_map(intval(...), array_values($data['days']));

        return $data;
    }
}
