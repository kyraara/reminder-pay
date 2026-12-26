@php
    use App\Http\Controllers\PengingatController as P; use App\Models\Reminder; use App\Models\ScheduleItem; use App\Support\Angka;
    $jadwalkan = $ubah || old('kapan') === 'terjadwal';
@endphp
<x-layout judul="Pengingat" :tajuk="$ubah ? 'Ubah pengingat' : 'Ingatkan '.$member->name" jenis="tinggi">
    <x-slot:atas>
        <form class="susun" method="post" action="{{ $ubah ? route('pengingat.ubah', $ubah) : route('pengingat') }}">
            @csrf @if ($ubah) @method('put') @endif
            <div class="pratinjau">
                <label for="body" class="kecil">Yang muncul di HP {{ $member->name }}</label>
                <div><img src="/ikon/192.png" width="40" height="40" alt=""><p class="redup kecil" aria-hidden="true">Dari {{ auth()->user()->name }}</p>
                    <textarea id="body" name="body" rows="2" maxlength="200" required @error('body') aria-invalid="true" @enderror>{{ old('body', $ubah?->body ?? P::KALIMAT[$soal][0]) }}</textarea></div>
                @error('body')<p class="salah">{{ $message }}</p>@enderror
            </div>
            <div class="kaca panel">
                <fieldset class="kolom"><legend>Soal apa?</legend><div class="pilihan geser">
                    @foreach (['minum' => 'Minum', 'makan' => 'Makan', 'olahraga' => 'Gerak', 'tidur' => 'Tidur', 'semangat' => 'Semangat'] as $k => $l)<label><input type="radio" name="soal" value="{{ $k }}" data-soal @checked($soal === $k)><span>{{ $l }}</span></label>@endforeach
                </div></fieldset>
                <div class="kolom" data-kalimat="{{ json_encode(P::KALIMAT) }}">
                    <p class="legenda">Pilih kalimat, atau ubah sendiri di atas</p>
                    <div class="kalimat" data-hasil-tulis aria-live="polite"></div>
                    @if ($aiSiap)<div class="sebaris"><label class="sr" for="gaya">Gaya kalimat</label><select id="gaya"><option value="lembut">Gaya lembut</option><option value="lucu">Gaya lucu</option><option value="singkat">Gaya singkat</option></select><button class="tombol bening" type="button" data-tulis="{{ route('pengingat.tulis') }}">Buat pakai AI</button></div>@endif
                </div>
                @unless ($ubah)
                <fieldset class="kolom"><legend>Kapan dikirim?</legend><div class="pilihan ruas">
                    <label><input type="radio" name="kapan" value="sekarang" @checked(! $jadwalkan)><span>Sekarang</span></label>
                    <label><input type="radio" name="kapan" value="terjadwal" data-terjadwal @checked($jadwalkan)><span>Terjadwal</span></label>
                </div></fieldset>
                @endunless
                <fieldset class="form" data-atur-jam @if (! $jadwalkan) hidden disabled @endif>
                    <div class="dua">
                        <x-kolom nama="time" label="Jam" tipe="time" :nilai="$ubah?->time ?? '10:00'" required/>
                        <div class="kolom"><label for="condition">Syarat</label><select id="condition" name="condition">
                            @foreach (Reminder::CONDITIONS as $k => $l)<option value="{{ $k }}" @selected(old('condition', $ubah?->condition ?? 'selalu') === $k)>{{ $l }}</option>@endforeach
                        </select></div>
                    </div>
                    <x-hari :dipilih="$ubah?->days ?? [1, 2, 3, 4, 5, 6, 7]"/>
                </fieldset>
                <div class="baris"><button class="tombol tumbuh" data-tombol-kirim>{{ $jadwalkan ? 'Simpan pengingat' : 'Kirim ke '.$member->name }}</button>@if ($ubah)<a class="tombol bening" href="{{ route('pengingat') }}">Batal</a>@endif</div>
            </div>
        </form>
    </x-slot:atas>
    @unless ($ubah)
    <section>
        <h2>Pengingat terjadwal</h2>
        @if ($reminders->isEmpty())<p class="redup">Belum ada. Pilih Terjadwal di atas supaya terkirim sendiri sesuai jamnya.</p>
        @else<ul class="atur">@foreach ($reminders as $r)
            <li @class(['mati' => ! $r->active])>
                <div><p class="jam">{{ Angka::jam($r->time) }}</p><p>{{ $r->body }}</p><p class="redup kecil">{{ ScheduleItem::daysLabel($r->days) }}. {{ Reminder::CONDITIONS[$r->condition] }}.</p></div>
                <label class="saklar"><span class="sr">Aktif</span><input type="checkbox" role="switch" data-aktif="{{ route('pengingat.aktif', $r) }}" @checked($r->active) autocomplete="off"></label>
                <div class="aksi"><a class="tombol teks" href="{{ route('pengingat', ['ubah' => $r->id]) }}">Ubah</a>
                    <form method="post" action="{{ route('pengingat.ubah', $r) }}" data-konfirmasi="Hapus pengingat ini?">@csrf @method('delete')<button class="tombol teks hapus">Hapus</button></form></div>
            </li>@endforeach</ul>@endif
    </section>
    @endunless
</x-layout>
