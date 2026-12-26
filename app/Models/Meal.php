<?php

namespace App\Models;

use App\Http\Controllers\CatatController;
use App\Support\Foto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Meal extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['shared' => 'boolean', 'hearted_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Meal $meal) => $meal->photo && Foto::hapus($meal->photo));
    }

    /** Pemiliknya melihat semua. Pendamping hanya melihat yang dibagikan. */
    public function scopeUntuk(Builder $query, User $orang): void
    {
        $pemilik = $orang->member();
        $query->where('user_id', $pemilik->id);
        if ($orang->isCoach()) {
            $query->where(fn (Builder $q) => $q->where('shared', true)
                ->when($pemilik->profile?->share_meals, fn (Builder $q) => $q->orWhereNull('shared')));
        }
    }

    public function judul(): string
    {
        return filled($this->description) ? $this->description : $this->waktuMakan();
    }

    public function waktuMakan(): string
    {
        return CatatController::SLOT[$this->slot];
    }

    /** "Makan siang, 12.10", atau tanpa nama waktunya kalau sudah jadi judul. */
    public function keterangan(): string
    {
        return (filled($this->description) ? $this->waktuMakan().', ' : 'Jam ').$this->created_at->format('H.i');
    }
}
