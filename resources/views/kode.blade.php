<x-layout judul="Kode pemulihan" :nav="false" jenis="penuh">
    <div class="pintu">
        <div><h1 class="sedang">Simpan kode ini</h1><p>Kalau lupa kata sandi, kode ini satu-satunya jalan masuk. Catat di tempat aman. Kodenya tidak bisa dilihat lagi.</p></div>
        <div class="kaca panel form">
            <p class="kode" data-teks-kode>{{ $kode }}</p>
            <button class="tombol bening" type="button" data-salin="[data-teks-kode]"><x-ikon nama="salin"/><span>Salin kode</span></button>
            <form method="post" action="{{ route('kode') }}">@csrf<button class="tombol lebar-penuh">Sudah kusimpan</button></form>
        </div>
    </div>
</x-layout>
