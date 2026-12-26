@echo off
title Reminder Pay Pay
cd /d "%~dp0"

rem Cari PHP: dari PATH dulu, lalu dari folder Laragon.
set "PHPEXE="
for /f "delims=" %%i in ('where php 2^>nul') do if not defined PHPEXE set "PHPEXE=%%i"
if not defined PHPEXE for /d %%d in ("%~dp0..\..\bin\php\php-8.3*") do if exist "%%d\php.exe" set "PHPEXE=%%d\php.exe"
if not defined PHPEXE (
  echo PHP belum ketemu. Buka lewat terminal Laragon, lalu jalankan lagi.
  pause
  exit /b 1
)

rem Notifikasi butuh openssl.cnf bawaan PHP.
for %%i in ("%PHPEXE%") do set "OPENSSL_CONF=%%~dpiextras\ssl\openssl.cnf"

"%PHPEXE%" artisan migrate --force || (echo Database belum bisa dibuka. Nyalakan MySQL di Laragon dulu. & pause & exit /b 1)
"%PHPEXE%" artisan langit:kunci-notifikasi

rem Kalau belum ada akun, buat tautan daftar buat Pay Pay.
"%PHPEXE%" artisan undang:paypay --kalau-kosong

rem Jendela kedua mengirim pengingat tiap menit. Jangan ditutup.
start "Reminder Pay Pay, pengirim pengingat" /min "%PHPEXE%" artisan schedule:work

echo.
echo Buka http://localhost:8000 di browser. Tutup dua jendela ini untuk berhenti.
"%PHPEXE%" artisan serve --port=8000
