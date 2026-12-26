@php use App\Http\Controllers\CatatController as C; use App\Support\Angka; $sembunyi = auth()->user()->profile->hide_weight; @endphp
<x-layout judul="Catat">
    <section id="makan">
        <h2>Makan</h2>
        @if ($makanan->isNotEmpty())
            <ul class="atur">@foreach ($makanan as $m)
                <x-baris-makan :meal="$m"><form method="post" action="{{ route('catat.makan.hapus', $m->id) }}" data-konfirmasi="Hapus catatan ini?">@csrf @method('delete')<button class="tombol teks hapus" aria-label="Hapus {{ $m->judul() }}">Hapus</button></form></x-baris-makan>
            @endforeach</ul>
        @endif
        @if ($sering->isNotEmpty())
            <div class="kolom" id="sering"><p class="legenda">Makan ini lagi?</p><div class="lagi">@foreach ($sering as $m)
                <form method="post" action="{{ route('catat.makan.ulangi', $m->id) }}">@csrf<button><x-ikon nama="ulangi" ukuran="20"/><span>{{ $m->description }}<small>{{ C::SLOT[$m->slot] }}, porsi {{ mb_strtolower(C::PORSI[$m->portion]) }}</small></span></button></form>
            @endforeach</div></div>
        @endif
        <form class="form" method="post" action="{{ route('catat.makan') }}">
            @csrf
            <fieldset class="kolom"><legend>Waktu makan</legend><div class="pilihan">
                @foreach (C::SLOT as $k => $l)<label><input type="radio" name="slot" value="{{ $k }}" @checked(old('slot', $slotSekarang) === $k)><span>{{ $l }}</span></label>@endforeach
            </div></fieldset>
            <x-kolom nama="description" label="Makan apa?" placeholder="Nasi, sayur asem, tempe" maxlength="200" required/>
            <fieldset class="kolom"><legend>Porsi</legend><div class="pilihan ruas">
                @foreach (C::PORSI as $k => $l)<label><input type="radio" name="portion" value="{{ $k }}" @checked(old('portion', 'sedang') === $k)><span>{{ $l }}</span></label>@endforeach
            </div></fieldset>
            <button class="tombol">Simpan makan</button>
        </form>
    </section>
    <section id="berat">
        <h2>Berat badan</h2>
        <p class="redup">Seminggu sekali cukup. Naik turun 1 sampai 2 kg dalam sehari itu wajar.{{ $berat && $sembunyi ? ' Hari ini sudah tercatat.' : '' }}</p>
        <form class="form" method="post" action="{{ route('catat.berat') }}">
            @csrf
            <div class="dua">
                <x-kolom nama="kg" label="Berat (kg)" :nilai="$berat && ! $sembunyi ? Angka::kg($berat->kg) : null" :placeholder="$beratTerakhir && ! $sembunyi ? 'Terakhir '.Angka::kg($beratTerakhir->kg) : '60,5'" inputmode="decimal" maxlength="5" required/>
                <x-kolom nama="waist_cm" label="Pinggang (cm)" :nilai="$berat?->waist_cm ? Angka::kg($berat->waist_cm) : null" placeholder="Boleh kosong" inputmode="decimal" maxlength="5"/>
            </div>
            <button class="tombol">Simpan berat</button>
        </form>
    </section>
    <section id="perasaan">
        <h2>Tidur dan perasaan</h2>
        <form class="form" method="post" action="{{ route('catat.hari') }}">
            @csrf
            <x-kolom nama="sleep_hours" label="Tidur semalam (jam)" :nilai="$log->sleep_hours !== null ? Angka::kg($log->sleep_hours) : null" placeholder="7" inputmode="decimal" maxlength="4"/>
            <fieldset class="kolom"><legend>Perasaan hari ini</legend><div class="rasa">
                @foreach (C::MOOD as $k => $l)<label><input type="radio" name="mood" value="{{ $k }}" @checked((int) old('mood', $log->mood) === $k)><span><x-wajah :nilai="$k"/></span>{{ $l }}</label>@endforeach
            </div></fieldset>
            <div class="kolom"><label for="note">Catatan</label><textarea id="note" name="note" maxlength="500" placeholder="Boleh cerita apa saja">{{ old('note', $log->note) }}</textarea></div>
            <button class="tombol">Simpan catatan</button>
        </form>
    </section>
</x-layout>
