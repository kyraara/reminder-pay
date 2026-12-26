@props(['jenis' => 'kecil', 'fase', 'items' => null, 'teman' => null])
@php
    use App\Support\Langit;
    // Digambar selebar 2400 lalu ditengahkan, jadi tidak melar di layar lebar. Tengah layar ada di x = 195.
    $bukit = fn (int $y, int $a, int $geser) => 'M'.(-1005 - $geser)." {$y}".str_repeat("c65 -$a 135 -$a 200 0s135 $a 200 0", 7).'V1200H-1500Z';
    $malam = $fase === 'malam';
    $dasar = strtok($jenis, ' ');
    $besar = $jenis === 'besar';
    $busur = $besar && $items && ! $malam ? Langit::busur($items, now()) : null;
    $diPojok = str_contains($jenis, 'pojok'); // supaya tidak tertimpa formulir masuk dan daftar
    [$x, $y] = $busur['surya'] ?? match ($diPojok ? 'pojok' : $dasar) { 'pojok' => [322, 66], 'besar' => [292, 176], 'penuh' => [300, 160], 'sedang' => [300, 128], 'tinggi' => [240, 88], default => [236, 60] };
    [$r, $lingkar] = $dasar === 'kecil' ? [22, [160, 112, 72, 40]] : [$dasar === 'tinggi' ? 24 : ($malam && ! $diPojok ? 40 : 30), [250, 182, 118, 62]];
    $bintang = $besar && $items && $malam ? Langit::bintang($items->count()) : [];
    $selesai = $items?->where('done', true)->count();
    $dari = fn (float $px) => 'left:calc(50% + '.round($px - 195, 1).'px)';
    // Awan melanjutkan perjalanannya waktu pindah halaman, karena posisinya dihitung dari jam, bukan dari halaman dibuka.
    $mulai = fn (int $lama, float $geser = 0) => '--lama:'.$lama.'s;--mulai:-'.round(fmod(microtime(true) + $lama * $geser, $lama), 2).'s';
    $awan = match (true) {
        $malam => [],
        $dasar === 'kecil' => [[18, 44, 90, .4]],
        str_contains($jenis, 'bergrafik') => [[204, 72, 110, .1], [232, 48, 160, .6]], // di bawah angka berat
        default => [[92, 78, 110, 0], [132, 54, 170, .3], [106, 66, 110, .5], [84, 46, 170, .8]],
    };
    $terbit = $besar && $items && Langit::baruBerganti($fase);
@endphp
<div {{ $attributes->class(['langit', $jenis, 'terbit' => $terbit]) }}>
    <svg class="angkasa" viewBox="-1005 0 2400 700" width="2400" height="700" aria-hidden="true">
        <g class="cakram">@foreach ($lingkar as $i => $rr)<circle class="l{{ $i + 1 }}" cx="{{ $x }}" cy="{{ $y }}" r="{{ $rr }}"/>@endforeach
        <circle class="surya" cx="{{ $x }}" cy="{{ $y }}" r="{{ $r }}"/>
        @if ($malam)
            <g class="kawah" transform="translate({{ $x }} {{ $y }}) scale({{ $r / 42 }})"><circle cx="-12" cy="-12" r="8"/><circle cx="12" cy="10" r="11"/><circle cx="-10" cy="20" r="5"/></g>
        @endif
        </g>
        @if ($busur)
            <path class="jalur" d="M30 330A165 190 0 0 1 360 330" stroke-dasharray="1 8"/>
            <path class="jalur lewat" pathLength="1" d="M30 330A165 190 0 0 1 {{ $x }} {{ $y }}"/>
            <circle class="surya cakram" cx="{{ $x }}" cy="{{ $y }}" r="{{ $r }}"/>
        @endif
    </svg>
    <i class="denyut" style="{{ $dari($x) }};top:{{ $y }}px;--r:{{ $r * 2 }}px"></i>
    @foreach ($awan as [$atas, $lebar, $lama, $geser])<svg class="awan" style="top:{{ $atas }}px;--diam:{{ $geser * 100 + 4 }}vw;{{ $mulai($lama, $geser) }}" width="{{ $lebar }}" height="{{ round($lebar * .48) }}" viewBox="0 0 78 37" aria-hidden="true"><path d="M11 37a11 11 0 0 1 0-22h9a14 14 0 0 1 27-2 14 14 0 0 1 6 2h14a11 11 0 0 1 0 22z"/></svg>@endforeach
    @if ($malam)
        @foreach ([[24, 130], [136, 118], [360, 292], [196, 98], [-90, 60], [-240, 150], [-420, 90], [470, 80], [560, 190]] as [$a, $b])@if ($dasar !== 'sedang' || $a < 0 || $a > 240)<i class="kerlip" style="{{ $dari($a) }};top:{{ $b }}px;animation-delay:-{{ $loop->index * 1.3 }}s"></i>@endif @endforeach
        @unless ($dasar === 'kecil')<i class="jatuh" style="{{ $mulai(17) }}"></i>@endunless
    @elseif ($fase !== 'siang' && ! in_array($dasar, ['kecil', 'tinggi']))
        <div class="burung" style="{{ $mulai(64) }}" aria-hidden="true">@foreach ([[20, 4, 26], [2, 15, 19], [42, 18, 17]] as [$a, $b, $lebar])<svg style="left:{{ $a }}px;top:{{ $b }}px" width="{{ $lebar }}" height="{{ round($lebar / 2) }}" viewBox="0 0 26 13"><path d="M2 9q6-7 11 0 5-7 11 0"/></svg>@endforeach</div>
    @endif
    <svg class="bukit" viewBox="-1005 0 2400 1000" width="2400" height="1000" aria-hidden="true">
        <path class="b1" d="{{ $bukit(46, 34, 40) }}"/><path class="b2" d="{{ $bukit(104, 38, 250) }}"/><path class="b3" d="{{ $bukit(172, 32, 130) }}"/>
    </svg>
    @if ($malam && in_array($dasar, ['besar', 'penuh']))@foreach ([[38, 18, 7], [118, 40, 9], [236, 6, 11], [338, 34, 8]] as [$a, $b, $lama])<i class="kunang" style="{{ $dari($a) }};--b:{{ $b }}px;{{ $mulai($lama) }}"></i>@endforeach @endif
    @if ($teman)<div class="bintang-teman" style="{{ $dari($malam ? 196 : 26) }}"><svg width="30" height="30" viewBox="-15 -15 30 30" aria-hidden="true"><path d="M0-15c2 9 6 13 15 15-9 2-13 6-15 15-2-9-6-13-15-15 9-2 13-6 15-15z"/></svg><span class="kecil">{{ $teman }}</span></div>@endif
    @if ($busur || $bintang)
    <svg class="angkasa" viewBox="-1005 0 2400 700" width="2400" height="700" role="img" aria-label="{{ $selesai }} dari {{ $items->count() }} jadwal sudah beres" data-tanda>
        @if ($bintang)<polyline class="rasi" points="{{ implode(' ', array_map(fn ($p) => implode(',', $p), $bintang)) }}"/>@endif
        @foreach ($items as $i => $item)
            @php [$a, $b] = $bintang[$i] ?? $busur['titik'][$i]; @endphp
            <g style="--i:{{ $i }}" transform="translate({{ $a }} {{ $b }})"><g @class([$bintang ? 'bintang' : 'titik', 'jadi' => $item->done]) data-titik="{{ $item->id }}">
                @if ($bintang)<path d="M0-15c2 9 6 13 15 15-9 2-13 6-15 15-2-9-6-13-15-15 9-2 13-6 15-15z"/>@else<circle r="12"/><path d="M-4.500.500-1.500 3.500 4.500-3.500"/>@endif
            </g></g>
        @endforeach
    </svg>
    @endif
</div>
