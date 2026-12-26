@props(['nama', 'ukuran' => 24])
@php static $versi; $versi ??= filemtime(public_path('ikon/ikon.svg')); @endphp
@if ($nama === 'cek')<svg width="{{ $ukuran }}" height="{{ $ukuran }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.500" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5.500 12.500l4 4L18.500 7.500"/></svg>
@else<svg {{ $attributes->class('i') }} width="{{ $ukuran }}" height="{{ $ukuran }}" aria-hidden="true"><use href="/ikon/ikon.svg?v={{ $versi }}#{{ $nama }}"/></svg>@endif
