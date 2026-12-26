<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reminder extends Model
{
    public const CONDITIONS = [
        'selalu' => 'Selalu kirim',
        'belum_sarapan' => 'Kalau belum sarapan',
        'belum_makan_siang' => 'Kalau belum makan siang',
        'belum_makan_malam' => 'Kalau belum makan malam',
        'belum_olahraga' => 'Kalau belum olahraga',
        'air_kurang' => 'Kalau minumnya masih kurang',
        'belum_catat' => 'Kalau hari ini belum mencatat apa pun',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['days' => 'array', 'active' => 'boolean'];
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_id');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_id');
    }
}
