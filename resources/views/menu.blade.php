@php
    use App\Http\Controllers\CatatController as C;
    $ai = $kunciAda && $profile->mayUseAi();
    $slot = C::slotSekarang(request('slot'));
@endphp
<x-layout judul="Tanya" :tajuk="$ai ? 'Tanya AI' : 'Ide makan'" jenis="penuh">
    <section class="balon lebar">
        <div><h2>Ide menu buat dietmu</h2><p class="redup kecil">Banyak sayur, cukup protein, sedikit minyak dan gula.</p></div>
        <form class="form" data-ide="{{ route('menu.ide') }}" data-pakai="{{ route('menu.pakai') }}">
            <fieldset class="kolom"><legend class="sr">Untuk</legend><div class="pilihan">
                @foreach (C::SLOT as $k => $l)<label><input type="radio" name="slot" value="{{ $k }}" @checked($slot === $k)><span>{{ $l }}</span></label>@endforeach
            </div></fieldset>
            @if ($ai)<x-kolom nama="punya" label="Bahan yang ada di rumah" placeholder="Telur, bayam, tahu" maxlength="150"/>@endif
            <div class="baris"><button class="tombol tumbuh" data-teks-lagi="Ganti ide menu">Cari ide menu</button><button class="tombol kedua tumbuh" name="seminggu" value="1">Susun seminggu</button></div>
        </form>
        @if (filled($profile->avoid_foods))<p class="redup kecil">Tanpa {{ mb_strtolower($profile->avoid_foods) }}. Kalau kamu alergi, tetap cek lagi bahannya sebelum masak.</p>@endif
    </section>
    <div class="obrolan" data-hasil-ide aria-live="polite"></div>
    @if ($rencana->isNotEmpty())
    <section class="balon lebar"><h2>Sudah di jadwalmu</h2><ul class="atur">@foreach ($rencana as $r)
        @php $t = \Carbon\CarbonImmutable::parse($r->date); @endphp
        <li><div><p class="tebal">{{ $r->name }}</p><p class="redup kecil">{{ $t->isToday() ? 'Hari ini' : ($t->isTomorrow() ? 'Besok' : $t->translatedFormat('l')) }}, {{ mb_strtolower(C::SLOT[$r->slot]) }}</p></div>
            <form method="post" action="{{ route('menu.lepas', $r->id) }}">@csrf @method('delete')<button class="tombol teks" aria-label="Lepas {{ $r->name }}">Lepas</button></form>
            <details class="utuh"><summary>Bahan dan cara</summary><p>{{ ucfirst(implode(', ', $r->ingredients)) }}.</p><p>{{ $r->steps }}</p></details></li>
    @endforeach</ul></section>
    @endif
    @if ($ai)
        <p class="balon">Bingung soal dietmu? Tanya soal makan, minum, tidur, atau olahraga ringan di bawah. Jangan sebut nama, berat badan, atau kondisi kesehatan, karena Google bisa membaca isinya.</p>
        <div class="obrolan" data-hasil-tanya aria-live="polite"></div>
        <form class="kaca tulis" data-tanya="{{ route('menu.tanya') }}">
            <label class="sr" for="pertanyaan">Pertanyaan</label>
            <textarea id="pertanyaan" name="pertanyaan" rows="1" minlength="5" maxlength="300" required placeholder="Tanya soal dietmu"></textarea>
            <button class="kirim" aria-label="Kirim pertanyaan"><x-ikon nama="kirim"/></button>
        </form>
    @elseif ($profile->needsDoctor())
        <p class="balon">AI dimatikan karena ada kondisi kesehatan yang belum dibicarakan dengan dokter. Setelah konsultasi, ubah di <a href="{{ route('akun') }}">Akun</a>.</p>
    @elseif (! $profile->isAdult())
        <p class="balon">AI hanya untuk usia di atas 18 tahun. Ide menu simpanan tetap bisa dipakai.</p>
    @elseif (! $profile->ai_enabled)
        <p class="balon">AI belum dinyalakan. Kamu bisa menyalakannya di <a href="{{ route('akun') }}">Akun</a>, bagian Bantuan AI.</p>
    @else
        <p class="balon">AI belum siap karena kunci Gemini belum diisi di server. Ide menu simpanan tetap bisa dipakai.</p>
    @endif
</x-layout>
