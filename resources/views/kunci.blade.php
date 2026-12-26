<x-layout judul="Masukkan PIN" :nav="false" jenis="penuh">
    <form class="pintu pin" data-pin-form="{{ route('kunci') }}">
        <div><h1 class="sedang">Halo, {{ auth()->user()->name }}</h1><p>Masukkan PIN kamu.</p></div>
        <div class="titik-pin" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
        <p class="sr" role="status"></p>
        <p class="salah" role="alert"></p>
        <div class="angka-pin">
            @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $n)<button class="kaca" type="button" value="{{ $n }}">{{ $n }}</button>@endforeach
            <span></span><button class="kaca" type="button" value="0">0</button><button type="button" value="mundur" aria-label="Hapus satu angka"><x-ikon nama="mundur" ukuran="30"/></button>
        </div>
    </form>
    <form class="tengah-sendiri" method="post" action="{{ route('keluar') }}" data-keluar>@csrf<button class="tombol teks">Lupa PIN? Keluar, lalu masuk pakai kata sandi</button></form>
</x-layout>
