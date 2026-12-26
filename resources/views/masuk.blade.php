<x-layout judul="Masuk" :nav="false" jenis="penuh">
    <div class="pintu">
        <div><h1>{{ config('app.name') }}</h1><p>{{ $kosong ? 'Belum ada akun. Pay Pay daftar dulu lewat tautan undangannya.' : 'Teman makan sehat sepanjang hari.' }}</p></div>
        @unless ($kosong)
        <form class="kaca panel form" method="post" action="{{ route('masuk') }}">
            @csrf
            <x-kolom nama="username" label="Nama pengguna" autocomplete="username" autocapitalize="none" spellcheck="false" required/>
            <x-kolom nama="password" label="Kata sandi" tipe="password" autocomplete="current-password" required/>
            <button class="tombol">Masuk</button>
            <a class="tengah-sendiri" href="{{ route('lupa') }}">Lupa kata sandi</a>
        </form>
        @endunless
    </div>
</x-layout>
