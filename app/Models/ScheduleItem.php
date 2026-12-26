<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ScheduleItem extends Model
{
    use SoftDeletes;

    public const KINDS = [
        'sarapan' => 'Sarapan',
        'makan_siang' => 'Makan siang',
        'makan_malam' => 'Makan malam',
        'camilan' => 'Camilan',
        'olahraga' => 'Olahraga',
        'timbang' => 'Timbang badan',
        'lainnya' => 'Lainnya',
    ];

    public const DAYS = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['days' => 'array', 'alarm' => 'boolean'];
    }

    public function checks(): HasMany
    {
        return $this->hasMany(Check::class);
    }

    public function alarms(): HasMany
    {
        return $this->hasMany(Alarm::class);
    }

    /** @param array<int> $days */
    public static function daysLabel(array $days): string
    {
        sort($days);

        if (count($days) === 1) {
            return 'Setiap '.[1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][$days[0]];
        }

        return match ($days) {
            [1, 2, 3, 4, 5, 6, 7] => 'Setiap hari',
            [1, 2, 3, 4, 5] => 'Senin sampai Jumat',
            [6, 7] => 'Akhir pekan',
            default => implode(', ', array_map(fn ($d) => self::DAYS[$d], $days)),
        };
    }
}
