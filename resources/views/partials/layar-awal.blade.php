{{-- Gambar pembuka iPhone. Tanpa ini, iPhone menampilkan layar hitam sebelum aplikasinya siap. Cuma dibaca waktu dipasang ke layar utama. --}}
@if (str_contains((string) request()->userAgent(), 'iPhone'))
@foreach ([[440, 956, 3], [430, 932, 3], [428, 926, 3], [420, 912, 3], [414, 896, 3], [414, 896, 2], [402, 874, 3], [393, 852, 3], [390, 844, 3], [375, 812, 3], [414, 736, 3], [375, 667, 2], [320, 568, 2]] as [$w, $h, $x])
@foreach (['siang' => 'light', 'malam' => 'dark'] as $waktu => $tema)
    <link rel="apple-touch-startup-image" media="(device-width: {{ $w }}px) and (device-height: {{ $h }}px) and (-webkit-device-pixel-ratio: {{ $x }}) and (orientation: portrait) and (prefers-color-scheme: {{ $tema }})" href="/ikon/awal/{{ $waktu }}-{{ $w * $x }}x{{ $h * $x }}.png">
@endforeach
@endforeach
@endif
