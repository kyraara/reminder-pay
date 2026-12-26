@php
    use App\Support\Angka; use App\Http\Controllers\CatatController as C;
    $k = \App\Http\Controllers\HariIniController::kemajuan($items);
    $gelas = (int) ceil($profile->water_target_ml / 250);
@endphp
<x-layout :judul="$member->name.' hari ini'" :sub="now()->translatedFormat('l, H.i')" jenis="besar" :items="$items" :lebar="true">
    <x-slot:atas>
        <div class="bingkai"><div class="tengah">
            <p @class(['besar', 'sedang' => $istirahat || mb_strlen($k['kalimat']) > 14])>{{ $istirahat ? 'Lagi istirahat' : $k['kalimat'] }}</p>
            <p>Minum {{ Angka::kg($air / 250) }} dari {{ $gelas }} gelas</p>
        </div></div>
        @if ($foto)<x-foto :meal="$foto" besar/>@endif
        <form class="kaca panel" data-tetap="tulis" method="post" action="{{ route('pesan') }}">
            @csrf
            <div class="pilihan geser" data-contoh="#body" role="group" aria-label="Contoh pesan">
                @foreach (['Bangga sama kamu hari ini', 'Udah makan belum?', 'Jalan sore bareng yuk', 'Istirahat dulu ya'] as $c)<label><input type="radio" name="contoh" value="{{ $c }}"><span>{{ $c }}</span></label>@endforeach
            </div>
            <div class="sebaris"><label class="sr" for="body">Pesan</label><textarea id="body" name="body" rows="1" maxlength="500" required placeholder="Pesan buat {{ $member->name }}"></textarea><button class="kirim" aria-label="Kirim ke {{ $member->name }}"><x-ikon nama="kirim"/></button></div>
        </form>
    </x-slot:atas>

    @if ($mesinMati)<div class="kabar hati penuh"><p>Mesin pengingat di server lagi berhenti, jadi alarm dan pengingat tidak sampai kalau aplikasinya tertutup. Cek menu Cron Jobs di cPanel.</p></div>@endif
    @if (! $profile->onboarded_at)<div class="kabar penuh"><p>{{ $member->name }} belum mengisi profilnya.</p></div>
    @elseif (! $adaPerangkat)<div class="kabar penuh"><p>{{ $member->name }} belum menyalakan notifikasi. Pesan dan pengingat tetap masuk ke aplikasi, tapi tidak muncul di HP.</p></div>@endif
    @if ($istirahat)<div class="kabar penuh"><p>{{ $member->name }} lagi istirahat hari ini. Alarmnya diam, dan harinya tidak dihitung bolong. Sapa aja, tidak perlu ditagih.</p></div>@endif
    @if ($ingatkan)
    <section>
        <h2>Bisa kamu ingatkan</h2>
        <ul class="ajakan">@foreach ($ingatkan as [$judul, $ket, $soal])
            <li><div><p class="tebal">{{ $judul }}</p><p class="redup kecil">{{ $ket }}</p></div><a class="tombol gelap" href="{{ route('pengingat', ['soal' => $soal]) }}" aria-label="Ingatkan soal {{ $judul }}">Ingatkan</a></li>
        @endforeach</ul>
    </section>
    @endif
    <section>
        <h2>Jadwal hari ini</h2>
        <ul class="daftar">@forelse ($items as $item)<x-baris-jadwal :item="$item"/>@empty<li class="redup">Tidak ada jadwal hari ini.</li>@endforelse</ul>
    </section>
    <section class="kartu biru air" data-tetap="air" data-air="{{ route('air') }}" data-ml="{{ $aku->water_ml }}">
        <h2>Kamu minum <span data-air-teks>{{ Angka::kg($aku->water_ml / 250) }}</span> dari 8 gelas</h2>
        <button class="bundar" type="button" data-tambah-gelas aria-label="Tambah 1 gelas"><x-ikon nama="catat"/></button>
        <x-gelas :ml="$aku->water_ml" :target="2000"/>
        <label class="saklar polos"><b>Hari ini aku jalan kaki</b><small>{{ $member->name }} melihat bintangmu di langitnya.</small><input type="checkbox" role="switch" data-jalan="{{ route('jalan') }}" @checked($aku->walked) autocomplete="off"></label>
    </section>
    <section>
        <div class="antara"><h2>Makan hari ini</h2><a href="{{ route('foto') }}">Semua foto</a></div>
        @if ($makanan === null)<p class="kartu terkunci"><x-ikon nama="gembok"/>{{ $member->name }} memilih tidak membagikan catatan makan.</p>
        @elseif ($makanan->isEmpty())<p class="redup">Belum ada catatan makan hari ini.</p>
        @else<ul class="atur">@foreach ($makanan as $m)<x-baris-makan :meal="$m"/>@endforeach</ul>@endif
    </section>
    <section>
        <h2>Empat minggu terakhir</h2>
        <x-kalender :ringkasan="$ringkasan"/>
        @if ($cerita)<a class="kartu kuning ajak-cerita" href="{{ route('cerita') }}"><x-ikon nama="cerita" ukuran="34"/><span><b class="tebal">Cerita seminggu</b><span class="kecil">Hari terbaik dan minumnya {{ $member->name }}</span></span></a>@endif
    </section>
    <section>
        <h2>Berat badan</h2>
        @if (! $profile->share_weight)<p class="kartu terkunci"><x-ikon nama="gembok"/>{{ $member->name }} memilih tidak membagikan berat badan.</p>
        @elseif (count($berat) < 2)<p class="redup">{{ $berat ? 'Baru ada satu catatan. Bukitnya muncul setelah timbang berikutnya.' : 'Belum ada catatan berat badan.' }}</p>
        @else
            @if ($terlaluCepat)<div class="kabar hati"><p>Berat {{ $member->name }} turun lebih dari 1 kg dalam seminggu. Itu terlalu cepat. Ajak makan yang cukup, dan ke dokter kalau berlanjut.</p></div>@endif
            <x-grafik-berat class="berkartu" :berat="$berat" :target="$target"/>
            <x-angka-berat :berat="$berat"/>
        @endif
    </section>
    <section>
        <h2>Tidur dan perasaan</h2>
        @if ($log === null)<p class="kartu terkunci"><x-ikon nama="gembok"/>{{ $member->name }} memilih tidak membagikan bagian ini.</p>
        @elseif ($log->sleep_hours === null && $log->mood === null && blank($log->note))<p class="redup">Belum ada catatan hari ini.</p>
        @else<dl class="rincian">
            @if ($log->sleep_hours !== null)<dt>Tidur</dt><dd>{{ Angka::kg($log->sleep_hours) }} jam</dd>@endif
            @if ($log->mood)<dt>Perasaan</dt><dd>{{ C::MOOD[$log->mood] }}</dd>@endif
            @if (filled($log->note))<dt>Catatan</dt><dd>{{ $log->note }}</dd>@endif
        </dl>@endif
    </section>
</x-layout>
