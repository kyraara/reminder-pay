<?php

namespace Tests\Feature;

use App\Support\Menu;
use App\Support\Penyamar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['langit.gemini.key' => 'kunci-uji', 'langit.gemini.model' => 'utama', 'langit.gemini.model_cadangan' => 'cadangan']);
        Http::preventStrayRequests();
    }

    private function jawab(array $data): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => json_encode($data)]]]]]];
    }

    public function test_data_pribadi_tidak_pernah_ikut_terkirim(): void
    {
        [$member] = $this->pasangan(['ai_enabled' => true, 'favorites' => 'Soto buatan Rangga, bubur (maag)', 'avoid_foods' => 'udang', 'target_weight' => 57.3, 'has_condition' => true, 'doctor_ok' => true]);
        $member->weights()->create(['date' => today()->toDateString(), 'kg' => 66.6]);
        $member->dayLogs()->create(['date' => today()->toDateString(), 'note' => 'Curhat rahasia']);
        Http::fake(['*' => Http::response($this->jawab(['menu' => [['nama' => 'Soto', 'bahan' => ['ayam'], 'cara' => 'Rebus.']], 'jawaban' => 'Bisa.']))]);

        $this->sebagai($member)->postJson('/menu/ide', ['slot' => 'sarapan', 'punya' => 'telur, berat 66,6 kg, 0812 3456 7890, a@b.com'])->assertJson(['dariAi' => true]);
        $this->sebagai($member)->postJson('/menu/tanya', ['pertanyaan' => 'Aku Pay Pay, 160 cm 66 kg, camilan apa yang enak?'])->assertJson(['dariAi' => true]);

        Http::assertSentCount(2);
        foreach (Http::recorded() as [$request]) {
            $isi = mb_strtolower($request->body());
            foreach (['pay pay', 'paypay', 'rangga', '66', '160', '57.3', 'maag', 'curhat', '0812', 'a@b.com', '1998'] as $rahasia) {
                $this->assertStringNotContainsString($rahasia, $isi);
            }
            $this->assertStringNotContainsString('kunci-uji', $request->url());
        }
    }

    public function test_soal_kesehatan_dijawab_tanpa_ai(): void
    {
        [$member] = $this->pasangan(['ai_enabled' => true]);
        Http::fake();
        foreach (['Boleh minum obat pelangsing?', 'Aku hamil, makan apa ya', 'maagku kambuh, gimana?'] as $q) {
            $this->sebagai($member)->postJson('/menu/tanya', ['pertanyaan' => $q])->assertOk()->assertJson(['dariAi' => false]);
        }
        Http::assertNothingSent();
        $this->assertFalse(Penyamar::soalKesehatan('Ada pilihan camilan apa?'));
    }

    public function test_ai_tidak_dipakai_tanpa_izin_atau_kalau_tidak_aman(): void
    {
        Http::fake();
        [$member] = $this->pasangan(['ai_enabled' => false]);
        foreach ([['ai_enabled' => false], ['ai_enabled' => true, 'birth_year' => now()->year - 17], ['ai_enabled' => true, 'birth_year' => 1998, 'has_condition' => true, 'doctor_ok' => false]] as $keadaan) {
            $member->profile->update($keadaan);
            $this->sebagai($member->fresh())->postJson('/menu/ide', ['slot' => 'makan_siang'])->assertOk()->assertJson(['dariAi' => false])->assertJsonCount(3, 'menu');
            $this->sebagai($member->fresh())->postJson('/menu/tanya', ['pertanyaan' => 'Camilan apa ya?'])->assertForbidden();
        }
        Http::assertNothingSent();
    }

    public function test_bahan_yang_dihindari_disaring_walau_ai_keliru(): void
    {
        [$member] = $this->pasangan(['ai_enabled' => true, 'avoid_foods' => 'seafood, telur']);
        Http::fake(['*' => Http::response($this->jawab(['menu' => [
            ['nama' => 'Nasi goreng', 'bahan' => ['nasi', 'terasi'], 'cara' => 'Goreng.'],
            ['nama' => 'Orak-arik tahu', 'bahan' => ['tahu'], 'cara' => 'Tumis.'],
            ['nama' => 'Sup ayam', 'bahan' => ['ayam', 'wortel'], 'cara' => 'Rebus lalu berikan garam.'],
        ]]))]);
        $this->sebagai($member)->postJson('/menu/ide', ['slot' => 'makan_malam'])->assertJsonCount(1, 'menu')->assertJsonPath('menu.0.nama', 'Sup ayam');
        foreach (Menu::simpanan('makan_siang', 'ikan') as $m) {
            $this->assertStringNotContainsStringIgnoringCase('ikan ', $m['nama'].' '.implode(' ', $m['bahan']));
        }
    }

    public function test_saran_ai_mengikuti_program_diet(): void
    {
        [$member] = $this->pasangan(['ai_enabled' => true]);
        Http::fake(['*' => Http::response($this->jawab(['jawaban' => 'Bisa.', 'menu' => [
            ['nama' => 'Tempe goreng tepung', 'bahan' => ['tempe'], 'cara' => 'Balut lalu goreng.', 'alasan' => 'Enak.'],
            ['nama' => 'Kolak pisang', 'bahan' => ['pisang', '3 sendok gula merah'], 'cara' => 'Rebus.', 'alasan' => 'Manis.'],
            ['nama' => 'Ayam kremes', 'bahan' => ['ayam'], 'cara' => 'Digoreng dalam minyak banyak.', 'alasan' => 'Renyah.'],
            ['nama' => 'Pepes tahu', 'bahan' => ['tahu', 'kemangi'], 'cara' => 'Kukus, tidak perlu digoreng.', 'alasan' => 'Banyak protein.'],
        ]]))]);
        $this->sebagai($member)->postJson('/menu/ide', ['slot' => 'makan_malam'])->assertJsonCount(1, 'menu')->assertJsonPath('menu.0.nama', 'Pepes tahu')->assertJsonPath('menu.0.alasan', 'Banyak protein.');
        $this->sebagai($member)->postJson('/menu/tanya', ['pertanyaan' => 'Boleh makan gorengan?'])->assertOk();

        Http::assertSentCount(2);
        foreach (Http::recorded() as [$request]) {
            foreach (['program diet sehat', 'setengahnya sayur dan buah', 'Jangan digoreng dalam minyak banyak', 'melewatkan makan'] as $aturan) {
                $this->assertStringContainsString($aturan, $request->body());
            }
        }
        foreach (['sarapan', 'makan_siang', 'camilan', 'makan_malam'] as $slot) {
            $simpanan = Menu::simpanan($slot, null);
            $this->assertCount(3, Menu::ramahDiet($simpanan));
        }
    }

    public function test_kuota_habis_pindah_model_lalu_menu_simpanan(): void
    {
        [$member] = $this->pasangan(['ai_enabled' => true]);
        Http::fake(['*' => Http::response(['error' => ['message' => 'quota']], 429)]);
        $r = $this->sebagai($member)->postJson('/menu/ide', ['slot' => 'camilan'])->assertOk()->assertJson(['dariAi' => false]);
        $this->assertStringContainsString('Kuota gratis', $r->json('catatan'));
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'models/cadangan:generateContent') && $r->hasHeader('x-goog-api-key', 'kunci-uji'));
    }

    public function test_batas_harian(): void
    {
        config(['langit.gemini.batas_harian' => 1]);
        [$member] = $this->pasangan(['ai_enabled' => true]);
        Http::fake(['*' => Http::response($this->jawab(['jawaban' => 'Bisa.']))]);
        $this->sebagai($member)->postJson('/menu/tanya', ['pertanyaan' => 'Camilan apa ya?'])->assertOk();
        $this->sebagai($member)->postJson('/menu/tanya', ['pertanyaan' => 'Camilan apa ya?'])->assertStatus(503);
        Http::assertSentCount(1);
    }

    public function test_pendamping_minta_kalimat_pengingat(): void
    {
        [, $coach] = $this->pasangan();
        Http::fake(['*' => Http::response($this->jawab(['kalimat' => ['Minum dulu ya', 'Segelas aja', 'Yuk minum']]))]);
        $this->sebagai($coach)->postJson('/pengingat/tulis', ['tentang' => 'minum', 'gaya' => 'lembut'])->assertJsonCount(3, 'kalimat');
        Http::assertSent(fn (Request $r) => ! str_contains(mb_strtolower($r->body()), 'pay pay'));
    }
}
