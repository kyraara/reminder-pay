# Memasang di cPanel

Alamatnya https://reminder.pay.kyra.my.id. Semua langkah dikerjakan di cPanel, tidak perlu terminal.
Nama menu bisa sedikit berbeda di tiap hosting.

## Pertama kali

1. **Ambil kode.** Buka **Git Version Control**, pilih **Create**, nyalakan **Clone a Repository**.
   - Clone URL: `https://github.com/kyraara/reminder-pay.git`
   - Repository Path: `reminder-pay`
2. **Arahkan subdomain.** Buka **Domains**, pilih **Manage** di `reminder.pay.kyra.my.id`, lalu isi **New Document Root** dengan `reminder-pay/public`.
   Kalau cPanel hanya menerima folder di dalam `public_html`, ulangi langkah 1 dengan path `public_html/reminder-pay`, lalu isi `public_html/reminder-pay/public`.
3. **Pilih PHP 8.3 atau lebih baru** untuk subdomain itu, lewat **MultiPHP Manager** atau **Select PHP Version**.
   Ekstensi yang harus menyala: gd, zip, pdo_mysql, mbstring, openssl, curl, dom, fileinfo.
4. **Buat database.** Di **MySQL Databases**, buat satu database dan satu pengguna, lalu hubungkan keduanya dengan **All Privileges**.
   Catat nama lengkapnya, biasanya berawalan nama akun cPanel.
5. **Deploy yang pertama.** Kembali ke **Git Version Control**, pilih **Manage**, tab **Pull or Deploy**, lalu **Deploy HEAD Commit**. Tunggu sekitar satu menit.
   Ini memang berhenti di tengah, karena databasenya belum diisi.
6. **Isi `.env`.** Buka **File Manager**, masuk folder `reminder-pay`, nyalakan **Show Hidden Files** di Settings, lalu edit `.env`:
   `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, dan `GEMINI_API_KEY`. Kata sandinya tetap di dalam tanda kutip.
7. **Deploy sekali lagi.** Hasilnya ada di `reminder-pay/storage/logs/pasang.log`. Kalau berhasil, di bawahnya ada kata SELESAI.
8. **Pasang cron.** Salin perintah cron dari `pasang.log` ke menu **Cron Jobs**, pilih **Once Per Minute**. Tanpa ini tidak ada alarm.
9. **Pastikan HTTPS jalan.** Buka alamatnya di browser. Kalau ada peringatan tidak aman, buka **SSL/TLS Status**, centang `reminder.pay.kyra.my.id`, pilih **Run AutoSSL**. Notifikasi hanya jalan lewat https.
10. **Kirim tautan daftar ke Pay Pay.** Tautannya ada di baris terakhir `pasang.log`. Berlaku 7 hari dan sekali pakai.

Setelah Pay Pay punya akun, undangan pendamping dibuat dari halaman Akun miliknya. Cara memasang di HP ada di [README.md](README.md).

## Memperbarui

Di **Git Version Control**, **Manage**, tab **Pull or Deploy**: tekan **Update from Remote**, lalu **Deploy HEAD Commit**.
Data disalin dulu ke `storage/app/private/cadangan` sebelum tabelnya diubah. Isi `.env` tidak pernah ditimpa.

## Kalau repo-nya dibuat privat

cPanel tidak menerima kata sandi di Clone URL, jadi pakai kunci SSH.

1. Di **Terminal** cPanel, jalankan `ssh-keygen -t rsa -b 4096 -f ~/.ssh/id_rsa -N ""`, lalu `cat ~/.ssh/id_rsa.pub`.
   Kalau `~/.ssh/id_rsa` sudah ada, jangan ditimpa. Pakai yang itu.
2. Salin hasilnya ke GitHub: **Settings** repo, **Deploy keys**, **Add deploy key**. Jangan centang akses tulis.
3. Clone URL-nya jadi `git@github.com:kyraara/reminder-pay.git`.

## Kalau bermasalah

| Gejala | Yang dicek |
|---|---|
| Tombol Deploy mati | Ada berkas kode yang diubah lewat File Manager. Kembalikan, lalu coba lagi |
| `pasang.log` bilang PHP belum ketemu | Langkah 3 |
| `pasang.log` bilang database belum bisa dibuka | Tiga baris `DB_` di `.env`, dan All Privileges di langkah 4 |
| Halaman error 500 | Berkas `storage/logs/laravel-*.log`, atau `error_log` di folder `public` |
| `pasang.log` tidak ada | Log Deploy milik cPanel di `.cpanel/logs`, berkas `vc_*_git_deploy.log` |
| AutoSSL gagal | Matikan dulu **Force HTTPS Redirect** di menu Domains, jalankan lagi, lalu nyalakan kembali |
| Alarm tidak datang waktu aplikasinya ditutup | Cron-nya, lalu notifikasi di halaman Akun, lalu izin baterai Chrome di HP |
| Notifikasi gagal dinyalakan di Brave | Buka `brave://settings/privacy`, nyalakan **Use Google services for push messaging**, lalu buka ulang Brave |
| iPhone masih hitam sebentar waktu dibuka | Hapus ikonnya dari layar utama, lalu pasang lagi dari Safari. Gambar pembukanya cuma dibaca waktu dipasang |

Kalau hosting hanya mengizinkan cron 5 menit sekali, alarmnya bisa telat sampai 5 menit.
