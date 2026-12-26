#!/bin/bash
# Memasang dan memperbarui aplikasi di hosting cPanel. Dijalankan tombol Deploy, dan aman diulang.
# Hasilnya bisa dibaca di storage/logs/pasang.log.
cd "$(dirname "${BASH_SOURCE[0]}")" || exit 1
umask 022
mkdir -p storage/logs

gagal() { echo; echo "BERHENTI: $1"; exit 1; }
pasang() {
echo "Mulai $(date '+%Y-%m-%d %H:%M')"

# cPanel bisa menambah baris sendiri di .htaccess. Tanpa ini, Deploy berikutnya ditolak karena berkasnya berubah.
git update-index --skip-worktree .htaccess public/.htaccess public/.user.ini 2>/dev/null

# 1. Cari PHP 8.3 ke atas yang lengkap. Perintah php bawaan hosting sering masih versi lama.
WAJIB='exit(PHP_VERSION_ID >= 80300 && PHP_SAPI === "cli" && ! array_diff(["gd","zip","pdo_mysql","mbstring","openssl","curl","dom","fileinfo","iconv"], array_map("strtolower", get_loaded_extensions())) ? 0 : 1);'
PHP=
for p in ${PHP_BIN:-} /opt/cpanel/ea-php8{3,4,5}/root/usr/bin/php php /opt/alt/php8{3,4,5}/usr/bin/php /usr/local/bin/ea-php8{3,4,5}; do
  jalur=$(command -v "$p" 2>/dev/null) || continue
  if "$jalur" -r "$WAJIB" >/dev/null 2>&1; then PHP=$jalur; break; fi
done
[ -n "$PHP" ] || gagal "PHP 8.3 ke atas belum ketemu, atau ekstensinya belum lengkap (gd, zip, pdo_mysql, mbstring, openssl, curl, dom, fileinfo). Nyalakan lewat menu versi PHP di cPanel."
echo "PHP: $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

# 2. Pustaka PHP.
COMPOSER_BIN=
for c in "$(command -v composer 2>/dev/null)" /opt/cpanel/composer/bin/composer /usr/local/bin/composer "$HOME/composer.phar" storage/composer.phar; do
  # Di sebagian server, composer cuma skrip pembungkus yang tidak bisa dijalankan lewat PHP pilihan kita.
  [ -f "$c" ] && "$PHP" "$c" --version --no-ansi 2>/dev/null | grep "Composer version" >/dev/null && { COMPOSER_BIN=$c; break; }
done
if [ -z "$COMPOSER_BIN" ]; then
  echo "Composer tidak ada, diambil dari getcomposer.org."
  url=https://getcomposer.org/download/latest-stable/composer.phar
  ambil() { curl -fsSL --retry 2 --connect-timeout 15 -m 90 "$1" -o "$2" || "$PHP" -d default_socket_timeout=30 -r 'exit(copy($argv[1], $argv[2]) ? 0 : 1);' "$1" "$2"; }
  ambil "$url" storage/composer.phar && ambil "$url.sha256" storage/composer.sha256 &&
    "$PHP" -r 'exit(hash_equals(substr(trim(file_get_contents("storage/composer.sha256")), 0, 64), hash_file("sha256", "storage/composer.phar")) ? 0 : 1);' ||
    { rm -f storage/composer.phar storage/composer.sha256; gagal "Composer gagal diunduh. Tekan Deploy sekali lagi sebentar lagi."; }
  rm -f storage/composer.sha256
  COMPOSER_BIN=storage/composer.phar
fi
export COMPOSER_NO_INTERACTION=1 COMPOSER_MEMORY_LIMIT=-1
rm -f bootstrap/cache/*.php
"$PHP" "$COMPOSER_BIN" install --no-dev --no-scripts --prefer-dist --optimize-autoloader --no-progress --no-ansi && [ -f vendor/autoload.php ] || gagal "Pustaka gagal dipasang. Baca pesan di atas."
"$PHP" artisan package:discover || gagal "Laravel tidak bisa jalan."

# 3. Pengaturan. Berkas .env yang sudah ada tidak pernah ditimpa.
[ -f .env ] || { cp .env.online.example .env; echo ".env baru dibuat."; }
chmod 600 .env
isi() { grep -m1 "^$1=" .env | cut -d= -f2- | tr -d '"\r '"'"; }
[ -n "$(isi APP_KEY)" ] || "$PHP" artisan key:generate --force || gagal "APP_KEY gagal dibuat."
"$PHP" artisan langit:kunci-notifikasi || gagal "Kunci notifikasi gagal dibuat."
[ -n "$(isi DB_DATABASE)" ] && [ -n "$(isi DB_USERNAME)" ] || gagal "Isi DB_DATABASE, DB_USERNAME, dan DB_PASSWORD di .env, lalu Deploy sekali lagi."

# 4. Data. Kalau sudah ada isinya, disalin dulu sebelum tabelnya diubah.
"$PHP" artisan migrate:status >/dev/null 2>&1 && "$PHP" artisan cadangan:buat
"$PHP" artisan migrate --force || gagal "Database belum bisa dibuka. Cek nama, pengguna, dan kata sandinya di .env."
"$PHP" artisan optimize || gagal "Pengaturan gagal disiapkan."

# Berkas baru dari cPanel kadang tidak bisa dibaca server web, dan akibatnya 404.
chmod 711 . && chmod -R u+rwX,go+rX public

# 5. Yang perlu disalin pemiliknya.
echo
echo "SELESAI."
echo
echo "Perintah untuk Cron Jobs, pilih tiap menit (* * * * *):"
echo "$PHP $(pwd)/artisan schedule:run >/dev/null 2>&1"
echo
# Tautannya disimpan juga, supaya tidak hilang waktu Deploy berikutnya.
tautan=storage/logs/tautan-daftar.log
baru=$("$PHP" artisan undang:paypay --kalau-kosong) && [ -n "$baru" ] && echo "$baru" > "$tautan"
[ -f "$tautan" ] && cat "$tautan"
return 0
}

pasang 2>&1 | tee storage/logs/pasang.log
exit "${PIPESTATUS[0]}"
