<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu alarm untuk satu jadwal di satu hari. */
class Alarm extends Model
{
    public const JEDA_MENIT = 10;

    public const MAKSIMAL = 3;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['next_at' => 'datetime'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ScheduleItem::class, 'schedule_item_id');
    }

    public function masihBunyi(): bool
    {
        return $this->rings < self::MAKSIMAL;
    }
}
