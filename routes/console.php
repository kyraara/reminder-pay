<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Dijalankan langsung di dalam proses cron, tidak lewat Schedule::command, karena hosting bersama
// sering mematikan proc_open. Kalau itu terjadi, alarmnya tidak pernah terkirim.
$jalankan = fn (string $perintah) => Schedule::call(fn () => Artisan::call($perintah))->name($perintah);

$jalankan('pengingat:kirim')->everyMinute()->withoutOverlapping(5);
$jalankan('cadangan:buat')->dailyAt('02:30');
$jalankan('langit:bersihkan-foto')->dailyAt('03:30');
$jalankan('cerita:kabari')->weeklyOn(0, '19:00');
