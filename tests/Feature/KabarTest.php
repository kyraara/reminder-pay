<?php

namespace Tests\Feature;

use App\Console\Commands\KirimPengingat;
use App\Models\Alarm;
use App\Models\Check;
use App\Models\Message;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Alarm, pesan, dan pantauan yang muncul sendiri tanpa pindah halaman. */
class KabarTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private User $coach;

    private object $push;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-28 12:29:40')); // Senin
        [$this->member, $this->coach] = $this->pasangan(['water_alarm' => false]);
        $this->push = $this->catatNotifikasi();
    }

    private function kabar(User $user): array
    {
        return $this->sebagai($user)->getJson('/kabar')->assertOk()->json();
    }

    public function test_alarm_berbunyi_tanpa_menunggu_cron(): void
    {
        $k = $this->kabar($this->member);
        $this->assertNull($k['alarm']);
        $this->assertSame([20, 'Waktunya makan siang', '12.30', 'Sudah makan'], [$k['berikut']['dalam'], $k['berikut']['judul'], $k['berikut']['jam'], $k['berikut']['aksi'][0]['title']]);
        $this->assertSame([], $this->push->kiriman);

        $this->travelTo('2026-12-28 12:30:00');
        $tiba = $this->kabar($this->member);
        $this->assertSame($k['berikut']['kunci'], $tiba['alarm']['kunci']); // yang sudah tampil di layar tidak dibunyikan dua kali
        $this->assertSame(0, $tiba['alarm']['umur']);
        $this->assertSame(600, $tiba['berikut']['dalam']); // ulangan tepat di menit ke-10
        $this->assertCount(1, $this->push->kiriman);

        $this->kabar($this->member);
        $this->artisan('pengingat:kirim')->assertSuccessful();
        $this->assertCount(1, $this->push->kiriman); // cron tidak mengirimnya lagi

        $this->postJson($tiba['alarm']['aksi'][0]['url'])->assertOk();
        $selesai = $this->kabar($this->member);
        $this->assertNull($selesai['alarm']);
        $this->assertNotSame('makan_siang', $selesai['berikut']['jenis']);
    }

    public function test_bunyi_ketiga_juga_tampil_lalu_berhenti(): void
    {
        foreach (['12:30', '12:40', '12:50'] as $i => $jam) {
            $this->travelTo("2026-12-28 $jam:00");
            $k = $this->kabar($this->member);
            $this->assertStringEndsWith('-'.($i + 1), $k['alarm']['kunci']);
        }
        $this->assertCount(1, $k['alarm']['aksi']);
        $this->travelTo('2026-12-28 13:01:00');
        $this->assertNull($this->kabar($this->member)['alarm']);
        $this->assertCount(3, $this->push->kiriman);
    }

    public function test_tunda_dan_istirahat_membuat_diam(): void
    {
        $this->travelTo('2026-12-28 12:30:45');
        $url = $this->kabar($this->member)['alarm']['aksi'][1]['url'];
        $this->postJson($url)->assertSee('12.40');
        $k = $this->kabar($this->member);
        $this->assertNull($k['alarm']);
        $this->assertSame([555, 'Makan siang, yuk'], [$k['berikut']['dalam'], $k['berikut']['judul']]);

        $this->sebagai($this->member)->post('/istirahat', ['hari' => 1]);
        $this->travelTo('2026-12-28 12:41:00');
        $k = $this->kabar($this->member);
        $this->assertNull($k['alarm']);
        $this->assertNull($k['berikut']);
    }

    public function test_sidik_berubah_karena_orang_lain_dan_bukan_diri_sendiri(): void
    {
        $siang = $this->member->scheduleItems()->firstWhere('kind', 'makan_siang');
        [$aku, $dia] = [$this->kabar($this->member)['sidik'], $this->kabar($this->coach)['sidik']];
        $this->assertSame($aku, $this->kabar($this->member)['sidik']);

        $this->sebagai($this->member)->postJson("/centang/{$siang->id}", ['done' => true])->assertOk();
        $this->assertSame($aku, $this->kabar($this->member)['sidik']);
        $this->assertNotSame($dia, $dia2 = $this->kabar($this->coach)['sidik']);

        $this->sebagai($this->coach)->post('/pesan', ['body' => 'Semangat'])->assertRedirect();
        $this->assertSame($dia2, $this->kabar($this->coach)['sidik']);
        $k = $this->kabar($this->member);
        $this->assertNotSame($aku, $k['sidik']);
        $this->assertSame([1, 'Rangga', 'Semangat'], [$k['belum'], $k['pesan']['dari'], $k['pesan']['isi']]);
        $this->assertSame('Pesan dari Rangga', end($this->push->kiriman)['judul']); // dikirim setelah halaman dijawab
    }

    public function test_pendamping_tidak_menerima_alarm(): void
    {
        $this->travelTo('2026-12-28 12:30:00');
        $this->assertArrayNotHasKey('alarm', $this->kabar($this->coach));
        $this->assertSame(0, Alarm::count());
    }

    public function test_terkunci_pin_tetap_berbunyi_tapi_isi_pesan_tidak_ikut(): void
    {
        $this->member->forceFill(['pin' => '1234'])->save();
        Message::create(['from_id' => $this->coach->id, 'to_id' => $this->member->id, 'body' => 'Rahasia kita']);
        $this->travelTo('2026-12-28 12:30:00');
        $respons = $this->sebagai($this->member)->getJson('/kabar')->assertOk()->assertDontSee('Rahasia');
        $this->assertSame([1, null, null, 'Waktunya makan siang'], [$respons['belum'], $respons['pesan'], $respons['sidik'], $respons['alarm']['judul']]);
        $this->get('/pesan')->assertRedirect('/kunci'); // bertanya kabar tidak membuka kuncinya
    }

    public function test_harus_masuk_dan_tidak_disimpan(): void
    {
        $this->getJson('/kabar')->assertUnauthorized();
        $this->assertStringContainsString('no-store', $this->sebagai($this->member)->getJson('/kabar')->headers->get('Cache-Control'));
    }

    public function test_halaman_membawa_alarm_dan_layar_pembuka(): void
    {
        $this->travelTo('2026-12-28 12:30:10');
        $this->sebagai($this->member)->get('/')->assertSee('id="alarm"', false)->assertViewHas('kabar', fn ($k) => $k['berikut']['dalam'] === 0);
        $this->get('/progres')->assertSee('id="alarm"', false);
        $this->sebagai($this->coach)->get('/pantau')->assertDontSee('id="alarm"', false)->assertDontSee('apple-touch-startup-image', false);
        $this->sebagai($this->coach)->get('/pantau', ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 26_0 like Mac OS X)'])->assertSee('apple-touch-startup-image', false);
        preg_match_all('/startup-image.*href="(.+?)"/', $this->get('/pantau', ['User-Agent' => 'iPhone'])->getContent(), $m);
        $this->assertCount(26, $m[1]);
        foreach ($m[1] as $gambar) {
            $this->assertFileExists(public_path($gambar));
        }
        $this->assertSame(0, Check::count());
    }

    public function test_bekal_service_worker_lengkap(): void
    {
        // Satu berkas hilang saja membuat service worker gagal dipasang, dan notifikasinya ikut mati.
        preg_match('/BEKAL = \[(.+?)\]/', file_get_contents(public_path('sw.js')), $m);
        preg_match_all("/'(.+?)'/", $m[1], $berkas);
        $this->assertContains('/buka.html', $berkas[1]);
        foreach ($berkas[1] as $b) {
            $this->assertFileExists(public_path($b));
        }
    }

    public function test_pendamping_diberi_tahu_kalau_cron_berhenti(): void
    {
        $this->assertTrue(KirimPengingat::mati());
        $this->artisan('pengingat:kirim')->assertSuccessful();
        $this->assertFalse(KirimPengingat::mati());
        $this->travel(11)->minutes();
        $this->assertTrue(KirimPengingat::mati());
        $this->app['env'] = 'production';
        $this->sebagai($this->coach)->get('/pantau')->assertSee('Cron Jobs');
    }
}
