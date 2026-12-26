@php
    use App\Support\Angka;
    $kini = $berat ? end($berat)['rata'] : null;
    $minggu = \App\Support\TargetAman::perkiraanMinggu($kini, $target ? (float) $target : null);
    $cukup = count($berat) > 1;
    if ($cukup) {
        $beda = round($kini - $berat[0]['rata'], 1);
        $lama = max(1, (int) round(\Carbon\Carbon::parse($berat[0]['tgl'])->diffInWeeks(\Carbon\Carbon::parse(end($berat)['tgl']))));
        $arah = abs($beda) < .3 ? 'Stabil' : ($beda < 0 ? 'Turun pelan' : 'Sedikit naik');
        $tren = abs($beda) < .3 ? "Stabil selama $lama minggu." : ($beda < 0 ? 'Turun ' : 'Naik ').Angka::kg(abs($beda))." kg dalam $lama minggu.";
    }
@endphp
<x-layout judul="Progres" :jenis="$cukup ? 'sedang bergrafik' : 'sedang'">
    <x-slot:atas>
        <div class="angka">
            <p class="tebal">{{ $kini ? 'Berat, rata-rata 7 hari' : 'Berat badan' }}</p>
            @if ($kini && $sembunyi)<p class="raksasa kata">{{ $arah ?? 'Tercatat' }}</p>@elseif ($kini)<p class="raksasa">{{ Angka::kg($kini) }} kg</p>@endif
            <p>{{ $sembunyi && $cukup ? "Dalam $lama minggu terakhir." : $tren ?? ($kini ? 'Bukitnya muncul setelah timbang berikutnya.' : 'Belum ada catatan. Mulai kapan saja kamu siap.') }}</p>
            <a class="kaca tombol bening" href="{{ route('catat') }}#berat">Catat berat</a>
        </div>
        @if ($cukup)<x-grafik-berat :berat="$berat" :target="$target" :sembunyi="$sembunyi"/>@endif
    </x-slot:atas>
    @if ($terlaluCepat)
        <div class="kabar hati"><p>Beratmu turun lebih dari 1 kg dalam seminggu. Itu terlalu cepat. Makan yang cukup dulu, dan kalau masih berlanjut tanyakan ke dokter.</p></div>
    @endif
    <section>
        <h2>Minggu ini</h2>
        <p class="redup">Makin tinggi mataharinya, makin banyak jadwal yang beres.</p>
        <x-minggu :ringkasan="$mingguIni"/>
        @foreach ($sorotan as [$warna, $judul, $ket])<div class="kartu {{ $warna }}"><p class="tebal">{{ $judul }}</p><p class="kecil">{{ $ket }}</p></div>@endforeach
    </section>
    @unless (\App\Support\Cerita::kosong($cerita))
    <a class="kartu kuning ajak-cerita" href="{{ route('cerita') }}"><x-ikon nama="cerita" ukuran="34"/><span><b class="tebal">Cerita minggumu</b><span class="kecil">Foto, hari terbaik, dan minumnya</span></span></a>
    @endunless
    <section>
        <h2>Empat minggu terakhir</h2>
        <x-kalender :ringkasan="$ringkasan"/>
    </section>
    @if ($cukup)
    <section>
        <h2>Catatan berat</h2>
        @if ($sembunyi)<p>Angkanya disembunyikan. Yang kelihatan cuma arahnya.</p>
        @elseif ($minggu && ! $terlaluCepat)
            <p>Target {{ Angka::kg($target) }} kg. Dengan laju aman setengah kilo per minggu, kira-kira {{ $minggu }} minggu lagi.</p>
        @elseif ($target && $kini && $kini <= $target)
            <p>Target {{ Angka::kg($target) }} kg sudah tercapai. Sekarang tinggal menjaganya.</p>
        @endif
        <x-angka-berat :berat="$berat" :sembunyi="$sembunyi"/>
        <label class="saklar"><b>Sembunyikan angka berat</b><small>Kalau angkanya bikin kepikiran, lihat arahnya saja.</small><input type="checkbox" role="switch" data-pilihan="hide_weight" data-segarkan @checked($sembunyi) autocomplete="off"></label>
    </section>
    @endif
</x-layout>
