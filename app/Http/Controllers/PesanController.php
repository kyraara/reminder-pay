<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Services\Push;
use App\Support\Suara;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PesanController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user->partner) {
            return redirect()->to(route('akun').'#undang');
        }
        $messages = Message::between($user, $user->partner)->latest('id')->limit(60)->get()->reverse()->values();
        Message::where('to_id', $user->id)->whereNull('read_at')->update(['read_at' => now()]);

        return view('pesan', ['messages' => $messages, 'partner' => $user->partner]);
    }

    public function kirim(Request $request, Push $push)
    {
        $user = $request->user();
        abort_unless($user->partner, 404);
        $data = $request->validate([
            'body' => 'required_without:suara|nullable|string|max:500',
            'suara' => 'nullable|file|max:3072|mimetypes:'.implode(',', array_keys(Suara::JENIS)),
            'detik' => 'required_with:suara|integer|between:1,'.Suara::MAKSIMAL_DETIK,
        ]);
        $suara = $request->file('suara');
        $pesan = Message::create([
            'from_id' => $user->id, 'to_id' => $user->partner_id, 'body' => $suara ? '' : $data['body'],
            'audio' => $suara ? Suara::simpan($suara) : null, 'audio_seconds' => $suara ? $data['detik'] : null,
        ]);
        // Notifikasinya menyusul setelah halaman dijawab, supaya mengirim pesan tidak menunggu server notifikasi.
        defer(fn () => $push->kirim($user->partner, ($suara ? 'Pesan suara dari ' : 'Pesan dari ').$user->name, $suara ? "Ketuk untuk memutar, {$pesan->audio_seconds} detik." : $pesan->body, '/pesan'));

        return $request->expectsJson() ? response()->json(['ke' => route('pesan')]) : redirect()->route('pesan');
    }

    public function suara(Request $request, int $message)
    {
        $id = $request->user()->id;
        $pesan = Message::whereNotNull('audio')->where(fn ($q) => $q->where('from_id', $id)->orWhere('to_id', $id))->findOrFail($message);
        abort_unless(Storage::exists($pesan->audio), 404);
        $respons = response()->file(Storage::path($pesan->audio), ['Content-Type' => Suara::TIPE[pathinfo($pesan->audio, PATHINFO_EXTENSION)]]);
        $respons->setPrivate();

        return $respons;
    }

    public function hapus(Request $request, int $message)
    {
        Message::where('from_id', $request->user()->id)->findOrFail($message)->delete();

        return redirect()->route('pesan')->with('ok', 'Pesan dihapus.');
    }
}
