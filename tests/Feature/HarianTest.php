<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Reminder;
use App\Models\User;
use App\Support\Harian;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HarianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-28 13:05')); // Senin
    }

    public function test_centang_dan_batal_centang(): void
    {
        [$member] = $this->pasangan();
        $sarapan = $member->scheduleItems()->firstWhere('kind', 'sarapan');
        $this->sebagai($member)->postJson("/centang/{$sarapan->id}", ['done' => true])->assertJson(['done' => 1, 'total' => 6]);
        $this->sebagai($member)->postJson("/centang/{$sarapan->id}", ['done' => true])->assertJson(['done' => 1]);
        $this->sebagai($member)->postJson("/centang/{$sarapan->id}", ['done' => false])->assertJson(['done' => 0]);

        $timbang = $member->scheduleItems()->firstWhere('kind', 'timbang'); // hanya Minggu
        $this->sebagai($member)->postJson("/centang/{$timbang->id}", ['done' => true])->assertStatus(422);

        $lain = User::factory()->create(['role' => 'lain']);
        $milikLain = $lain->scheduleItems()->create(['kind' => 'lainnya', 'title' => 'X', 'time' => '08:00', 'days' => [1]]);
        $this->sebagai($member)->postJson("/centang/{$milikLain->id}", ['done' => true])->assertNotFound();
    }

    public function test_mencatat_makan_dan_berat_ikut_mencentang_jadwal(): void
    {
        [$member] = $this->pasangan();
        $this->sebagai($member)->post('/catat/makan', ['slot' => 'makan_siang', 'description' => 'Soto', 'portion' => 'sedang'])->assertRedirect('/catat');
        $items = Harian::items($member, CarbonImmutable::now());
        $this->assertTrue($items->firstWhere('kind', 'makan_siang')->done);
        $this->assertFalse($items->firstWhere('kind', 'makan_malam')->done);

        $this->sebagai($member)->post('/catat/berat', ['kg' => '61,5'])->assertRedirect('/progres');
        $this->sebagai($member)->post('/catat/berat', ['kg' => '61,2'])->assertRedirect('/progres');
        $this->assertEquals([61.2], $member->weights()->pluck('kg')->map(fn ($k) => (float) $k)->all());
    }

    public function test_air_tidak_bisa_minus(): void
    {
        [$member] = $this->pasangan();
        $this->sebagai($member)->postJson('/air', ['ml' => -250])->assertJson(['ml' => 0]);
        $this->sebagai($member)->postJson('/air', ['ml' => 250])->assertJson(['ml' => 250]);
        $this->sebagai($member)->postJson('/air', ['ml' => 9999])->assertStatus(422);
    }

    public function test_jadwal_yang_dihapus_tidak_mengubah_riwayat(): void
    {
        [$member] = $this->pasangan();
        $siang = $member->scheduleItems()->firstWhere('kind', 'makan_siang');
        $this->travel(1)->days();
        $siang->delete();
        $r = Harian::ringkasan($member, CarbonImmutable::now()->subDays(2), CarbonImmutable::now());
        $this->assertSame([0, 6, 4], array_column($r, 'total')); // Minggu belum ada jadwal, Senin 6, Selasa 5 dikurangi 1
    }

    public function test_pendamping_hanya_melihat_yang_dibagikan(): void
    {
        [$member, $coach] = $this->pasangan(['target_weight' => 57.3]);
        foreach ([['2026-12-20', 66.6], ['2026-12-27', 66.1]] as [$date, $kg]) {
            $member->weights()->create(compact('date', 'kg'));
        }
        $member->meals()->create(['date' => '2026-12-28', 'slot' => 'sarapan', 'description' => 'Bubur rahasia', 'portion' => 'kecil']);
        $member->dayLogs()->create(['date' => '2026-12-28', 'note' => 'Curhat rahasia', 'mood' => 2]);

        $this->sebagai($coach)->get('/pantau')->assertOk()
            ->assertDontSee('66.6')->assertDontSee('66,6')->assertDontSee('57,3')->assertDontSee('57.3')
            ->assertDontSee('Bubur rahasia')->assertDontSee('Curhat rahasia');

        $member->profile->update(['share_weight' => true, 'share_meals' => true, 'share_mood' => true]);
        $this->sebagai($coach->fresh())->get('/pantau')->assertSee('66,6')->assertSee('Bubur rahasia')->assertSee('Curhat rahasia');
    }

    public function test_pengingat_terkirim_sekali_dan_menghormati_syarat(): void
    {
        [$member, $coach] = $this->pasangan();
        $buat = fn (array $d) => Reminder::create($d + ['from_id' => $coach->id, 'to_id' => $member->id, 'body' => 'x', 'time' => '13:05', 'days' => [1], 'condition' => 'selalu']);
        $buat(['body' => 'selalu']);
        $buat(['body' => 'telat dikit', 'time' => '12:50']);
        $buat(['body' => 'telat banget', 'time' => '09:00']);
        $buat(['body' => 'nanti', 'time' => '13:06']);
        $buat(['body' => 'hari lain', 'days' => [2]]);
        $buat(['body' => 'mati', 'active' => false]);
        $buat(['body' => 'belum siang', 'condition' => 'belum_makan_siang']);
        $buat(['body' => 'belum pagi', 'condition' => 'belum_sarapan']);
        $buat(['body' => 'air', 'condition' => 'air_kurang']);
        Harian::centang($member, 'sarapan', '2026-12-28');

        $this->artisan('pengingat:kirim')->assertSuccessful();
        $this->artisan('pengingat:kirim')->assertSuccessful();
        $this->assertEqualsCanonicalizing(['selalu', 'telat dikit', 'belum siang', 'air'], Message::pluck('body')->all());

        $this->travel(7)->days();
        $this->artisan('pengingat:kirim');
        $this->assertSame(2, Message::where('body', 'selalu')->count());
    }

    public function test_pengingat_belum_catat(): void
    {
        [$member, $coach] = $this->pasangan();
        $r = Reminder::create(['from_id' => $coach->id, 'to_id' => $member->id, 'body' => 'halo', 'time' => '13:05', 'days' => [1], 'condition' => 'belum_catat']);
        $this->artisan('pengingat:kirim');
        $this->assertSame(1, Message::count());
        $r->update(['last_handled_on' => null]);
        $member->dayLogs()->create(['date' => '2026-12-28', 'water_ml' => 250]);
        $this->artisan('pengingat:kirim');
        $this->assertSame(1, Message::count());
    }

    public function test_pesan_dan_isi_berbahaya_ditampilkan_sebagai_teks(): void
    {
        [$member, $coach] = $this->pasangan();
        $this->sebagai($coach)->post('/pesan', ['body' => '<script>alert(1)</script> halo'])->assertRedirect('/pesan');
        $this->sebagai($member)->get('/')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)', false);
        $this->assertNull(Message::first()->read_at);
        $this->sebagai($member)->get('/pesan')->assertOk();
        $this->assertNotNull(Message::first()->read_at);
    }

    public function test_pay_pay_tidak_bisa_mengubah_pengingat(): void
    {
        [$member, $coach] = $this->pasangan();
        $r = Reminder::create(['from_id' => $coach->id, 'to_id' => $member->id, 'body' => 'x', 'time' => '10:00', 'days' => [1]]);
        $this->sebagai($member)->delete("/pengingat/{$r->id}")->assertRedirect('/');
        $this->assertModelExists($r);
        $this->sebagai($coach)->put("/pengingat/{$r->id}", ['body' => 'baru', 'time' => '18:00', 'days' => ['1', '3'], 'condition' => 'selalu'])->assertRedirect('/pengingat');
        $this->assertSame([1, 3], $r->fresh()->days);
        $this->sebagai($coach)->patchJson("/pengingat/{$r->id}", ['active' => false])->assertJson(['active' => false]);
    }
}
