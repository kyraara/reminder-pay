<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Tautan daftar sekali pakai. Yang disimpan hanya hash-nya, jadi tautannya tidak bisa dibaca ulang dari database. */
class Invite extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'used_at' => 'datetime'];
    }

    /** Buat tautan baru. Tautan lama untuk peran yang sama langsung hangus. */
    public static function buat(string $role, int $jam): string
    {
        self::where('role', $role)->whereNull('used_at')->delete();
        $token = Str::random(40);
        self::create(['role' => $role, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addHours($jam)]);

        return route('daftar', $token);
    }

    /** Undangan yang masih berlaku, atau null. */
    public static function cari(string $token): ?self
    {
        $invite = self::where('token_hash', hash('sha256', $token))->whereNull('used_at')->where('expires_at', '>', now())->first();

        return $invite && User::where('role', $invite->role)->doesntExist() ? $invite : null;
    }
}
