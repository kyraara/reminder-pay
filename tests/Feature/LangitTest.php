<?php

namespace Tests\Feature;

use App\Http\Controllers\PengingatController;
use App\Models\Message;
use App\Models\User;
use App\Services\Push;
use App\Support\Harian;
use App\Support\Langit;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LangitTest extends TestCase
{
    use RefreshDatabase;

    private function jam(string $jam): void
    {
        $this->travelTo(CarbonImmutable::parse("2026-12-28 $jam")); // Senin
    }

    public function test_langit_ikut_jam(): void
    {
        $this->pasangan(); // tanpa akun, /masuk tidak menampilkan formulir
        foreach (['03:59' => 'malam', '04:00' => 'pagi', '10:59' => 'pagi', '11:00' => 'siang', '15:00' => 'sore', '17:59' => 'sore', '18:00' => 'malam'] as $jam => $fase) {
            $this->jam($jam);
            $this->assertSame($fase, Langit::fase(), $jam);
            $this->get('/masuk')->assertOk()->assertSee("data-langit=\"$fase\"", false);
        }
    }

    public function test_titik_jadwal_urut_dan_tidak_bertumpuk(): void
    {
        $this->jam('13:05');
        [$member] = $this->pasangan();
        foreach (['07:00', '07:05', '07:10', '23:30'] as $time) {
            $member->scheduleItems()->create(['kind' => 'lainnya', 'title' => 'Vitamin', 'time' => $time, 'days' => [1, 2, 3, 4, 5, 6, 7]]);
        }
        $titik = Langit::busur(Harian::items($member, CarbonImmutable::now()), CarbonImmutable::now())['titik'];
        $this->assertCount(10, $titik);
        foreach (array_slice($titik, 1) as $i => [$x, $y]) {
            $this->assertGreaterThan($titik[$i][0], $x);
            $this->assertGreaterThan(24, hypot($x - $titik[$i][0], $y - $titik[$i][1]), 'Titik bergaris tengah 24');
        }
    }

    public function test_bagian_langit_menunjuk_jadwal_berikutnya(): void
    {
        [$member] = $this->pasangan();
        $member->scheduleItems()->delete();
        $baru = fn ($kind, $title, $time) => $member->scheduleItems()->create(compact('kind', 'title', 'time') + ['days' => [1, 2, 3, 4, 5, 6, 7]]);
        $siang = $baru('makan_siang', 'Makan siang', '12:30');
        $jalan = $baru('olahraga', 'Jalan kaki', '16:00');

        $this->jam('12:55'); // baru lewat 25 menit, jadi masih ditawarkan
        $this->sebagai($member)->get('/')->assertSee('lewat 25 menit')->assertSee('/catat?slot=makan_siang#makan', false);

        // Setelah dicentang, potongan langit yang dikirim balik pindah ke jadwal sesudahnya.
        $atas = $this->sebagai($member)->postJson("/centang/{$siang->id}", ['done' => true, 'fase' => 'siang'])->json('atas');
        $this->assertStringContainsString('Jam 16.00, 3 jam 5 menit lagi', $atas);
        $this->assertStringContainsString("data-beres=\"{$jalan->id}\"", $atas);

        $atas = $this->sebagai($member)->postJson("/centang/{$jalan->id}", ['done' => true])->json('atas');
        $this->assertStringContainsString('Semua beres', $atas);

        $this->jam('00:30'); // lewat tengah malam, tidak salah menghitung ke hari sebelumnya
        $this->sebagai($member)->get('/')->assertOk()->assertSee('Belum tidur')->assertSee('Makan siang');
    }

    public function test_tata_letak_ikut_halaman_yang_terbuka(): void
    {
        $this->jam('18:02');
        [$member] = $this->pasangan();
        $item = $member->scheduleItems()->firstWhere('kind', 'sarapan');
        $kirim = fn ($fase) => $this->sebagai($member)->postJson("/centang/{$item->id}", ['done' => true, 'fase' => $fase])->assertOk()->json('atas');
        $this->assertStringNotContainsString('Berikutnya', $kirim('sore'));
        $this->assertStringContainsString('Berikutnya', $kirim('malam'));
        $this->assertStringContainsString('Berikutnya', $kirim('ngawur'));
    }

    public function test_perasaan_dari_layar_malam(): void
    {
        $this->jam('20:15');
        [$member] = $this->pasangan();
        $member->dayLog('2026-12-28')->fill(['sleep_hours' => 7, 'note' => 'Enak'])->save();
        $this->sebagai($member)->get('/')->assertSee('Gimana rasanya hari ini?');
        $this->sebagai($member)->postJson('/catat/hari', ['mood' => 4])->assertOk()->assertJson(['ok' => true]);
        $this->sebagai($member)->postJson('/catat/hari', ['mood' => 9])->assertStatus(422);

        // Tidur dan catatan yang sudah diisi tidak ikut terhapus.
        $log = $member->dayLog('2026-12-28')->refresh();
        $this->assertSame([4, 7.0, 'Enak'], [(int) $log->mood, (float) $log->sleep_hours, $log->note]);
    }

    public function test_pengingat_langsung_masuk_ke_pesan(): void
    {
        $this->jam('13:05');
        [$member, $coach] = $this->pasangan();
        $this->mock(Push::class)->shouldReceive('kirim')->once()
            ->withArgs(fn (User $u, $judul, $isi) => $u->is($member) && $judul === 'Dari Rangga' && $isi === 'Minum dulu ya')->andReturn(1);
        $this->sebagai($coach)->post('/pengingat', ['kapan' => 'sekarang', 'body' => 'Minum dulu ya', 'soal' => 'minum'])
            ->assertRedirect('/pengingat')->assertSessionHas('ok', 'Terkirim ke HP Pay Pay.');

        $this->assertDatabaseCount('reminders', 0);
        $this->assertTrue((bool) Message::where('to_id', $member->id)->sole()->is_reminder);
        $this->sebagai($member)->post('/pengingat', ['kapan' => 'sekarang', 'body' => 'x'])->assertRedirect('/');
        $this->assertDatabaseCount('messages', 1);
        $this->sebagai($coach)->post('/pengingat', ['kapan' => 'sekarang', 'body' => ''])->assertSessionHasErrors('body');
    }

    public function test_pantau_menawarkan_pengingat_yang_cocok(): void
    {
        $this->jam('13:30');
        [, $coach] = $this->pasangan();
        $this->sebagai($coach)->get('/pantau')->assertOk()->assertSee('Bisa kamu ingatkan')->assertSee('/pengingat?soal=makan', false);
        $this->sebagai($coach)->get('/pengingat?soal=tidur')->assertOk()->assertSee(PengingatController::KALIMAT['tidur'][0]);
        $this->sebagai($coach)->get('/pengingat?soal=ngawur')->assertOk()->assertSee(PengingatController::KALIMAT['minum'][0]);
    }

    public function test_semua_halaman_terbuka_di_tiap_waktu(): void
    {
        [$member, $coach] = $this->pasangan();
        foreach (['07:30', '13:00', '16:30', '20:15'] as $jam) {
            $this->jam($jam);
            foreach (['/', '/progres', '/menu', '/catat', '/jadwal', '/pesan', '/akun'] as $alamat) {
                $this->sebagai($member)->get($alamat)->assertOk()->assertSee('<title>', false)->assertDontSee('Pepaya |');
            }
            foreach (['/pantau', '/pengingat', '/jadwal', '/pesan', '/akun'] as $alamat) {
                $this->sebagai($coach)->get($alamat)->assertOk();
            }
        }
    }
}
