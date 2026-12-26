@props(['ringkasan'])
@php
    $hari = array_values(\App\Models\ScheduleItem::DAYS);
    $data = collect($ringkasan)->values();
    $teks = $data->map(fn ($h, $i) => $h['istirahat'] ? "{$hari[$i]} istirahat" : "{$hari[$i]} {$h['done']} dari {$h['total']}")->implode(', ');
@endphp
<svg class="minggu" viewBox="0 0 350 122" role="img" aria-label="Jadwal beres minggu ini: {{ $teks }}">
    <path class="ufuk" d="M2 88H348"/>
    @foreach ($hari as $i => $nama)
        @php $x = 25 + 50 * $i; $h = $data[$i] ?? null; $kini = $i === $data->count() - 1; $y = $h && $h['total'] ? 84 - 60 * min(1, $h['done'] / $h['total']) : null; @endphp
        @if ($y !== null)
            @if ($y < 62)<path class="tangkai" d="M{{ $x }} 82V{{ $y + 19 }}"/>@endif
            <circle @class(['kini' => $kini]) style="--i:{{ $i }};--dari:{{ round(88 - $y) }}px" cx="{{ $x }}" cy="{{ $y }}" r="15"/><text class="nilai" style="--i:{{ $i }};--dari:{{ round(88 - $y) }}px" x="{{ $x }}" y="{{ $y + 5.5 }}">{{ $h['done'] }}</text>
        @endif
        @if ($h['istirahat'] ?? false)<svg x="{{ $x - 14 }}" y="54" width="28" height="28"><x-ikon nama="istirahat" ukuran="28"/></svg>@endif
        <text @class(['kini' => $kini]) x="{{ $x }}" y="116">{{ $nama }}</text>
    @endforeach
</svg>
