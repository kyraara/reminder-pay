@php
    use App\Support\Angka;
    $target = (int) ceil($targetAir / 250);
    $malam = \App\Support\Langit::fase() === 'malam';
    $coach = auth()->user()->partner;
    $temanAktif = $coach && $teman && ($teman->water_ml > 0 || $teman->walked);
@endphp
<x-layout judul="Hari ini" :tajuk="$sapaan.', '.auth()->user()->name" :sub="now()->translatedFormat('l, j F')" jenis="besar" :items="$items" :teman="$temanAktif ? $coach->name : null">
    <x-slot:atas>
        <div class="bingkai" data-atas>@include('partials.berikut')</div>
        @if ($malam && $berikut['lama'])
            <form class="kaca panel" data-rasa="{{ route('catat.hari') }}">
                <h2 class="tebal">Gimana rasanya hari ini?</h2>
                <div class="rasa">@foreach (\App\Http\Controllers\CatatController::MOOD as $n => $nama)
                    <button type="button" value="{{ $n }}" aria-pressed="{{ (int) $log->mood === $n ? 'true' : 'false' }}"><span><x-wajah :nilai="$n"/></span>{{ $nama }}</button>
                @endforeach</div>
            </form>
        @endif
        @if ($pesan?->audio)
            <div class="kaca panel surat"><a class="kecil" href="{{ route('pesan') }}">Pesan suara dari {{ $pesan->from->name }}, {{ $pesan->created_at->format('H.i') }}</a><x-suara :pesan="$pesan"/></div>
        @elseif ($pesan)
            <a class="kaca panel surat" href="{{ route('pesan') }}"><span class="kecil">Pesan dari {{ $pesan->from->name }}, {{ $pesan->created_at->format('H.i') }}</span><span class="tebal">{{ $pesan->body }}</span></a>
        @endif
    </x-slot:atas>

    <div class="kabar" data-ajak-notif hidden>
        <p>Nyalakan notifikasi, supaya alarm makan dan pesan sampai ke HP kamu.</p>
        <a class="tombol" href="{{ route('akun') }}#notifikasi">Atur notifikasi</a>
    </div>
    @unless ($coach)
    <div class="kabar">
        <p>Belum ada pendamping. Undang satu orang yang kamu percaya, supaya ada yang menemani.</p>
        <a class="tombol" href="{{ route('akun') }}#undang">Undang pendamping</a>
    </div>
    @endunless
    {{-- Bekal dipakai waktu HP tidak ada sinyal. Cuma judul jadwal dan jumlah minum, dan tidak ada kalau PIN menyala. --}}
    <section @unless (auth()->user()->pin) data-bekal="{{ json_encode(auth()->user()->scheduleItems()->orderBy('time')->get(['id', 'kind', 'title', 'time', 'days'])) }}" @endunless>
        <div class="antara"><h2>Jadwal</h2><p data-kemajuan aria-live="polite">{{ $kemajuan['kalimat'] }}</p></div>
        @if ($items->isEmpty())
            <p class="redup">Tidak ada jadwal hari ini.</p>
        @else
        <ul class="daftar">
            @foreach ($items as $item)
                <li><button type="button" data-centang="{{ route('centang', $item) }}" data-id="{{ $item->id }}" aria-pressed="{{ $item->done ? 'true' : 'false' }}">
                    <x-ikon :nama="$item->kind" ukuran="30"/>
                    <span class="judul">{{ $item->title }}<small>{{ Angka::jam($item->time) }}@if ($m = $makanan[$item->kind] ?? $rencana[$item->kind] ?? null), {{ $m }}@endif</small></span>
                    @if ($item->alarm && ! $log->rest)<x-ikon nama="alarm" ukuran="22" class="redup"/><span class="sr">Alarm menyala</span>@endif
                    <span class="cek"><x-ikon nama="cek" ukuran="20"/></span>
                </button></li>
            @endforeach
        </ul>
        @endif
        <p><a href="{{ route('jadwal') }}">Atur jadwal dan alarm</a></p>
    </section>
    <section class="kartu biru air" data-air="{{ route('air') }}" data-ml="{{ $log->water_ml }}">
        <h2>Minum <span data-air-teks>{{ Angka::kg($log->water_ml / 250) }}</span> dari {{ $target }} gelas</h2>
        <button class="bundar" type="button" data-tambah-gelas aria-label="Tambah 1 gelas"><x-ikon nama="catat"/></button>
        <x-gelas :ml="$log->water_ml" :target="$targetAir"/>
    </section>
    @if ($foto->isNotEmpty())
    <section>
        <div class="antara"><h2>Foto hari ini</h2><a href="{{ route('foto') }}">Semua foto</a></div>
        <div class="galeri">@foreach ($foto as $m)<x-foto :meal="$m"/>@endforeach</div>
    </section>
    @endif
    @if ($temanAktif)
    <section>
        <h2>Bareng hari ini</h2>
        <p class="kartu kuning terkunci"><x-ikon nama="bareng" ukuran="30"/><span>{{ $coach->name }} {{ collect([$teman->water_ml > 0 ? 'sudah minum '.Angka::kg($teman->water_ml / 250).' gelas' : null, $teman->walked ? 'sudah jalan kaki' : null])->filter()->implode(' dan ') }}.</span></p>
    </section>
    @endif
    <section>
        <h2>Hari istirahat</h2>
        @if ($log->rest)
            <p class="redup">Alarm dan pengingat minum lagi diam. Hari ini tidak dihitung bolong.</p>
            <form method="post" action="{{ route('istirahat') }}">@csrf<button class="tombol kedua" name="hari" value="0">Lanjut lagi sekarang</button></form>
        @else
            <p class="redup">Lagi sakit, haid, atau bepergian? Alarmnya diam dulu, dan harinya tidak dihitung bolong.</p>
            <form class="baris" method="post" action="{{ route('istirahat') }}">@csrf
                <button class="tombol kedua" name="hari" value="1">Hari ini</button><button class="tombol kedua" name="hari" value="3">3 hari</button><button class="tombol kedua" name="hari" value="7">Seminggu</button>
            </form>
        @endif
    </section>

    @if ($alarm)
    <dialog class="kaca foto alarm" id="alarm" aria-labelledby="judul-alarm" data-item="{{ $alarm['item'] }}">
        <x-ikon :nama="$alarm['jenis']" ukuran="72"/>
        <div><p class="kecil">Jam {{ $alarm['jam'] }}</p><h2 id="judul-alarm">{{ $alarm['judul'] }}</h2><p>{{ $alarm['isi'] }}</p></div>
        <button class="tombol" type="button" data-alarm-sudah>{{ $alarm['aksi'][0]['title'] }}</button>
        @isset($alarm['aksi'][1])<button class="tombol bening" type="button" data-alarm-tunda="{{ $alarm['aksi'][1]['url'] }}">{{ $alarm['aksi'][1]['title'] }}</button>@endisset
        <button class="tombol teks" type="button" data-tutup>Tutup</button>
    </dialog>
    @endif
</x-layout>
