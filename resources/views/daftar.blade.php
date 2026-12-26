<x-layout judul="Buat akun" :nav="false" jenis="penuh">
    <div class="pintu">
        <div><h1 class="sedang">{{ $coach ? "Temani {$member->name}" : 'Halo! Bikin akunmu dulu' }}</h1>
            <p>{{ $coach ? "{$member->name} mengundang kamu jadi pendampingnya. Yang bisa kamu lihat ditentukan {$member->name}." : 'Aplikasi ini cuma buat kamu dan satu pendamping. Setelah kamu daftar, pendaftarannya tertutup buat orang lain.' }}</p></div>
        <form class="kaca panel form" method="post" action="{{ route('daftar', $token) }}">
            @csrf
            <x-kolom nama="name" label="Nama panggilan" :nilai="$coach ? null : 'Pay Pay'" maxlength="40" autocomplete="nickname" required/>
            <x-kolom nama="username" label="Nama pengguna" bantuan="Tanpa spasi, dipakai waktu masuk." maxlength="30" autocomplete="username" autocapitalize="none" spellcheck="false" required/>
            <x-kolom nama="password" label="Kata sandi" tipe="password" bantuan="Minimal 8 karakter." autocomplete="new-password" minlength="8" required/>
            <button class="tombol">Buat akun</button>
        </form>
    </div>
</x-layout>
