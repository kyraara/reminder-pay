<?php

namespace Tests\Feature;

use App\Models\Alarm;
use App\Models\Check;
use App\Models\Reminder;
use App\Models\User;
use App\Support\Harian;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlarmTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private User $coach;

    private object $push;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-28 12:30:20')); // Senin
        [$this->member, $this->coach] = $this->pasangan(['water_alarm' => false]);
        $this->push = $this->catatNotifikasi();
    }

    private function kirim(int $menit = 0): void
    {
        $this->travel($menit)->minutes();
        $this->artisan('pengingat:kirim')->assertSuccessful();
    }

    private function aksi(string $nama): string
    {
        return collect(end($this->push->kiriman)['lain']['aksi'])->firstWhere('action', $nama)['url'];
    }

    public function test_bunyi_tiga_kali_lalu_diam(): void
    {
        $this->kirim();
        $this->kirim();
        $this->kirim(5);
        $this->assertCount(1, $this->push->kiriman);
        $this->assertSame('Waktunya makan siang', $this->push->kiriman[0]['judul']);
        $this->assertTrue($this->push->kiriman[0]['lain']['alarm']);

        $this->kirim(5);
        $this->kirim(10);
        $this->assertSame(['Waktunya makan siang', 'Makan siang, yuk', 'Pengingat terakhir: makan siang'], array_column($this->push->kiriman, 'judul'));
        $this->assertCount(1, end($this->push->kiriman)['lain']['aksi']); // tidak ada tunda lagi

        $this->kirim(10);
        $this->kirim(60);
        $this->assertCount(3, $this->push->kiriman);
        $this->assertSame(['member'], array_unique(array_column($this->push->kiriman, 'ke')));
    }

    public function test_berhenti_setelah_ditandai_dari_notifikasi(): void
    {
        $this->kirim();
        $url = $this->aksi('sudah');
        $this->assertStringStartsWith('/alarm/', $url);
        $this->postJson($url)->assertOk()->assertJson(['judul' => 'Tercatat']); // tanpa masuk
        $this->postJson($url)->assertOk();
        $this->assertSame(1, Check::count());
        $this->kirim(10);
        $this->assertCount(1, $this->push->kiriman);
    }

    public function test_mencatat_makan_juga_menghentikan_alarm(): void
    {
        $this->kirim();
        Harian::centang($this->member, 'makan_siang', '2026-12-28');
        $this->kirim(10);
        $this->assertCount(1, $this->push->kiriman);
        $this->assertNull(Alarm::sole()->next_at);
    }

    public function test_tunda(): void
    {
        $this->kirim();
        $this->travel(4)->minutes();
        $this->sebagai($this->member)->get('/?alarm='.Alarm::sole()->id)->assertViewHas('kabar', fn ($k) => $k['alarm']['aksi'][1]['title'] === 'Tunda 10 menit');
        $this->postJson($this->aksi('tunda'))->assertOk()->assertSee('12.44');
        $this->sebagai($this->member)->get('/?alarm='.Alarm::sole()->id)->assertViewHas('kabar', fn ($k) => $k['alarm'] === null);
        $this->kirim(6);
        $this->assertCount(1, $this->push->kiriman);
        $this->kirim(4);
        $this->assertCount(2, $this->push->kiriman);
    }

    public function test_tautan_yang_diubah_atau_kedaluwarsa_ditolak(): void
    {
        $this->kirim();
        [$sudah, $tunda] = [$this->aksi('sudah'), $this->aksi('tunda')];
        $this->postJson(str_replace('/sudah', '/tunda', $sudah))->assertForbidden();
        $this->postJson(strtok($sudah, '?'))->assertForbidden();
        $this->travel(4)->hours();
        $this->postJson($sudah)->assertForbidden();
        $this->postJson($tunda)->assertForbidden();
        $this->assertSame(0, Check::count());
    }

    public function test_yang_basi_mati_dan_istirahat_tidak_berbunyi(): void
    {
        $this->kirim(30); // jam 13.00, servernya baru hidup
        $this->assertSame([], $this->push->kiriman);

        $this->travelTo('2026-12-29 12:30:05');
        $siang = $this->member->scheduleItems()->firstWhere('kind', 'makan_siang');
        $this->sebagai($this->member)->patchJson("/jadwal/{$siang->id}/alarm", ['alarm' => false])->assertJson(['alarm' => false]);
        $this->kirim();
        $this->assertSame([], $this->push->kiriman);

        $this->sebagai($this->member)->patchJson("/jadwal/{$siang->id}/alarm", ['alarm' => true]);
        $this->travelTo('2026-12-30 12:20:00');
        $this->member->profile->update(['water_alarm' => true]);
        Reminder::create(['from_id' => $this->coach->id, 'to_id' => $this->member->id, 'body' => 'selalu', 'time' => '12:30', 'days' => [3], 'condition' => 'selalu']);
        Reminder::create(['from_id' => $this->coach->id, 'to_id' => $this->member->id, 'body' => 'bersyarat', 'time' => '12:30', 'days' => [3], 'condition' => 'belum_makan_siang']);
        $this->sebagai($this->member)->post('/istirahat', ['hari' => 1])->assertRedirect('/');
        $this->kirim(10);
        $this->assertSame(['selalu'], array_column($this->push->kiriman, 'isi'));

        $this->travelTo('2026-12-31 12:30:00'); // besoknya bunyi lagi
        $this->kirim();
        $this->assertSame('Waktunya makan siang', end($this->push->kiriman)['judul']);
    }

    public function test_jam_yang_diganti_berbunyi_lagi_kalau_masih_nanti(): void
    {
        $this->kirim();
        $siang = $this->member->scheduleItems()->firstWhere('kind', 'makan_siang');
        $isi = ['title' => 'Makan siang', 'kind' => 'makan_siang', 'days' => [1, 2, 3], 'alarm' => 1];
        $this->sebagai($this->member)->put("/jadwal/{$siang->id}", $isi + ['time' => '12:00'])->assertRedirect();
        $this->kirim(10);
        $this->assertCount(1, $this->push->kiriman);
        $this->sebagai($this->member)->put("/jadwal/{$siang->id}", $isi + ['time' => '13:00'])->assertRedirect();
        $this->kirim(20);
        $this->assertCount(2, $this->push->kiriman);
    }

    public function test_pendamping_tidak_bisa_mengatur_alarm(): void
    {
        $siang = $this->member->scheduleItems()->firstWhere('kind', 'makan_siang');
        $this->sebagai($this->coach)->patchJson("/jadwal/{$siang->id}/alarm", ['alarm' => false]);
        $this->sebagai($this->coach)->put("/jadwal/{$siang->id}", ['title' => 'Makan siang', 'kind' => 'makan_siang', 'days' => [1], 'time' => '12:30', 'alarm' => 0]);
        $this->assertTrue($siang->fresh()->alarm);
    }

    public function test_tambah_gelas_dari_notifikasi_cuma_sekali(): void
    {
        $this->member->profile->update(['water_alarm' => true]);
        $this->travelTo('2026-12-28 14:30:10');
        $this->kirim();
        $this->kirim(1);
        $minum = array_values(array_filter($this->push->kiriman, fn ($k) => $k['lain']['tag'] === 'minum'));
        $this->assertCount(1, $minum);
        $url = $minum[0]['lain']['aksi'][0]['url'];
        $this->postJson($url)->assertOk()->assertJson(['judul' => 'Segelas tercatat']);
        $this->postJson($url)->assertOk();
        $this->assertSame(250, $this->member->dayLog('2026-12-28')->water_ml);
        $this->postJson(str_replace("/gelas/{$this->member->id}/", "/gelas/{$this->coach->id}/", $url))->assertForbidden();
    }
}
