<?php

namespace App\Support;

class Angka
{
    /** 62.0 menjadi "62", 61.5 menjadi "61,5". */
    public static function kg(float|string $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 1, ',', '.'), '0'), ',');
    }

    /** "07:00" menjadi "07.00". */
    public static function jam(string $time): string
    {
        return str_replace(':', '.', substr($time, 0, 5));
    }

    public static function ml(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }
}
