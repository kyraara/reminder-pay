<x-layout judul="Lupa kata sandi" :nav="false" jenis="penuh">
    <div class="pintu">
        <div><h1 class="sedang">Lupa kata sandi</h1><p>Pakai kode pemulihan yang kamu simpan waktu daftar.</p></div>
        <form class="kaca panel form" method="post" action="{{ route('lupa') }}">
            @csrf
            <x-kolom nama="username" label="Nama pengguna" autocomplete="username" autocapitalize="none" spellcheck="false" required/>
            <x-kolom nama="kode" label="Kode pemulihan" placeholder="ABCD-EFGH-JKMN" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="40" required/>
            <x-kolom nama="password" label="Kata sandi baru" tipe="password" bantuan="Minimal 8 karakter." autocomplete="new-password" minlength="8" required/>
            <button class="tombol">Ganti kata sandi</button>
            <a class="tengah-sendiri" href="{{ route('masuk') }}">Kembali</a>
        </form>
    </div>
</x-layout>
