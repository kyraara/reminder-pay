<?php

return [

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'model_cadangan' => env('GEMINI_MODEL_CADANGAN', 'gemini-3.1-flash-lite'),
        'batas_harian' => 30, // per orang, supaya kuota gratis tidak habis
    ],

    'vapid' => [
        'subject' => env('VAPID_SUBJECT', env('APP_URL')),
        'public' => env('VAPID_PUBLIC_KEY'),
        'private' => env('VAPID_PRIVATE_KEY'),
    ],
];
