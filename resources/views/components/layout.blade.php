@props(['judul', 'tajuk' => null, 'sub' => null, 'nav' => true, 'jenis' => 'kecil', 'items' => null, 'lebar' => false, 'teman' => null, 'kabar' => null])
@php
    use App\Support\Langit;
    $aset = fn ($f) => "/$f?v=".filemtime(public_path($f));
    $user = auth()->user();
    $fase = Langit::fase();
    $coach = $user?->isCoach();
    $bertanya = $user && ($nav || request()->routeIs('cerita', 'kunci')); // halaman yang ikut menunggu alarm dan pesan
    $menu = $coach
        ? [['pantau', 'Pantau', 'pantau'], ['jadwal', 'Jadwal', 'jadwal'], ['pesan', 'Pesan', 'pesan']]
        : [['hari-ini', 'Hari ini', $fase === 'malam' ? 'malam' : 'hari'], ['progres', 'Progres', 'progres'], ['menu', 'Tanya', 'tanya']];
    $utama = $coach ? ['pengingat', 'Kirim pengingat', 'lonceng'] : ['catat', 'Foto makanan atau catat', 'kamera'];
@endphp
<!DOCTYPE html>
<html lang="id" data-langit="{{ $fase }}">
<head>
    <meta charset="utf-8">
    {{-- Harus di sini dan bukan di app.css, karena browser membacanya sebelum berkas CSS selesai dimuat. --}}
    <style>html { background: {{ Langit::WARNA[$fase] }}; } @@media (prefers-reduced-motion: no-preference) { @@view-transition { navigation: auto; } }</style>
    <meta name="color-scheme" content="{{ $fase === 'malam' ? 'dark' : 'light' }}">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <title>{{ $judul }} | {{ config('app.name') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ Langit::WARNA[$fase] }}">
    <meta name="robots" content="noindex">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Reminder">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/ikon/192.png">
    <link rel="apple-touch-icon" href="/ikon/apple.png">
    @include('partials.layar-awal')
    <link rel="preload" href="/fonts/jakarta.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ $aset('app.css') }}">
    <script src="{{ $aset('app.js') }}" defer></script>
</head>
<body @class(['tanpa-nav' => ! $nav]) data-vapid="{{ $user ? config('langit.vapid.public') : '' }}" @if ($user?->pin && $nav) data-pin @endif @if ($user && ! $coach) data-anggota @endif @if ($bertanya) data-siapa="{{ $user->id }}" data-kabar="{{ $kabar ? json_encode($kabar) : '' }}" @endif>
@if ($jenis === 'penuh')
    <x-langit :jenis="$nav || request()->routeIs('cerita') ? 'penuh' : 'penuh pojok'" :fase="$fase"/>
    <main class="ruang">
        @if ($nav)<div class="atas"><div><h1>{{ $tajuk ?? $judul }}</h1>@if ($sub)<p>{{ $sub }}</p>@endif</div><x-pojok :belum-dibaca="$belumDibaca"/></div>@endif
        {{ $slot }}
    </main>
@else
    <header class="kepala {{ $jenis }}">
        <x-langit data-tetap="langit" :jenis="$jenis" :fase="$fase" :items="$items" :teman="$teman"/>
        <div class="atas"><div><h1>{{ $tajuk ?? $judul }}</h1>@if ($sub)<p>{{ $sub }}</p>@endif</div>@if ($nav)<x-pojok :belum-dibaca="$belumDibaca"/>@endif</div>
        {{ $atas ?? '' }}
    </header>
    <main class="lembar"><div @class(['isi', 'lebar' => $lebar])>{{ $slot }}</div></main>
@endif
@if ($nav)
    <nav class="nav" aria-label="Menu utama">
        {{-- Lensanya dibuat di app.js dari salinan menu ini. Tanpa JavaScript, menunya tetap tautan biasa. --}}
        <div class="kapsul" data-menu-kaca><div class="kaca badan" data-lensa></div><ul>
            @foreach ($menu as [$route, $label, $ikon])
                <li><a href="{{ route($route) }}" draggable="false" @if (request()->routeIs($route)) aria-current="page" @endif><x-ikon :nama="$ikon"/>{{ $label }}
                    @if ($route === 'pesan')<x-lencana :jumlah="$belumDibaca"/>@endif</a></li>
            @endforeach
        </ul></div>
        <a class="bulat" href="{{ route($utama[0]) }}" @unless ($coach) data-catat aria-haspopup="dialog" @endunless aria-label="{{ $utama[1] }}" @if (request()->routeIs($utama[0])) aria-current="page" @endif><x-ikon :nama="$utama[2]" ukuran="28"/></a>
    </nav>
    @unless ($coach)@include('partials.kamera')@endunless
    @include('partials.lihat-foto')
@endif
@if ($bertanya && ! $coach)@include('partials.alarm')@endif
<div class="toast" role="status" @if (! session('ok')) hidden @endif>{{ session('ok') }}</div>
</body>
</html>
