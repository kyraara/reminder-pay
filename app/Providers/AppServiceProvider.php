<?php

namespace App\Providers;

use App\Models\Message;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Di balik ngrok atau hosting, tautan harus tetap https.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceHttps();
        }

        // Tanpa ini, `php artisan serve` di Windows membuang lokasi openssl.cnf yang dibutuhkan notifikasi.
        ServeCommand::$passthroughVariables[] = 'OPENSSL_CONF';

        View::composer('components.layout', function ($view) {
            $user = auth()->user();
            $view->with('belumDibaca', $user ? Message::where('to_id', $user->id)->whereNull('read_at')->count() : 0);
        });
    }
}
