@php
    $malam = ($fase ?? \App\Support\Langit::fase()) === 'malam';
    $huruf = fn ($t) => mb_strlen($t) > 24 ? 'panjang' : (mb_strlen($t) > 12 ? 'sedang' : '');
@endphp
<div class="tengah">
    @if ($malam && ! isset($berikut['istirahat']))
        <p class="besar">{{ $kemajuan['kalimat'] }}</p>
        <p>{{ $berikut['item'] ? "Berikutnya {$berikut['judul']}. {$berikut['waktu']}." : $berikut['waktu'].'.' }}</p>
    @else
        <p @class(['besar', $huruf($berikut['judul'])])>{{ $berikut['judul'] }}</p>
        <p>{{ $berikut['waktu'] }}</p>
    @endif
</div>
@unless ($malam && $berikut['lama'])
<div class="kaca panel">
    <div><p class="tebal">{{ $berikut['ide'] }}</p><p class="kecil">{{ $berikut['ket'] }}</p></div>
    <div class="baris">
        @if (isset($berikut['istirahat']))<form class="tumbuh" method="post" action="{{ route('istirahat') }}">@csrf<button class="tombol lebar-penuh" name="hari" value="0">Lanjut lagi</button></form>
        @elseif ($berikut['aksi'])<a class="tombol tumbuh" href="{{ $berikut['aksi'][1] }}" @if ($berikut['lain']) data-catat="{{ $berikut['item']->kind }}" @endif>{{ $berikut['aksi'][0] }}</a>
        @else<button class="tombol tumbuh" type="button" data-beres="{{ $berikut['item']->id }}">Tandai beres</button>@endif
        @if ($berikut['lain'])<a class="tombol bening" href="{{ $berikut['lain'][1] }}">{{ $berikut['lain'][0] }}</a>@endif
    </div>
</div>
@endunless
