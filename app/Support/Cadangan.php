<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/** Salinan isi database, dan unduhan data milik Pay Pay. */
class Cadangan
{
    private const FOLDER = 'cadangan';

    private const SIMPAN = 14;

    /** Urut dari induk ke anak. */
    private const TABEL = ['users', 'profiles', 'schedule_items', 'checks', 'alarms', 'menu_plans', 'weights', 'day_logs', 'meals', 'reminders', 'messages', 'push_subscriptions', 'invites'];

    public static function buat(): string
    {
        $isi = ['dibuat' => now()->toIso8601String(), 'tabel' => []];
        foreach (self::TABEL as $tabel) {
            $isi['tabel'][$tabel] = DB::table($tabel)->orderBy('id')->get()->all();
        }
        $nama = self::FOLDER.'/'.now()->format('Y-m-d-His').'.json.gz';
        if (! Storage::put($nama, gzencode(json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 9))) {
            throw new RuntimeException('Cadangan tidak bisa ditulis. Cek izin folder storage.');
        }
        Storage::delete(array_slice(self::daftar(), self::SIMPAN));

        return $nama;
    }

    /** @return array<string> yang terbaru di depan */
    public static function daftar(): array
    {
        return collect(Storage::files(self::FOLDER))->filter(fn ($f) => str_ends_with($f, '.json.gz'))->sortDesc()->values()->all();
    }

    /** Ganti seluruh isi database dengan isi cadangan. */
    public static function pulihkan(string $nama): void
    {
        $isi = json_decode((string) @gzdecode((string) Storage::get($nama)), true);
        if (! is_array($isi['tabel'] ?? null)) {
            throw new RuntimeException('Berkas cadangannya tidak bisa dibaca.');
        }
        Schema::withoutForeignKeyConstraints(fn () => DB::transaction(function () use ($isi) {
            foreach (array_reverse(self::TABEL) as $tabel) {
                DB::table($tabel)->delete();
            }
            foreach (self::TABEL as $tabel) {
                foreach (array_chunk($isi['tabel'][$tabel] ?? [], 200) as $baris) {
                    DB::table($tabel)->insert($baris);
                }
            }
        }));
    }

    /** Semua catatan Pay Pay dalam satu ZIP, termasuk fotonya. Mengembalikan alamat berkas sementara. */
    public static function unduhan(User $member): string
    {
        $bersih = fn ($baris) => $baris->map(fn ($b) => $b->makeHidden(['id', 'user_id', 'schedule_item_id', 'updated_at', 'deleted_at', 'photo', 'audio']))->values();
        $jadwal = $member->scheduleItems()->withTrashed()->with('checks')->orderBy('time')->get();
        $meals = $member->meals()->orderBy('id')->get();
        $data = [
            'diunduh' => now()->toIso8601String(),
            'nama' => $member->name,
            'profil' => $member->profile?->makeHidden(['id', 'user_id', 'updated_at']),
            'jadwal' => $jadwal->map(fn ($i) => $i->only(['title', 'kind', 'time', 'days']) + ['selesai_pada' => $i->checks->pluck('date')->sort()->values()]),
            'makan' => $meals->map(fn ($m) => $m->only(['date', 'slot', 'description', 'portion']) + ['foto' => $m->photo ? "foto/{$m->date}-{$m->id}.jpg" : null]),
            'berat' => $bersih($member->weights()->orderBy('date')->get()),
            'harian' => $bersih($member->dayLogs()->orderBy('date')->get()),
            'menu' => $bersih($member->menuPlans()->orderBy('date')->get()),
        ];
        $tujuan = tempnam(sys_get_temp_dir(), 'data');
        $zip = new ZipArchive;
        if ($zip->open($tujuan, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            throw new RuntimeException('ZIP tidak bisa dibuat.');
        }
        $zip->addFromString('data.json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        foreach ($meals->whereNotNull('photo') as $m) {
            $berkas = Foto::berkas($m->photo, 'besar');
            if (Storage::exists($berkas)) {
                $zip->addFile(Storage::path($berkas), "foto/{$m->date}-{$m->id}.jpg");
            }
        }
        $zip->close();

        return $tujuan;
    }
}
