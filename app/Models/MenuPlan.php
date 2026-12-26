<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Menu yang dipilih Pay Pay untuk satu waktu makan di satu hari. */
class MenuPlan extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ingredients' => 'array'];
    }
}
