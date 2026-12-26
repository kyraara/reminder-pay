@php
    use App\Support\Angka;
    $aku = ! auth()->user()->isCoach();
    $siapa = $aku ? 'kamu' : $member->name;
    $tanggal = $senin->isSameMonth($minggu) ? $senin->day.' sampai '.$minggu->translatedFormat('j F') : $senin->translatedFormat('j F').' sampai '.$minggu->translatedFormat('j F');
@endphp
<x-layout judul="Cerita minggu ini" :nav="false" jenis="penuh">
    <a class="kaca ikon tutup-cerita" href="{{ $aku ? route('progres') : route('pantau') }}" aria-label="Tutup"><x-ikon nama="tutup"/></a>
    <div class="cerita" data-cerita tabindex="0" role="region" aria-label="Geser untuk melanjutkan">
        <section><p class="tebal">{{ $tanggal }}</p><h1>Seminggu {{ $siapa }}</h1><p>Geser ke samping.</p></section>
        <section><p class="tebal">Jadwal yang beres</p><p class="angka-cerita">{{ $beres }}</p><p>{{ $istirahat ? "Dengan $istirahat hari istirahat, dan itu juga bagian dari programnya." : 'Yang belum sempat, tidak apa-apa.' }}</p><x-minggu :ringkasan="$harian"/></section>
        @if ($terbaik)<section><p class="tebal">Hari terbaik</p><h2>{{ $terbaik->translatedFormat('l') }}</h2><p>{{ $hasilTerbaik['done'] === $hasilTerbaik['total'] ? 'Semua '.$hasilTerbaik['total'].' jadwalnya beres.' : $hasilTerbaik['done'].' dari '.$hasilTerbaik['total'].' jadwal beres.' }}</p></section>@endif
        @if ($foto->isNotEmpty())<section><p class="tebal">{{ $jumlahFoto }} foto makan</p><div class="foto-cerita n{{ $foto->count() }}">@foreach ($foto as $m)<img src="{{ route('foto.lihat', [$m, 'kecil']) }}" alt="{{ $m->judul() }}">@endforeach</div></section>@endif
        @if ($gelas || $gelasCoach || $jalanCoach)<section><p class="tebal">Minum</p><p class="angka-cerita">{{ $gelas }} gelas</p>
            @if ($gelasCoach || $jalanCoach)<p>{{ $aku ? $coach : 'Kamu' }} ikut {{ collect([$gelasCoach ? "minum $gelasCoach gelas" : null, $jalanCoach ? "jalan kaki $jalanCoach hari" : null])->filter()->implode(' dan ') }}.</p>@endif</section>@endif
        @if ($tren)<section><p class="tebal">Berat badan</p><h2>{{ ['turun' => 'Pelan‑pelan turun', 'naik' => 'Sedikit naik', 'stabil' => 'Stabil'][$tren] }}</h2><p>{{ ['turun' => 'Pelan itu yang bertahan lama.', 'naik' => 'Naik turun itu wajar. Yang dilihat bulanan, bukan mingguan.', 'stabil' => 'Badan juga butuh waktu menyesuaikan.'][$tren] }}</p></section>@endif
        <section><h2>{{ $aku ? 'Lanjut minggu depan, ya' : 'Kasih semangat, yuk' }}</h2><div class="baris"><a class="tombol" href="{{ $aku ? route('hari-ini') : route('pesan') }}">{{ $aku ? 'Ke hari ini' : 'Tulis pesan' }}</a></div></section>
    </div>
    <div class="titik-cerita" aria-hidden="true"></div>
</x-layout>
