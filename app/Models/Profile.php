<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['water_target_ml' => 2000, 'water_alarm' => true, 'hide_weight' => false];

    protected function casts(): array
    {
        return [
            'has_condition' => 'boolean',
            'doctor_ok' => 'boolean',
            'share_weight' => 'boolean',
            'share_meals' => 'boolean',
            'share_mood' => 'boolean',
            'ai_enabled' => 'boolean',
            'water_alarm' => 'boolean',
            'hide_weight' => 'boolean',
            'onboarded_at' => 'datetime',
        ];
    }

    public function isAdult(): bool
    {
        // Pakai selisih tahun yang paling ketat, karena tanggal lahirnya tidak disimpan.
        return $this->birth_year !== null && now()->year - $this->birth_year > 18;
    }

    /** Ada kondisi kesehatan, tapi belum dibicarakan dengan dokter. */
    public function needsDoctor(): bool
    {
        return $this->has_condition && ! $this->doctor_ok;
    }

    public function mayUseAi(): bool
    {
        return $this->ai_enabled && $this->isAdult() && ! $this->needsDoctor();
    }
}
