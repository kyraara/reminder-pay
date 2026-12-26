<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** Kunci PIN: aplikasinya minta PIN lagi setelah lima menit tidak dipakai. */
class PinController extends Controller
{
    public const MENIT = 5;

    public static function buka(Request $request): void
    {
        $request->session()->put('pin_pada', now()->timestamp);
    }

    public static function terkunci(Request $request): bool
    {
        return $request->user()->pin !== null
            && now()->timestamp - (int) $request->session()->get('pin_pada', 0) >= self::MENIT * 60;
    }

    public function form(Request $request)
    {
        return self::terkunci($request) ? view('kunci') : redirect('/');
    }

    public function cek(Request $request)
    {
        $data = $request->validate(['pin' => 'required|digits:4']);
        $kunci = 'pin:'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            return response()->json(['message' => 'Terlalu banyak percobaan. Tunggu '.ceil(RateLimiter::availableIn($kunci) / 60).' menit, atau keluar lalu masuk pakai kata sandi.'], 422);
        }
        if (! Hash::check($data['pin'], (string) $request->user()->pin)) {
            RateLimiter::hit($kunci, 900);

            return response()->json(['message' => 'PIN-nya belum cocok.'], 422);
        }
        RateLimiter::clear($kunci);
        self::buka($request);

        return response()->json(['ke' => $request->session()->pull('url.intended', '/')]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate(['pin' => 'required|digits:4|confirmed', 'sandi_pin' => 'required|current_password']);
        $request->user()->forceFill(['pin' => $data['pin']])->save();
        self::buka($request);

        return redirect()->route('akun')->with('ok', 'PIN menyala.');
    }

    public function hapus(Request $request)
    {
        $request->validate(['sandi_pin' => 'required|current_password']);
        $request->user()->forceFill(['pin' => null])->save();

        return redirect()->route('akun')->with('ok', 'PIN dimatikan.');
    }
}
