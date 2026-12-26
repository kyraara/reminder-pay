<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Message extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_reminder' => 'boolean', 'read_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Message $m) => $m->audio && Storage::delete($m->audio));
    }

    /** Teks untuk ringkasan dan notifikasi. */
    public function ringkas(): string
    {
        return $this->audio ? 'Pesan suara, '.$this->audio_seconds.' detik' : $this->body;
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_id');
    }

    public function scopeBetween(Builder $query, User $a, User $b): void
    {
        $query->where(fn ($q) => $q
            ->where(fn ($q) => $q->where('from_id', $a->id)->where('to_id', $b->id))
            ->orWhere(fn ($q) => $q->where('from_id', $b->id)->where('to_id', $a->id)));
    }
}
