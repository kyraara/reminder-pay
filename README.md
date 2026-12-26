# Reminder Pay Pay

Teman program makan sehat untuk Pay Pay, dengan satu pendamping yang bisa memantau dan mengirim pengingat.
Dibuat dengan Laravel 13 dan MySQL, tanpa proses build JavaScript.

Di dalam kode masih ada nama lama, Langit, misalnya `config/langit.php` dan perintah `langit:*`. Itu hanya nama dalam, tidak pernah terlihat di aplikasi.

## Mencoba di laptop

1. Nyalakan MySQL di Laragon.
2. Klik dua kali `jalankan.bat`, lalu buka http://localhost:8000.
   Dua jendela akan terbuka: satu untuk web, satu untuk mengirim pengingat tiap menit.

Kalau database masih berisi data contoh, nama pengguna dan kata sandinya ada di `database/seeders/DemoSeeder.php`.

| Perlu | Perintah |
|---|---|
| Hapus semua data dan mulai sungguhan | `php artisan migrate:fresh` |
| Buat tautan daftar buat Pay Pay | `php artisan undang:paypay` |
| Isi data contoh (database harus kosong) | `php artisan db:seed` |
| Lupa kata sandi dan kode pemulihannya hilang | `php artisan langit:ganti-sandi namapengguna` |
| Buat cadangan data sekarang | `php artisan cadangan:buat` |
| Kembalikan data dari cadangan terbaru | `php artisan cadangan:pulihkan` |
| Buang berkas foto yang catatannya sudah tidak ada | `php artisan langit:bersihkan-foto` |
| Menjalankan tes | `php artisan test` |

`migrate:fresh` hanya mengosongkan database. Jalankan `langit:bersihkan-foto` sesudahnya supaya berkas fotonya ikut hilang.

## Membuat akun

Aplikasi ini hanya punya dua akun, dan tidak ada halaman daftar yang bisa dibuka sembarang orang.

1. Jalankan `php artisan undang:paypay`, lalu kirim tautannya ke Pay Pay. Berlaku 7 hari dan sekali pakai.
   `jalankan.bat` membuatnya sendiri kalau databasenya masih kosong.
2. Pay Pay mengisi nama dan kata sandi. Pendaftaran langsung tertutup.
3. Pay Pay membuat undangan pendamping di halaman Akun. Berlaku 24 jam dan sekali pakai.

Tiap akun mendapat kode pemulihan yang hanya tampil sekali. Kode itu dipakai di halaman Lupa kata sandi.

## Alarm

Alarm dinyalakan per jadwal di halaman Jadwal. Notifikasinya dikirim di jamnya, lalu diulang tiap 10 menit sampai dijawab, paling banyak tiga kali.
Alarm berhenti sendiri kalau jadwalnya sudah dicentang, makannya sudah dicatat, atau Pay Pay sedang hari istirahat.

- Yang mengirim adalah `php artisan schedule:run` tiap menit. Kalau itu tidak jalan, tidak ada alarm.
- Bunyinya mengikuti nada notifikasi HP, bukan dering alarm jam. HP harus terhubung internet.
- Tombol **Sudah makan** dan **Tunda 10 menit** muncul di Android. iPhone tidak menampilkan tombol notifikasi web, jadi ketuk notifikasinya.
- Beberapa merek HP menahan notifikasi untuk menghemat baterai. Izinkan Chrome berjalan di latar belakang kalau alarmnya sering telat.

## Cadangan data

Isi database disalin tiap malam ke `storage/app/private/cadangan`, dan 14 salinan terakhir disimpan.
Folder itu ada di server yang sama, jadi salin juga ke tempat lain sesekali bersama `storage/app/private`.
Foto dan pesan suara tidak ikut di salinan malam itu. Pay Pay bisa mengunduh semua catatan dan fotonya lewat halaman Akun.

## Mengintip waktu lain

Langitnya ikut jam. Untuk melihat waktu lain di laptop, tambahkan jamnya di alamat, misalnya http://localhost:8000/?jam=20.15.
Pilihan ini mati sendiri di server online.

## Foto makan

Foto dikecilkan di HP, digambar ulang di server supaya lokasinya hilang, lalu disimpan di `storage/app/private/foto`.
Folder itu tidak bisa dibuka dari luar. Tiap foto hanya keluar lewat `FotoController`, yang mengecek akun dan izin berbagi.
Foto tidak pernah dikirim ke AI.

## Menyalakan AI

1. Buat kunci gratis di https://aistudio.google.com/apikey.
2. Isi `GEMINI_API_KEY` di file `.env`, lalu jalankan ulang webnya.
3. Pay Pay menyalakan sendiri "Bantuan AI" di halaman Akun.

Isi yang dikirim lewat paket gratis Gemini boleh dibaca dan dipakai Google, dan aturannya melarang data pribadi.
Karena itu `app/Services/Asisten.php` hanya mengirim selera, bahan yang dihindari, jenis makan, dan pertanyaan.
Nama, angka tubuh, catatan harian, dan kondisi kesehatan disaring di `app/Support/Penyamar.php`.

Sarannya diarahkan ke program diet: isi piring, cara masak, dan camilan diatur di `Asisten.php`.
Masakan yang digoreng banyak minyak atau manis disaring lagi di `app/Support/Menu.php`.

## Memasang online

Notifikasi di HP hanya jalan lewat alamat https.

1. Arahkan domain ke folder `public`. Server perlu PHP 8.3 dengan ekstensi GD dan Zip, dan MySQL.
2. Salin `.env.example` menjadi `.env`, lalu isi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://alamatmu`,
   data `DB_*`, dan `GEMINI_API_KEY`.
3. Jalankan:
   ```
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --force
   php artisan langit:kunci-notifikasi
   php artisan optimize
   ```
4. Tambahkan cron tiap menit. Cron 5 atau 15 menit sekali membuat alarmnya meleset:
   ```
   * * * * * cd /lokasi/web && php artisan schedule:run >> /dev/null 2>&1
   ```
5. Jalankan `php artisan undang:paypay` dan kirim tautannya ke Pay Pay.

`APP_URL` harus https yang benar, karena server notifikasi Apple menolak alamat localhost.

## Memasang di HP

- **Android:** buka di Chrome, masuk, lalu pilih Pasang di halaman Akun. Setelah itu nyalakan notifikasi.
- **iPhone (iOS 16.4 ke atas):** buka di Safari, ketuk Bagikan, pilih Tambah ke Layar Utama, buka dari ikonnya, baru nyalakan notifikasi.
