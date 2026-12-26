<?php

namespace App\Http\Controllers;

use App\Models\Invite;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function form()
    {
        return view('masuk', ['kosong' => User::doesntExist()]);
    }

    public function masuk(Request $request)
    {
        $data = $request->validate(['username' => 'required|string|max:50', 'password' => 'required|string|max:200']);
        self::batasi($request, 'masuk', 'username', function () use ($data) {
            if (! Auth::attempt(['username' => Str::lower($data['username']), 'password' => $data['password']], true)) {
                throw ValidationException::withMessages(['username' => 'Nama pengguna atau kata sandinya belum cocok.']);
            }
        });
        $request->session()->regenerate();
        PinController::buka($request);

        return redirect()->intended('/');
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('masuk');
    }

    /** Pendaftaran hanya lewat tautan undangan, dan hanya selama peran itu belum terisi. */
    public function daftarForm(string $token)
    {
        $invite = Invite::cari($token) ?? abort(404);

        return view('daftar', ['token' => $token, 'coach' => $invite->role === 'coach', 'member' => User::firstWhere('role', 'member')]);
    }

    public function daftar(Request $request, string $token)
    {
        $invite = Invite::cari($token) ?? abort(404);
        $request->merge(['username' => Str::lower(trim((string) $request->input('username')))]);
        $data = $request->validate([
            'name' => 'required|string|max:40',
            'username' => 'required|string|alpha_dash:ascii|min:3|max:30|unique:users',
            'password' => 'required|string|min:8|max:200',
        ]);
        $kode = self::kodeBaru();

        try {
            $user = DB::transaction(function () use ($invite, $data, $kode) {
                // Klaim undangannya dulu, supaya dua orang yang mengirim bersamaan tidak sama-sama lolos.
                abort_unless(Invite::whereKey($invite->id)->whereNull('used_at')->update(['used_at' => now()]), 404);
                $user = User::create($data + ['role' => $invite->role]);
                $user->forceFill(['recovery_code' => self::rapikanKode($kode)])->save();
                if ($user->isCoach()) {
                    $member = User::where('role', 'member')->sole();
                    $user->update(['partner_id' => $member->id]);
                    $member->update(['partner_id' => $user->id]);
                } else {
                    $user->profile()->create();
                    self::jadwalAwal($user);
                }

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            abort(404);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        PinController::buka($request);
        $request->session()->put('kode_pemulihan', $kode);

        return redirect()->route('kode');
    }

    /** Kode pemulihan hanya tampil sampai ditandai sudah disimpan. */
    public function kode(Request $request)
    {
        $kode = $request->session()->get('kode_pemulihan');

        return $kode ? view('kode', ['kode' => $kode]) : redirect('/');
    }

    public function kodeDisimpan(Request $request)
    {
        $request->session()->forget('kode_pemulihan');

        return redirect('/');
    }

    public function lupaForm()
    {
        return view('lupa');
    }

    public function lupa(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:50',
            'kode' => 'required|string|max:40',
            'password' => 'required|string|min:8|max:200',
        ]);
        $user = User::firstWhere('username', Str::lower($data['username']));
        self::batasi($request, 'lupa', 'kode', function () use ($user, $data) {
            if (! $user?->recovery_code || ! Hash::check(self::rapikanKode($data['kode']), $user->recovery_code)) {
                throw ValidationException::withMessages(['kode' => 'Nama pengguna atau kodenya belum cocok.']);
            }
        });

        $kode = self::kodeBaru(); // yang lama sudah terpakai
        $user->forceFill(['password' => $data['password'], 'recovery_code' => self::rapikanKode($kode), 'pin' => null, 'remember_token' => Str::random(60)])->save();
        Auth::login($user, true);
        $request->session()->regenerate();
        PinController::buka($request);
        $request->session()->put('kode_pemulihan', $kode);

        return redirect()->route('kode');
    }

    /** Lima kali salah, tunggu lima menit. */
    private static function batasi(Request $request, string $jenis, string $kolom, callable $coba): void
    {
        $kunci = "$jenis:".Str::lower($request->input('username')).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages([$kolom => 'Terlalu banyak percobaan. Coba lagi '.ceil(RateLimiter::availableIn($kunci) / 60).' menit lagi.']);
        }
        try {
            $coba();
        } catch (ValidationException $e) {
            RateLimiter::hit($kunci, 300);
            throw $e;
        }
        RateLimiter::clear($kunci);
    }

    /** Tanpa huruf yang gampang tertukar, misalnya "K7QM-2HXP-9RTA". */
    public static function kodeBaru(): string
    {
        $huruf = 'ABCDEFGHJKMNPQRTUVWXYZ2346789';

        return implode('-', str_split(implode('', array_map(fn () => $huruf[random_int(0, strlen($huruf) - 1)], range(1, 12))), 4));
    }

    public static function rapikanKode(string $kode): string
    {
        return preg_replace('/[^A-Z0-9]/', '', Str::upper($kode));
    }

    public static function jadwalAwal(User $member): void
    {
        $tiapHari = [1, 2, 3, 4, 5, 6, 7];
        foreach ([
            ['timbang', 'Timbang badan', '06:30', [7]],
            ['sarapan', 'Sarapan', '07:00', $tiapHari],
            ['makan_siang', 'Makan siang', '12:30', $tiapHari],
            ['camilan', 'Buah sore', '16:00', $tiapHari],
            ['olahraga', 'Jalan kaki 30 menit', '17:00', [1, 3, 5, 6]],
            ['makan_malam', 'Makan malam', '19:00', $tiapHari],
            ['lainnya', 'Tidur sebelum jam 11', '22:30', $tiapHari],
        ] as [$kind, $title, $time, $days]) {
            $member->scheduleItems()->create(compact('kind', 'title', 'time', 'days') + ['alarm' => in_array($kind, ['sarapan', 'makan_siang', 'makan_malam'])]);
        }
    }
}
