<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AlarmController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatatController;
use App\Http\Controllers\CeritaController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\HariIniController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\KabarController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PantauController;
use App\Http\Controllers\PengingatController;
use App\Http\Controllers\PesanController;
use App\Http\Controllers\PinController;
use App\Http\Controllers\ProgresController;
use App\Http\Controllers\SelarasController;
use App\Http\Middleware\SesiBaca;
use App\Support\Foto;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'form'])->name('masuk');
    Route::post('/masuk', [AuthController::class, 'masuk']);
    Route::get('/daftar/{token}', [AuthController::class, 'daftarForm'])->middleware('throttle:30,1')->name('daftar');
    Route::post('/daftar/{token}', [AuthController::class, 'daftar'])->middleware('throttle:10,1');
    Route::get('/lupa', [AuthController::class, 'lupaForm'])->name('lupa');
    Route::post('/lupa', [AuthController::class, 'lupa'])->middleware('throttle:10,1');
});

// Tombol di notifikasi. Tidak perlu masuk, karena tautannya bertanda tangan dan cepat hangus.
Route::middleware(['signed:relative', 'throttle:30,1'])->group(function () {
    Route::post('/alarm/{alarm}/{aksi}', [AlarmController::class, 'jawab'])->whereIn('aksi', ['sudah', 'tunda'])->name('alarm.jawab');
    Route::post('/gelas/{user}/{sekali}', [AlarmController::class, 'gelas'])->name('gelas');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('keluar');
    Route::get('/kunci', [PinController::class, 'form'])->name('kunci');
    Route::post('/kunci', [PinController::class, 'cek'])->middleware('throttle:20,1');
    // Tidak lewat kunci PIN, supaya alarmnya tetap bunyi. Isi pesannya tidak ikut kalau terkunci.
    Route::get('/kabar', KabarController::class)->middleware(SesiBaca::class)->name('kabar');
});

Route::middleware(['auth', 'auth.session', 'kunci'])->group(function () {
    Route::get('/', [HariIniController::class, 'index'])->name('hari-ini');

    // Dua-duanya
    Route::get('/pesan', [PesanController::class, 'index'])->name('pesan');
    Route::post('/pesan', [PesanController::class, 'kirim'])->middleware('throttle:20,1');
    Route::delete('/pesan/{message}', [PesanController::class, 'hapus'])->whereNumber('message')->name('pesan.hapus');
    Route::get('/suara/{message}', [PesanController::class, 'suara'])->whereNumber('message')->middleware(SesiBaca::class)->name('suara');
    Route::post('/air', [HariIniController::class, 'air'])->name('air');
    Route::get('/cerita', CeritaController::class)->name('cerita');
    Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal');
    Route::post('/jadwal', [JadwalController::class, 'simpan']);
    Route::put('/jadwal/{item}', [JadwalController::class, 'ubah'])->whereNumber('item')->name('jadwal.ubah');
    Route::delete('/jadwal/{item}', [JadwalController::class, 'hapus'])->whereNumber('item');
    Route::get('/foto', [FotoController::class, 'index'])->name('foto');
    Route::get('/foto/{meal}/{ukuran}', [FotoController::class, 'lihat'])->whereNumber('meal')->whereIn('ukuran', array_keys(Foto::UKURAN))->middleware(SesiBaca::class)->name('foto.lihat');
    Route::get('/akun', [AkunController::class, 'index'])->name('akun');
    Route::put('/akun/sandi', [AkunController::class, 'sandi'])->name('akun.sandi');
    Route::put('/akun/pin', [PinController::class, 'simpan'])->middleware('throttle:10,1')->name('akun.pin');
    Route::delete('/akun/pin', [PinController::class, 'hapus'])->middleware('throttle:10,1');
    Route::get('/kode', [AuthController::class, 'kode'])->name('kode');
    Route::post('/kode', [AuthController::class, 'kodeDisimpan']);
    Route::post('/akun/kode', [AkunController::class, 'kodeBaru'])->middleware('throttle:10,1')->name('akun.kode');
    Route::post('/notifikasi', [AkunController::class, 'langganan']);
    Route::delete('/notifikasi', [AkunController::class, 'berhentiLangganan']);
    Route::post('/notifikasi/uji', [AkunController::class, 'ujiNotifikasi'])->middleware('throttle:5,1');

    // Pay Pay
    Route::middleware('peran:member')->group(function () {
        Route::get('/kenalan', [AkunController::class, 'kenalan'])->name('kenalan');
        Route::put('/kenalan', [AkunController::class, 'simpanProfil'])->name('kenalan.simpan');
        Route::post('/centang/{item}', [HariIniController::class, 'centang'])->name('centang');
        Route::post('/istirahat', [HariIniController::class, 'istirahat'])->name('istirahat');
        Route::post('/selaras', SelarasController::class)->middleware('throttle:30,1')->name('selaras');
        Route::patch('/jadwal/{item}/alarm', [JadwalController::class, 'alarm'])->whereNumber('item')->name('jadwal.alarm');
        Route::patch('/akun/pilihan', [AkunController::class, 'pilihan'])->name('akun.pilihan');
        Route::post('/akun/undang', [AkunController::class, 'undang'])->middleware('throttle:10,1')->name('akun.undang');
        Route::get('/akun/data', [AkunController::class, 'unduh'])->middleware('throttle:5,1')->name('akun.data');
        Route::get('/catat', [CatatController::class, 'index'])->name('catat');
        Route::post('/catat/makan', [CatatController::class, 'makan'])->middleware('throttle:20,1')->name('catat.makan');
        Route::patch('/catat/makan/{meal}', [FotoController::class, 'bagikan'])->whereNumber('meal')->name('foto.bagikan');
        Route::delete('/catat/makan/{meal}', [CatatController::class, 'hapusMakan'])->whereNumber('meal')->name('catat.makan.hapus');
        Route::post('/catat/makan/{meal}/ulangi', [CatatController::class, 'ulangi'])->whereNumber('meal')->middleware('throttle:20,1')->name('catat.makan.ulangi');
        Route::post('/catat/berat', [CatatController::class, 'berat'])->name('catat.berat');
        Route::post('/catat/hari', [CatatController::class, 'hari'])->name('catat.hari');
        Route::get('/progres', [ProgresController::class, 'index'])->name('progres');
        Route::get('/menu', [MenuController::class, 'index'])->name('menu');
        Route::post('/menu/ide', [MenuController::class, 'ide'])->middleware('throttle:10,1')->name('menu.ide');
        Route::post('/menu/pakai', [MenuController::class, 'pakai'])->middleware('throttle:20,1')->name('menu.pakai');
        Route::delete('/menu/pakai/{rencana}', [MenuController::class, 'lepas'])->whereNumber('rencana')->name('menu.lepas');
        Route::post('/menu/tanya', [MenuController::class, 'tanya'])->middleware('throttle:10,1')->name('menu.tanya');
    });

    // Pendamping
    Route::middleware('peran:coach')->group(function () {
        Route::get('/pantau', [PantauController::class, 'index'])->name('pantau');
        Route::post('/jalan', [HariIniController::class, 'jalan'])->name('jalan');
        Route::post('/foto/{meal}/hati', [FotoController::class, 'hati'])->whereNumber('meal')->middleware('throttle:30,1')->name('foto.hati');
        Route::get('/pengingat', [PengingatController::class, 'index'])->name('pengingat');
        Route::post('/pengingat', [PengingatController::class, 'simpan'])->middleware('throttle:20,1');
        Route::post('/pengingat/tulis', [PengingatController::class, 'tulis'])->middleware('throttle:10,1')->name('pengingat.tulis');
        Route::put('/pengingat/{reminder}', [PengingatController::class, 'ubah'])->whereNumber('reminder')->name('pengingat.ubah');
        Route::patch('/pengingat/{reminder}', [PengingatController::class, 'aktif'])->whereNumber('reminder')->name('pengingat.aktif');
        Route::delete('/pengingat/{reminder}', [PengingatController::class, 'hapus'])->whereNumber('reminder');
    });
});
