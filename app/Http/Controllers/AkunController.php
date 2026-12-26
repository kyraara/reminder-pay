<?php

namespace App\Http\Controllers;

use App\Models\Invite;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Push;
use App\Support\Cadangan;
use App\Support\TargetAman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AkunController extends Controller
{
    public const GOAL = ['turun' => 'Turun berat pelan-pelan', 'jaga' => 'Menjaga berat sekarang', 'kebiasaan' => 'Hidup lebih sehat saja'];

    public function index(Request $request)
    {
        return view('akun', ['user' => $request->user(), 'profile' => $request->user()->profile, 'berat' => $request->user()->weights()->orderByDesc('date')->first()]);
    }

    public function kenalan(Request $request)
    {
        return view('kenalan', ['user' => $request->user(), 'profile' => $request->user()->profile, 'berat' => $request->user()->weights()->orderByDesc('date')->first()]);
    }

    public function simpanProfil(Request $request)
    {
        $user = $request->user();
        CatatController::rapikanAngka($request, ['kg', 'target_weight', 'height_cm']);
        $data = $request->validate([
            'birth_year' => 'required|integer|between:1930,'.(now()->year - 10),
            'height_cm' => 'nullable|integer|between:100,230',
            'kg' => 'nullable|numeric|between:25,300',
            'goal' => 'required|in:'.implode(',', array_keys(self::GOAL)),
            'target_weight' => 'nullable|numeric|between:25,300',
            'favorites' => 'nullable|string|max:200',
            'avoid_foods' => 'nullable|string|max:200',
            'water_target_ml' => 'required|integer|between:1000,3500',
        ]);
        foreach (['has_condition', 'doctor_ok', 'share_weight', 'share_meals', 'share_mood', 'ai_enabled'] as $field) {
            $data[$field] = $request->boolean($field);
        }
        $data['doctor_ok'] = $data['has_condition'] && $data['doctor_ok'];
        $kg = isset($data['kg']) ? (float) $data['kg'] : null;
        unset($data['kg']);
        if ($data['goal'] !== 'turun') {
            $data['target_weight'] = null;
        }

        $masalah = TargetAman::masalah(
            (int) $data['birth_year'],
            isset($data['height_cm']) ? (int) $data['height_cm'] : null,
            $kg ?? $user->weights()->orderByDesc('date')->value('kg'),
            isset($data['target_weight']) ? (float) $data['target_weight'] : null,
            $data['has_condition'] && ! $data['doctor_ok'],
        );
        if ($masalah !== null) {
            throw ValidationException::withMessages(['target_weight' => $masalah]);
        }

        $baru = ! $user->profile?->onboarded_at;
        if ($user->profile?->share_meals && ! $data['share_meals']) {
            // Berhenti berbagi berlaku juga untuk foto yang sudah terlanjur dibagikan.
            $user->meals()->where('shared', true)->update(['shared' => null]);
        }
        $user->profile()->updateOrCreate([], $data + ['onboarded_at' => $user->profile?->onboarded_at ?? now()]);
        if ($kg !== null) {
            $terakhir = $user->weights()->orderByDesc('date')->value('kg');
            if ($terakhir === null || (float) $terakhir !== $kg) {
                $user->weights()->updateOrCreate(['date' => today()->toDateString()], ['kg' => $kg]);
            }
        }

        return $baru
            ? redirect('/')->with('ok', 'Siap. Ini jadwal hari pertamamu.')
            : redirect()->route('akun')->with('ok', 'Profil tersimpan.');
    }

    /** Pilihan sekali ketuk di luar formulir profil. */
    public function pilihan(Request $request)
    {
        $data = $request->validate(['nama' => 'required|in:water_alarm,hide_weight', 'nilai' => 'required|boolean']);
        $request->user()->profile->update([$data['nama'] => (bool) $data['nilai']]);

        return response()->json(['ok' => true]);
    }

    /** Undangan untuk pendamping. Tidak ada lagi begitu pendampingnya bergabung. */
    public function undang(Request $request)
    {
        abort_if($request->user()->partner_id !== null || User::where('role', 'coach')->exists(), 404);

        return redirect()->to(route('akun').'#undang')->with('tautan', Invite::buat('coach', 24));
    }

    public function kodeBaru(Request $request)
    {
        $request->validate(['sandi_kode' => 'required|current_password']);
        $kode = AuthController::kodeBaru();
        $request->user()->forceFill(['recovery_code' => AuthController::rapikanKode($kode)])->save();
        $request->session()->put('kode_pemulihan', $kode);

        return redirect()->route('kode');
    }

    public function unduh(Request $request)
    {
        return response()->download(Cadangan::unduhan($request->user()), 'data-'.Str::slug($request->user()->name).'-'.today()->toDateString().'.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    public function sandi(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|max:200|confirmed',
        ]);
        $request->user()->update(['password' => $data['password']]);
        Auth::logoutOtherDevices($data['password']);

        return redirect()->route('akun')->with('ok', 'Kata sandi diganti.');
    }

    public function langganan(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000', fn ($a, $v, $fail) => Push::hostDiizinkan($v) ?: $fail('Browser ini belum didukung untuk notifikasi.')],
            'keys.p256dh' => 'required|string|max:200',
            'keys.auth' => 'required|string|max:100',
        ]);
        PushSubscription::updateOrCreate(['endpoint_hash' => hash('sha256', $data['endpoint'])], [
            'user_id' => $request->user()->id,
            'endpoint' => $data['endpoint'],
            'p256dh' => $data['keys']['p256dh'],
            'auth' => $data['keys']['auth'],
        ]);

        return response()->json(['ok' => true]);
    }

    public function berhentiLangganan(Request $request)
    {
        $data = $request->validate(['endpoint' => 'required|string|max:2000']);
        $request->user()->pushSubscriptions()->where('endpoint_hash', hash('sha256', $data['endpoint']))->delete();

        return response()->json(['ok' => true]);
    }

    public function ujiNotifikasi(Request $request, Push $push)
    {
        $jumlah = $request->user()->isCoach()
            ? $push->kirim($request->user(), config('app.name'), 'Notifikasi di HP ini sudah jalan.')
            : $push->kirim($request->user(), 'Ini contoh alarmnya', 'Bunyinya diulang sampai kamu buka atau tutup.', lain: ['tag' => 'alarm-contoh', 'alarm' => true, 'ttl' => 120]);

        return response()->json(['terkirim' => $jumlah], $jumlah > 0 ? 200 : 503);
    }
}
