<?php

namespace Tests\Feature;

use App\Models\Meal;
use App\Models\User;
use App\Services\Push;
use App\Support\Foto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array{string, string, string}> kabar yang dikirim: ke siapa, judul, tautan */
    private array $kabar = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->withoutDefer();
        $this->mock(Push::class)->shouldReceive('kirim')->andReturnUsing(function (User $ke, string $judul, string $isi, string $url) {
            $this->kabar[] = [$ke->name, $judul, $url];

            return 1;
        });
    }

    /** Foto JPEG dengan lokasi GPS di dalamnya, seperti keluaran kamera HP. */
    private function fotoBerlokasi(int $lebar = 1800, int $tinggi = 1200): UploadedFile
    {
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        imagefill($gambar, 0, 0, imagecolorallocate($gambar, 200, 120, 40));
        ob_start();
        imagejpeg($gambar);
        $jpeg = ob_get_clean();
        // Kepala TIFF, lalu IFD0 yang menunjuk ke IFD GPS berisi "S" (lintang selatan).
        $tiff = "II*\0".pack('V', 8).pack('v', 1).pack('vvVV', 0x8825, 4, 1, 26).pack('V', 0)
            .pack('v', 1).pack('vvV', 1, 2, 2)."S\0\0\0".pack('V', 0);
        $exif = "Exif\0\0".$tiff;

        return UploadedFile::fake()->createWithContent('IMG_0001.jpg', substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));
    }

    private function unggah(User $member, array $data = []): Meal
    {
        $this->sebagai($member)->post('/catat/makan', $data + ['slot' => 'makan_siang', 'portion' => 'sedang', 'bagikan' => 1, 'foto' => $this->fotoBerlokasi()], ['Accept' => 'application/json'])
            ->assertOk()->assertJson(['ke' => route('hari-ini')]);

        return Meal::latest('id')->first();
    }

    public function test_foto_dikecilkan_dan_lokasinya_dibuang(): void
    {
        [$member] = $this->pasangan();
        $asli = $this->fotoBerlokasi();
        $this->assertSame('S', exif_read_data($asli->getPathname())['GPSLatitudeRef'] ?? null, 'Foto ujinya harus punya lokasi');

        $meal = $this->unggah($member, ['foto' => $asli]);
        foreach (['besar' => [1440, 960], 'kecil' => [800, 533]] as $ukuran => $harus) {
            $isi = Storage::get(Foto::berkas($meal->photo, $ukuran));
            $this->assertStringNotContainsString('Exif', $isi);
            $this->assertStringNotContainsString('IMG_0001', $meal->photo);
            $this->assertSame($harus, array_slice(getimagesizefromstring($isi), 0, 2));
        }
        $this->assertSame('Makan siang', $meal->judul());
        $this->assertTrue($member->scheduleItems()->firstWhere('kind', 'makan_siang')->checks()->exists());
        $this->sebagai($member)->get('/')->assertSee('Foto hari ini')->assertSee("/foto/{$meal->id}/kecil");
    }

    public function test_hanya_dua_akun_ini_yang_bisa_membuka(): void
    {
        [$member, $coach] = $this->pasangan(['share_meals' => true]);
        $meal = $this->unggah($member);
        $this->flushSession();
        auth()->logout();
        $this->get("/foto/{$meal->id}/besar")->assertRedirect('/masuk');
        foreach ([$member, $coach] as $orang) {
            $r = $this->sebagai($orang)->get("/foto/{$meal->id}/besar")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
            $this->assertStringContainsString('private', $r->headers->get('Cache-Control'));
            $this->sebagai($orang)->get("/foto/{$meal->id}/besar", ['If-None-Match' => $r->headers->get('ETag')])->assertStatus(304);
        }

        // Database menolak peran ganda. Dilepas di sini saja, supaya pemeriksaan di kodenya tetap teruji.
        Schema::table('users', fn ($t) => $t->dropUnique(['role']));
        $lain = User::factory()->create(['name' => 'Lain', 'username' => 'lain']);
        $coachLain = User::factory()->create(['name' => 'Coach lain', 'username' => 'coachlain', 'role' => 'coach', 'partner_id' => $lain->id]);
        $lain->update(['partner_id' => $coachLain->id]);
        $lain->profile()->create(['birth_year' => 1998, 'goal' => 'jaga', 'share_meals' => true, 'onboarded_at' => now()]);
        foreach ([$lain->fresh(), $coachLain->fresh()] as $orang) {
            $this->sebagai($orang)->get("/foto/{$meal->id}/besar")->assertNotFound();
        }
        $this->sebagai($coachLain)->postJson("/foto/{$meal->id}/hati", ['suka' => true])->assertNotFound();
        $this->sebagai($lain)->patchJson("/catat/makan/{$meal->id}", ['bagikan' => false])->assertNotFound();
        $this->get('/storage/'.Foto::berkas($meal->photo, 'besar'))->assertNotFound();
    }

    public function test_pay_pay_memilih_per_foto(): void
    {
        [$member, $coach] = $this->pasangan(['share_meals' => true]);
        $rahasia = $this->unggah($member, ['bagikan' => 0, 'description' => 'Martabak rahasia']);
        $this->assertSame([], $this->kabar);
        $this->sebagai($coach)->get("/foto/{$rahasia->id}/kecil")->assertNotFound();
        foreach (['/pantau', '/foto'] as $url) {
            $this->sebagai($coach)->get($url)->assertOk()->assertDontSee('Martabak rahasia')->assertDontSee("/foto/{$rahasia->id}/");
        }

        $this->sebagai($member)->patchJson("/catat/makan/{$rahasia->id}", ['bagikan' => true])->assertOk();
        $this->sebagai($coach)->get("/foto/{$rahasia->id}/kecil")->assertOk();
        $this->sebagai($coach)->get('/pantau')->assertSee('Martabak rahasia');
        $this->sebagai($member)->patchJson("/catat/makan/{$rahasia->id}", ['bagikan' => false])->assertOk();
        $this->sebagai($coach)->get("/foto/{$rahasia->id}/kecil")->assertNotFound();
    }

    public function test_satu_foto_bisa_dibagikan_walau_catatan_makan_tertutup(): void
    {
        [$member, $coach] = $this->pasangan(['share_meals' => false]);
        $member->meals()->create(['date' => today()->toDateString(), 'slot' => 'sarapan', 'description' => 'Bubur diam-diam', 'portion' => 'kecil']);
        $this->sebagai($coach)->get('/pantau')->assertSee('memilih tidak membagikan');
        $meal = $this->unggah($member, ['description' => 'Soto pamer']);
        $this->assertSame([['Rangga', 'Pay Pay, makan siang', '/pantau']], $this->kabar);
        $this->sebagai($coach)->get('/pantau')->assertSee('Soto pamer')->assertDontSee('Bubur diam-diam');
        $this->sebagai($coach)->get("/foto/{$meal->id}/kecil")->assertOk();
    }

    public function test_berhenti_berbagi_menutup_foto_yang_sudah_dibagikan(): void
    {
        [$member, $coach] = $this->pasangan(['share_meals' => true]);
        $meal = $this->unggah($member);
        $this->sebagai($member)->put('/kenalan', ['birth_year' => 1998, 'height_cm' => 160, 'goal' => 'jaga', 'water_target_ml' => 2000])->assertSessionHasNoErrors();
        $this->assertFalse($member->profile->fresh()->share_meals);
        $this->sebagai($coach->fresh())->get("/foto/{$meal->id}/kecil")->assertNotFound();
        $this->sebagai($member->fresh())->get("/foto/{$meal->id}/kecil")->assertOk();
    }

    public function test_hati_hanya_memberi_kabar_sekali(): void
    {
        [$member, $coach] = $this->pasangan(['share_meals' => true]);
        $meal = $this->unggah($member);
        $this->kabar = [];
        foreach ([true, false, true] as $suka) {
            $this->sebagai($coach)->postJson("/foto/{$meal->id}/hati", ['suka' => $suka])->assertOk();
            $this->assertSame($suka, $meal->fresh()->hearted_at !== null);
        }
        $this->assertSame([['Pay Pay', 'Rangga kasih hati', '/foto']], $this->kabar);
        $this->sebagai($member)->get('/foto')->assertSee('Rangga kasih hati');
        $this->sebagai($member)->postJson("/foto/{$meal->id}/hati", ['suka' => true])->assertRedirect('/');
    }

    public function test_menghapus_catatan_ikut_menghapus_berkasnya(): void
    {
        [$member] = $this->pasangan();
        $meal = $this->unggah($member);
        $this->assertCount(2, Storage::allFiles('foto'));
        $this->sebagai($member)->from('/foto')->delete("/catat/makan/{$meal->id}")->assertRedirect('/foto');
        $this->assertSame([], Storage::allFiles('foto'));
    }

    public function test_berkas_yang_bukan_foto_ditolak(): void
    {
        [$member] = $this->pasangan();
        $kirim = fn (array $data) => $this->sebagai($member)->post('/catat/makan', $data + ['slot' => 'sarapan', 'portion' => 'kecil'], ['Accept' => 'application/json']);
        // Bukan berkas palsu, karena jenis berkas palsu ditebak dari namanya dan bukan dari isinya.
        $php = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($php, '<?php echo 1;');
        $kirim(['foto' => new UploadedFile($php, 'x.jpg', 'image/jpeg', null, true)])->assertUnprocessable()->assertJsonPath('errors.foto.0', 'Foto harus berupa foto JPG, PNG, atau WebP.');
        $kirim(['foto' => UploadedFile::fake()->createWithContent('x.jpg', "\xFF\xD8\xFF\xE0rusak")])->assertUnprocessable()->assertJsonValidationErrors('foto');
        $kirim(['foto' => $this->fotoBerlokasi()->size(7000)])->assertUnprocessable()->assertJsonPath('errors.foto.0', 'Foto terlalu besar.');
        $kirim([])->assertUnprocessable()->assertJsonValidationErrors('description');
        $this->assertSame(0, Meal::count());
        $this->assertSame([], Storage::allFiles('foto'));
    }

    public function test_berkas_tanpa_catatan_dibersihkan(): void
    {
        [$member] = $this->pasangan();
        $meal = $this->unggah($member);
        Storage::put('foto/9/yatim-besar.jpg', 'x');
        $this->artisan('langit:bersihkan-foto')->assertSuccessful();
        $this->assertCount(3, Storage::allFiles('foto')); // baru saja dibuat, jadi ditunggu dulu
        $this->travel(2)->hours();
        $this->artisan('langit:bersihkan-foto')->assertSuccessful();
        $this->assertEqualsCanonicalizing([Foto::berkas($meal->photo, 'besar'), Foto::berkas($meal->photo, 'kecil')], Storage::allFiles('foto'));
    }
}
