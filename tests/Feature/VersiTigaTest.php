<?php

namespace Tests\Feature;

use App\Models\Check;
use App\Models\Message;
use App\Models\User;
use App\Support\Cadangan;
use App\Support\Cerita;
use App\Support\Harian;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class VersiTigaTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private User $coach;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(CarbonImmutable::parse('2026-12-28 13:05')); // Senin
        [$this->member, $this->coach] = $this->pasangan();
    }

    private static function menu(string $nama): array
    {
        return ['nama' => $nama, 'bahan' => ['tahu', 'jamur'], 'cara' => 'Kukus 20 menit.'];
    }

    public function test_ide_menu_jadi_jadwal(): void
    {
        $this->sebagai($this->member);
        $this->postJson('/menu/pakai', ['slot' => 'makan_malam', 'menu' => [self::menu('Pepes tahu')]])->assertOk()->assertJson(['teks' => 'Masuk ke makan malam hari ini jam 19.00, alarmnya menyala.']);
        $this->get('/')->assertSee('Pepes tahu');
        $this->postJson('/menu/pakai', ['slot' => 'sarapan', 'menu' => [self::menu('Ubi')]])->assertSee('besok'); // sudah lewat
        $this->postJson('/menu/pakai', ['slot' => 'makan_malam', 'menu' => array_map(fn ($n) => self::menu("Menu $n"), range(1, 7))])->assertOk();
        $malam = $this->member->menuPlans()->where('slot', 'makan_malam')->orderBy('date')->get();
        $this->assertSame(['2026-12-28', '2027-01-03'], [$malam->first()->date, $malam->last()->date]);
        $this->assertSame('Menu 1', $malam->first()->name); // yang lama diganti

        $this->get('/menu')->assertSee('Menu 7');
        $this->delete("/menu/pakai/{$malam->first()->id}")->assertRedirect('/menu');
        $this->assertSame(6, $this->member->menuPlans()->where('slot', 'makan_malam')->count());
    }

    public function test_menu_seminggu_selalu_tujuh(): void
    {
        $this->sebagai($this->member)->postJson('/menu/ide', ['slot' => 'makan_siang', 'seminggu' => 1])->assertOk()->assertJsonCount(7, 'menu')->assertJson(['dariAi' => false]);
        $this->postJson('/menu/ide', ['slot' => 'makan_siang'])->assertJsonCount(3, 'menu');
    }

    public function test_menu_di_hari_yang_ada_jadwalnya_saja(): void
    {
        $this->member->scheduleItems()->where('kind', 'makan_siang')->delete();
        $this->sebagai($this->member)->postJson('/menu/pakai', ['slot' => 'makan_siang', 'menu' => [self::menu('Soto')]])->assertOk();
        $baru = $this->member->scheduleItems()->where('kind', 'makan_siang')->sole();
        $this->assertTrue($baru->alarm);
        $baru->update(['days' => [5]]);
        $this->postJson('/menu/pakai', ['slot' => 'makan_siang', 'menu' => [self::menu('Pecel')]])->assertSee('Jumat');
    }

    public function test_hari_istirahat_tidak_dihitung_bolong(): void
    {
        $this->sebagai($this->member)->post('/istirahat', ['hari' => 3])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Hari istirahat')->assertSee('Lanjut lagi');
        $this->sebagai($this->coach)->get('/pantau')->assertOk()->assertSee('Lagi istirahat')->assertDontSee('Bisa kamu ingatkan');
        $r = Harian::ringkasan($this->member, CarbonImmutable::now(), CarbonImmutable::now()->addDays(3));
        $this->assertSame([true, true, true, false], array_values(array_column($r, 'istirahat')));
        $this->assertSame([0, 0, 0], array_slice(array_column($r, 'total'), 0, 3));
        $this->sebagai($this->member)->get('/progres')->assertOk();

        $this->post('/istirahat', ['hari' => 0]);
        $this->assertSame(0, $this->member->dayLogs()->where('rest', true)->count());
        $this->post('/istirahat', ['hari' => 30])->assertSessionHasErrors('hari');
    }

    public function test_ulangi_makan_kemarin(): void
    {
        $lama = $this->member->meals()->create(['date' => '2026-12-27', 'slot' => 'makan_siang', 'description' => 'Soto ayam', 'portion' => 'kecil', 'photo' => 'makan/x']);
        $this->sebagai($this->member)->get('/catat')->assertSee('Soto ayam');
        $this->post("/catat/makan/{$lama->id}/ulangi")->assertRedirect();
        $baru = $this->member->meals()->where('date', '2026-12-28')->sole();
        $this->assertSame(['Soto ayam', 'kecil', null], [$baru->description, $baru->portion, $baru->photo]);
        $this->assertSame(1, Check::count());
    }

    public function test_angka_berat_bisa_disembunyikan(): void
    {
        foreach ([['2026-12-20', 66.6], ['2026-12-27', 65.1]] as [$date, $kg]) {
            $this->member->weights()->create(compact('date', 'kg'));
        }
        $this->sebagai($this->member)->get('/progres')->assertSee('65,1 kg');
        $this->patchJson('/akun/pilihan', ['nama' => 'hide_weight', 'nilai' => true])->assertOk();
        $this->get('/progres')->assertDontSee('65,1')->assertDontSee('66,6')->assertSee('Turun pelan');
        $this->get('/catat')->assertDontSee('65,1');
        $this->patchJson('/akun/pilihan', ['nama' => 'share_weight', 'nilai' => true])->assertStatus(422);
    }

    public function test_jalan_bareng(): void
    {
        $this->sebagai($this->member)->get('/')->assertDontSee('Bareng hari ini');
        $this->sebagai($this->coach)->postJson('/air', ['ml' => 500])->assertJson(['ml' => 500]);
        $this->postJson('/jalan', ['jalan' => true])->assertJson(['jalan' => true]);
        $this->assertSame(0, $this->member->dayLog('2026-12-28')->water_ml);
        $this->sebagai($this->member)->get('/')->assertSee('Rangga sudah minum 2 gelas dan sudah jalan kaki.');
    }

    public function test_cerita_mingguan(): void
    {
        $this->sebagai($this->member)->get('/cerita')->assertRedirect('/');
        $this->travelTo('2027-01-03 19:00:00'); // Minggu malam
        $this->member->dayLogs()->create(['date' => '2026-12-29', 'water_ml' => 2000]);
        foreach ($this->member->scheduleItems()->whereIn('kind', ['sarapan', 'makan_siang'])->get() as $i) {
            Check::create(['schedule_item_id' => $i->id, 'date' => '2026-12-30']);
        }
        foreach ([['2026-12-22', 60], ['2027-01-02', 58.7]] as [$date, $kg]) {
            $this->member->weights()->create(compact('date', 'kg'));
        }
        $this->sebagai($this->member)->get('/cerita')->assertOk()->assertSee('Rabu')->assertSee('8 gelas')->assertSee('Pelan‑pelan turun')->assertDontSee('58,7');
        $this->sebagai($this->coach)->get('/cerita')->assertOk()->assertDontSee('Pelan‑pelan turun'); // beratnya tidak dibagikan
        $push = $this->catatNotifikasi();
        $this->artisan('cerita:kabari')->assertSuccessful();
        $this->assertSame('/cerita', $push->kiriman[0]['url']);
        $this->assertFalse(Cerita::kosong(Cerita::data($this->member, Cerita::senin(CarbonImmutable::now()))));
    }

    public function test_pesan_suara_hanya_untuk_berdua(): void
    {
        $push = $this->catatNotifikasi();
        // Kepala berkas Ogg yang sah, cukup untuk dikenali.
        $isi = "OggS\0\x02".str_repeat("\0", 8).'abcd'.str_repeat("\0", 8)."\x01\x13OpusHead\x01\x01\x38\x01\x80\xbb\0\0\0\0\0".str_repeat("\0", 400);
        $berkas = function (string $isi, string $nama = 'suara') { // berkas sungguhan, supaya isinya ikut diperiksa
            file_put_contents($path = tempnam(sys_get_temp_dir(), 'uji'), $isi);

            return new UploadedFile($path, $nama, null, null, true);
        };
        $this->sebagai($this->coach)->postJson('/pesan', ['suara' => $berkas($isi), 'detik' => 7])->assertOk();
        $pesan = Message::sole();
        $this->assertSame(7, $pesan->audio_seconds);
        $this->assertSame('Pesan suara dari Rangga', $push->kiriman[0]['judul']);
        Storage::assertExists($pesan->audio);
        $this->sebagai($this->member)->get('/')->assertSee('data-suara', false);
        $this->get("/suara/{$pesan->id}")->assertOk()->assertHeader('Content-Type', 'audio/ogg');
        $this->get("/suara/{$pesan->id}", ['Range' => 'bytes=0-9'])->assertStatus(206);
        $this->delete("/pesan/{$pesan->id}")->assertNotFound(); // bukan kirimannya
        $lain = User::factory()->create(['role' => 'lain', 'username' => 'lain']);
        $this->sebagai($lain)->get("/suara/{$pesan->id}")->assertNotFound();
        $this->sebagai($this->coach)->delete("/pesan/{$pesan->id}")->assertRedirect('/pesan');
        Storage::assertMissing($pesan->audio);

        $this->postJson('/pesan', ['suara' => $berkas('<?php echo 1;', 'suara.ogg'), 'detik' => 3])->assertStatus(422);
        $this->postJson('/pesan', ['suara' => $berkas($isi), 'detik' => 90])->assertStatus(422);
        $this->postJson('/pesan', [])->assertStatus(422);
    }

    public function test_catatan_tanpa_sinyal_masuk_sekali_saja(): void
    {
        $sarapan = $this->member->scheduleItems()->firstWhere('kind', 'sarapan');
        $timbang = $this->member->scheduleItems()->firstWhere('kind', 'timbang'); // hanya Minggu
        $aksi = [
            ['kode' => 'a', 'jenis' => 'centang', 'tanggal' => '2026-12-28', 'item' => $sarapan->id, 'done' => true],
            ['kode' => 'b', 'jenis' => 'air', 'tanggal' => '2026-12-28', 'ml' => 750],
            ['kode' => 'c', 'jenis' => 'air', 'tanggal' => '2026-12-28', 'ml' => -250],
            ['kode' => 'd', 'jenis' => 'air', 'tanggal' => '2026-12-20', 'ml' => 250], // basi
            ['kode' => 'e', 'jenis' => 'centang', 'tanggal' => '2026-12-28', 'item' => $timbang->id, 'done' => true],
            ['kode' => 'f', 'jenis' => 'centang', 'tanggal' => '2026-12-28', 'item' => 9999, 'done' => true],
        ];
        $this->sebagai($this->member)->postJson('/selaras', ['aksi' => $aksi])->assertOk();
        $this->postJson('/selaras', ['aksi' => $aksi])->assertOk();
        $this->assertSame([$sarapan->id], Check::pluck('schedule_item_id')->all());
        $this->assertSame(500, $this->member->dayLog('2026-12-28')->water_ml);
        $this->assertSame(1, $this->member->dayLogs()->count());
        $this->sebagai($this->coach)->postJson('/selaras', ['aksi' => $aksi])->assertRedirect('/');
    }

    public function test_cadangan_bisa_dipulihkan(): void
    {
        $this->member->meals()->create(['date' => '2026-12-28', 'slot' => 'sarapan', 'description' => 'Bubur "enak"', 'portion' => 'kecil']);
        $this->member->dayLogs()->create(['date' => '2026-12-28', 'water_ml' => 750]);
        $this->artisan('cadangan:buat')->assertSuccessful();
        $berkas = basename(Cadangan::daftar()[0]);

        $this->travel(1)->minutes();
        $this->member->meals()->delete();
        $this->member->update(['name' => 'Berubah']);
        $this->artisan('cadangan:pulihkan', ['berkas' => $berkas, '--force' => true])->assertSuccessful();
        $this->assertSame('Pay Pay', User::firstWhere('role', 'member')->name);
        $this->assertSame('Bubur "enak"', $this->member->meals()->sole()->description);
        $this->assertSame(750, $this->member->dayLog('2026-12-28')->water_ml);
        $this->assertTrue(password_verify('sandi-uji-123', $this->member->fresh()->password));
        $this->assertCount(2, Cadangan::daftar());
        $this->artisan('cadangan:pulihkan', ['berkas' => 'tidak-ada', '--force' => true])->assertFailed();

        foreach (range(1, 16) as $i) {
            $this->travel(1)->minutes();
            Cadangan::buat();
        }
        $this->assertCount(14, Cadangan::daftar());
    }

    public function test_pay_pay_mengunduh_datanya(): void
    {
        $this->member->meals()->create(['date' => '2026-12-28', 'slot' => 'sarapan', 'description' => 'Bubur', 'portion' => 'kecil']);
        $res = $this->sebagai($this->member)->get('/akun/data')->assertOk()->assertDownload('data-pay-pay-2026-12-28.zip');
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()));
        $data = json_decode($zip->getFromName('data.json'), true);
        $zip->close();
        $this->assertSame('Bubur', $data['makan'][0]['description']);
        $this->assertArrayNotHasKey('password', $data);
        $this->sebagai($this->coach)->get('/akun/data')->assertRedirect('/');
    }
}
