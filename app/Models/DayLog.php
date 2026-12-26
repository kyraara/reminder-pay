<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DayLog extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['rest' => 'boolean', 'walked' => 'boolean'];
    }
}
