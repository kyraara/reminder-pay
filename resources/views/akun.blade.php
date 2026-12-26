<x-layout judul="Akun" :sub="$user->name">
    @if (! $user->isCoach() && ! $user->partner)
    <section id="undang">
        <h2>Undang pendamping</h2>
        @if (session('tautan'))
            <p>Kirim tautan ini ke satu orang yang kamu percaya. Berlaku 24 jam dan hanya bisa dipakai sekali.</p>
            <p class="kartu kuning tautan" data-teks-tautan>{{ session('tautan') }}</p>
            <div class="baris"><button class="tombol" type="button" data-bagi-tautan="[data-teks-tautan]" hidden>Kirim tautan</button><button class="tombol kedua" type="button" data-salin="[data-teks-tautan]"><x-ikon nama="salin"/><span>Salin</span></button></div>
        @else
            <p>Pendamping bisa melihat centang jadwal dan minummu, lalu mengirim pesan dan pengingat. Cuma ada satu tempat, dan setelah terisi pendaftarannya tertutup.</p>
            <form method="post" action="{{ route('akun.undang') }}">@csrf<button class="tombol">Buat undangan</button></form>
        @endif
    </section>
    @endif
    <section id="notifikasi" data-notif>
        <h2>Notifikasi di HP ini</h2>
        <p data-notif-teks>Memeriksa HP kamu…</p>
        <div class="baris"><button class="tombol" type="button" data-notif-nyala hidden>Nyalakan notifikasi</button><button class="tombol kedua" type="button" data-notif-uji hidden>Kirim percobaan</button><button class="tombol teks" type="button" data-notif-mati hidden>Matikan</button></div>
        @unless ($user->isCoach())
        <details data-notif-telat hidden>
            <summary>Alarmnya telat atau tidak bunyi?</summary>
            <ol class="langkah">
                <li>Buka Pengaturan HP, pilih Aplikasi, lalu cari Reminder. Kalau tidak ada, pilih Chrome.</li>
                <li>Di bagian Baterai, pilih Tidak dibatasi, supaya HP tidak menidurkan alarmnya.</li>
                <li>Di bagian Notifikasi, pastikan suaranya menyala dan volumenya tidak nol.</li>
                <li>Matikan mode Jangan Ganggu di jam makan, atau izinkan aplikasi ini lewat.</li>
            </ol>
        </details>
        @endunless
    </section>
    <section data-pasang hidden>
        <h2>Pasang di HP</h2>
        <p>Buka {{ config('app.name') }} langsung dari layar utama, seperti aplikasi biasa.</p>
        <div><button class="tombol" type="button">Pasang aplikasi</button></div>
    </section>
    @unless ($user->isCoach())<section>@include('partials.profil')</section>@endunless
    <section id="pin">
        <h2>Kunci PIN</h2>
        <p>{{ $user->pin ? 'PIN menyala. Aplikasinya terkunci setelah 5 menit tidak dipakai.' : 'Minta 4 angka setiap aplikasinya dibuka lagi setelah 5 menit.' }}</p>
        <details @if ($errors->hasAny(['pin', 'sandi_pin'])) open @endif>
            <summary>{{ $user->pin ? 'Ganti atau matikan PIN' : 'Pasang PIN' }}</summary>
            <form class="form" method="post" action="{{ route('akun.pin') }}">
                @csrf @method('put')
                <div class="dua">
                    <x-kolom nama="pin" label="PIN baru" tipe="password" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" autocomplete="off" required/>
                    <x-kolom nama="pin_confirmation" label="Ulangi PIN" tipe="password" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" autocomplete="off" required/>
                </div>
                <x-kolom nama="sandi_pin" label="Kata sandi kamu" tipe="password" autocomplete="current-password" required/>
                <div class="baris"><button class="tombol">Simpan PIN</button>@if ($user->pin)<button class="tombol teks hapus" name="_method" value="delete" formnovalidate>Matikan PIN</button>@endif</div>
            </form>
        </details>
    </section>
    <section>
        <h2>Kata sandi</h2>
        <details @if ($errors->hasAny(['current_password', 'password'])) open @endif>
            <summary>Ganti kata sandi</summary>
            <form class="form" method="post" action="{{ route('akun.sandi') }}">
                @csrf @method('put')
                <input type="text" name="username" value="{{ $user->username }}" autocomplete="username" hidden>
                <x-kolom nama="current_password" label="Kata sandi sekarang" tipe="password" autocomplete="current-password" required/>
                <x-kolom nama="password" label="Kata sandi baru" tipe="password" bantuan="Minimal 8 karakter." autocomplete="new-password" required/>
                <x-kolom nama="password_confirmation" label="Ulangi kata sandi baru" tipe="password" autocomplete="new-password" required/>
                <button class="tombol">Ganti kata sandi</button>
            </form>
        </details>
        <details @if ($errors->has('sandi_kode')) open @endif>
            <summary>Buat kode pemulihan baru</summary>
            <form class="form" method="post" action="{{ route('akun.kode') }}">
                @csrf
                <p class="redup">Dipakai kalau kamu lupa kata sandi. Kode yang lama langsung hangus.</p>
                <x-kolom nama="sandi_kode" label="Kata sandi kamu" tipe="password" autocomplete="current-password" required/>
                <button class="tombol">Buat kode baru</button>
            </form>
        </details>
    </section>
    @unless ($user->isCoach())
    <section>
        <h2>Data kamu</h2>
        <p>Semua catatan dan foto dalam satu berkas ZIP. Simpan sesekali di tempat lain, buat jaga-jaga.</p>
        <div><a class="tombol kedua" href="{{ route('akun.data') }}" download><x-ikon nama="unduh"/>Unduh dataku</a></div>
    </section>
    @endunless
    <form method="post" action="{{ route('keluar') }}" data-keluar>@csrf<button class="tombol kedua lebar-penuh">Keluar</button></form>
</x-layout>
