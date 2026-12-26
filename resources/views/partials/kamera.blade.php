{{-- Menu tombol kuning dan layar foto makan. Fotonya dikecilkan di HP dulu, jadi yang terkirim cuma gambarnya. --}}
@php use App\Http\Controllers\CatatController as C; $slot = C::slotSekarang(); $coach = auth()->user()->namaPasangan(); @endphp
<dialog class="kaca foto menu-catat" id="menu-catat" aria-label="Catat">
    <label class="butir utama"><input class="sr" type="file" accept="image/*" capture="environment" data-ambil-foto><x-ikon nama="kamera"/>Foto makanan</label>
    <label class="butir"><input class="sr" type="file" accept="image/*" data-ambil-foto><x-ikon nama="galeri"/>Pilih dari galeri</label>
    <a class="butir" href="{{ route('catat') }}#makan" data-tulis-makan><x-ikon nama="pena"/>Tulis makan saja</a>
    <a class="butir" href="{{ route('catat') }}#sering"><x-ikon nama="ulangi"/>Makan yang kemarin lagi</a>
    <a class="butir selain-makan" href="{{ route('catat') }}#berat"><x-ikon nama="berat"/>Catat berat</a>
    <a class="butir selain-makan" href="{{ route('catat') }}#perasaan"><x-ikon nama="malam"/>Tidur dan perasaan</a>
</dialog>
<dialog class="layar" id="layar-foto" aria-labelledby="judul-foto">
    <canvas role="img" aria-label="Foto yang akan disimpan"></canvas>
    <div class="atas">
        <button class="kaca foto ikon" type="button" data-tutup aria-label="Batal"><x-ikon nama="tutup"/></button>
        <h2 class="kaca foto judul-layar" id="judul-foto"><span data-nama-slot>{{ C::SLOT[$slot] }}</span></h2>
        <label class="kaca foto ikon"><input class="sr" type="file" accept="image/*" capture="environment" data-ambil-foto><span class="sr">Ulangi foto</span><x-ikon nama="ulangi"/></label>
    </div>
    <form class="kaca foto panel" action="{{ route('catat.makan') }}" data-kirim-foto>
        <fieldset class="kolom"><legend class="sr">Waktu makan</legend><div class="pilihan geser">
            @foreach (C::SLOT as $k => $l)<label><input type="radio" name="slot" value="{{ $k }}" @checked($slot === $k)><span>{{ $l }}</span></label>@endforeach
        </div></fieldset>
        <div class="kolom"><label for="isi-foto">Makan apa?</label><input id="isi-foto" name="description" maxlength="200" placeholder="Boleh kosong" autocomplete="off"></div>
        <fieldset class="kolom"><legend>Porsi</legend><div class="pilihan ruas">
            @foreach (C::PORSI as $k => $l)<label><input type="radio" name="portion" value="{{ $k }}" @checked($k === 'sedang')><span>{{ $l }}</span></label>@endforeach
        </div></fieldset>
        <label class="saklar"><b>Perlihatkan ke {{ $coach }}</b><small data-ket-bagi data-ya="{{ $coach }} dapat kabar dan bisa kasih hati" data-tidak="Hanya kamu yang bisa lihat"></small><input type="checkbox" role="switch" name="bagikan" value="1" @checked(auth()->user()->profile?->share_meals)></label>
        <p class="salah" role="alert" hidden></p>
        <button class="tombol">Simpan foto</button>
    </form>
</dialog>
