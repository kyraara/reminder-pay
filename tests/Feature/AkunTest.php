<?php

namespace Tests\Feature;

use App\Models\Invite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkunTest extends TestCase
{
    use RefreshDatabase;

    private const AKUN = ['name' => 'Pay Pay', 'username' => 'PayPay', 'password' => 'rahasia-satu'];

    public function test_pay_pay_mendaftar_lalu_mengundang_pendamping_dan_pendaftaran_tertutup(): void
    {
        $this->get('/masuk')->assertOk()->assertSee('Belum ada akun');
        $this->get('/daftar/asal-tebak')->assertNotFound();

        $tautan = Invite::buat('member', 24);
        $this->get($tautan)->assertOk();
        $this->post($tautan, ['password' => 'pendek'] + self::AKUN)->assertSessionHasErrors('password');
        $this->post($tautan, self::AKUN)->assertRedirect('/kode');
        $member = User::sole();
        $this->assertSame(['member', 'paypay', null], [$member->role, $member->username, $member->partner_id]);
        $this->assertSame(3, $member->scheduleItems()->where('alarm', true)->count());
        $this->assertMatchesRegularExpression('/[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}/', $this->get('/kode')->assertOk()->getContent());
        $this->post('/kode')->assertRedirect('/');
        $this->get('/kode')->assertRedirect('/'); // cuma tampil sekali

        // Tanpa pendamping, semua halaman tetap jalan.
        $member->profile->update(['onboarded_at' => now(), 'birth_year' => 1998]);
        foreach (['/', '/catat', '/progres', '/menu', '/jadwal', '/akun', '/foto', '/kenalan'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/pesan')->assertRedirect('/akun#undang');

        $this->post('/akun/undang')->assertRedirect('/akun#undang');
        $undangan = session('tautan');
        $this->get('/akun')->assertSee($undangan);
        $this->flushSession();
        auth()->logout();
        $this->get($tautan)->assertNotFound(); // tautan Pay Pay sudah terpakai

        $this->post($undangan, ['name' => 'Rangga', 'username' => 'rangga', 'password' => 'rahasia-dua'])->assertRedirect('/kode');
        $coach = User::firstWhere('role', 'coach');
        $this->assertTrue($member->fresh()->partner->is($coach) && $coach->partner->is($member));
        $this->get('/pantau')->assertOk();

        $this->sebagai($member->fresh())->post('/akun/undang')->assertNotFound();
        $this->flushSession();
        auth()->logout();
        $this->get($undangan)->assertNotFound();
        $this->get(Invite::buat('coach', 24))->assertNotFound();
        $this->get(Invite::buat('member', 24))->assertNotFound();
        $this->artisan('undang:paypay')->assertFailed();
    }

    public function test_undangan_kedaluwarsa_dan_yang_lama_hangus(): void
    {
        $lama = Invite::buat('member', 24);
        $baru = Invite::buat('member', 24);
        $this->get($lama)->assertNotFound();
        $this->get($baru)->assertOk();
        $this->travel(25)->hours();
        $this->post($baru, self::AKUN)->assertNotFound();
        $this->assertSame(0, User::count());
    }

    public function test_perintah_undang_tidak_menghanguskan_tautan_yang_sudah_dikirim(): void
    {
        $tautan = Invite::buat('member', 24);
        $this->artisan('undang:paypay --kalau-kosong')->assertSuccessful();
        $this->get($tautan)->assertOk();
    }

    public function test_lupa_kata_sandi_pakai_kode_pemulihan(): void
    {
        [$member] = $this->pasangan();
        $member->forceFill(['recovery_code' => 'ABCD2346EFGH', 'pin' => '1234'])->save();
        $isi = ['username' => 'paypay', 'password' => 'sandi-baru-1'];
        $this->post('/lupa', $isi + ['kode' => 'ABCD-2346-EFGX'])->assertSessionHasErrors('kode');
        $this->post('/lupa', ['username' => 'tidakada'] + $isi + ['kode' => 'ABCD-2346-EFGH'])->assertSessionHasErrors('kode');
        $this->post('/lupa', $isi + ['kode' => 'abcd 2346 efgh'])->assertRedirect('/kode');
        $this->assertAuthenticatedAs($member);
        $this->assertTrue(password_verify('sandi-baru-1', $member->fresh()->password));
        $this->assertNull($member->fresh()->pin);

        $this->flushSession();
        auth()->logout();
        $this->post('/lupa', $isi + ['kode' => 'ABCD-2346-EFGH'])->assertSessionHasErrors('kode'); // kode lama hangus
    }

    public function test_pin_mengunci_setelah_lima_menit(): void
    {
        [$member] = $this->pasangan();
        $this->sebagai($member)->get('/akun');
        $this->put('/akun/pin', ['pin' => '4821', 'pin_confirmation' => '4821', 'sandi_pin' => 'salah'])->assertSessionHasErrors('sandi_pin');
        $this->put('/akun/pin', ['pin' => '4821', 'pin_confirmation' => '4821', 'sandi_pin' => 'sandi-uji-123'])->assertSessionHasNoErrors();
        $this->get('/progres')->assertOk();
        $this->travel(4)->minutes();
        $this->get('/progres')->assertOk();
        $this->travel(6)->minutes();
        $this->get('/progres')->assertRedirect('/kunci');
        $this->postJson('/air', ['ml' => 250])->assertStatus(423);
        $this->get('/kunci')->assertOk();
        $this->get('/foto/1/kecil', ['Accept' => 'image/avif,image/webp,*/*'])->assertStatus(423);
        $this->get('/progres', ['Accept' => 'text/html,*/*', 'Sec-Fetch-Dest' => 'empty'])->assertRedirect('/kunci'); // begini bentuknya kalau lewat service worker
        $this->postJson('/kunci', ['pin' => '0000'])->assertStatus(422);
        $this->get('/')->assertRedirect('/kunci');
        $this->get('/progres')->assertRedirect('/kunci');
        $this->postJson('/kunci', ['pin' => '4821'])->assertOk()->assertJson(['ke' => url('/progres')]);
        $this->get('/progres')->assertOk();

        $this->travel(6)->minutes();
        foreach (range(1, 5) as $i) {
            $this->postJson('/kunci', ['pin' => '0000']);
        }
        $this->postJson('/kunci', ['pin' => '4821'])->assertStatus(422); // ditahan dulu walau benar

        $this->travel(16)->minutes();
        $this->postJson('/kunci', ['pin' => '4821'])->assertOk();
        $this->delete('/akun/pin', ['sandi_pin' => 'sandi-uji-123'])->assertSessionHasNoErrors();
        $this->travel(1)->hours();
        $this->get('/')->assertOk();
    }

    public function test_masuk_dan_dibatasi_setelah_lima_kali_salah(): void
    {
        $this->pasangan();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['username' => 'paypay', 'password' => 'salah']);
        }
        $this->post('/masuk', ['username' => 'paypay', 'password' => 'sandi-uji-123'])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->travel(6)->minutes();
        $this->post('/masuk', ['username' => 'PayPay', 'password' => 'sandi-uji-123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_semua_halaman_terbuka_dan_peran_tidak_tertukar(): void
    {
        [$member, $coach] = $this->pasangan();
        foreach (['/', '/catat', '/progres', '/menu', '/pesan', '/jadwal', '/akun', '/kenalan', '/foto'] as $url) {
            $this->sebagai($member)->get($url)->assertOk();
        }
        foreach (['/pantau', '/pengingat', '/pesan', '/jadwal', '/akun'] as $url) {
            $this->sebagai($coach)->get($url)->assertOk();
        }
        $this->sebagai($member)->get('/pantau')->assertRedirect('/');
        $this->sebagai($coach)->get('/catat')->assertRedirect('/');
        auth()->logout();
        $this->get('/pesan')->assertRedirect('/masuk');
    }

    public function test_pay_pay_mengisi_profil_dulu(): void
    {
        [$member] = $this->pasangan(['onboarded_at' => null]);
        $this->sebagai($member)->get('/')->assertRedirect('/kenalan');
        $this->sebagai($member)->get('/menu')->assertRedirect('/kenalan');
    }

    public function test_target_berat_yang_tidak_aman_ditolak(): void
    {
        [$member] = $this->pasangan();
        $kirim = fn (array $d) => $this->sebagai($member)->put('/kenalan', $d + ['birth_year' => 1998, 'height_cm' => 160, 'kg' => '65,5', 'goal' => 'turun', 'water_target_ml' => 2000]);

        $kirim(['target_weight' => '45'])->assertSessionHasErrors('target_weight'); // IMT di bawah 18,5
        $kirim(['target_weight' => '58', 'birth_year' => now()->year - 17])->assertSessionHasErrors('target_weight');
        $kirim(['target_weight' => '58', 'has_condition' => 1])->assertSessionHasErrors('target_weight');
        $kirim(['target_weight' => '58', 'has_condition' => 1, 'doctor_ok' => 1])->assertSessionHasNoErrors();
        $kirim(['target_weight' => '58,5'])->assertSessionHasNoErrors();
        $this->assertEquals(58.5, $member->profile->fresh()->target_weight);
        $this->assertEquals(65.5, $member->weights()->first()->kg);
    }

    public function test_langganan_notifikasi_hanya_ke_server_browser_resmi(): void
    {
        [$member] = $this->pasangan();
        $kirim = fn (string $url) => $this->sebagai($member)->postJson('/notifikasi', ['endpoint' => $url, 'keys' => ['p256dh' => 'a', 'auth' => 'b']]);
        foreach (['https://evil.test/x', 'http://fcm.googleapis.com/x', 'https://fcm.googleapis.com.evil.test/x', 'https://127.0.0.1/x', 'https://fcm.googleapis.com:8443/x', 'https://evilpush.apple.com/x'] as $url) {
            $kirim($url)->assertStatus(422);
        }
        $kirim('https://fcm.googleapis.com/fcm/send/abc')->assertOk();
        $kirim('https://web.push.apple.com/abc')->assertOk();
        $this->assertSame(2, $member->pushSubscriptions()->count());
    }

    public function test_ganti_kata_sandi(): void
    {
        [$member] = $this->pasangan();
        $this->sebagai($member)->get('/akun')->assertOk();
        $this->put('/akun/sandi', ['current_password' => 'salah', 'password' => 'sandi-baru-1', 'password_confirmation' => 'sandi-baru-1'])->assertSessionHasErrors('current_password');
        $this->put('/akun/sandi', ['current_password' => 'sandi-uji-123', 'password' => 'sandi-baru-1', 'password_confirmation' => 'sandi-baru-1'])->assertSessionHasNoErrors();
        $this->get('/akun')->assertOk(); // tetap masuk di HP ini
        $this->assertTrue(password_verify('sandi-baru-1', $member->fresh()->password));
    }
}
