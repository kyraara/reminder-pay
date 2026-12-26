<?php

namespace Tests\Feature;

use App\Models\PushSubscription;
use App\Services\Push;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Minishlink\WebPush\VAPID;
use Tests\TestCase;
use Throwable;

class PushTest extends TestCase
{
    use RefreshDatabase;

    public function test_terkirim_ke_hp_aktif_dan_hp_mati_dibersihkan(): void
    {
        try {
            $vapid = VAPID::createVapidKeys();
            $hp = VAPID::createVapidKeys(); // pasangan kunci P-256, bentuknya sama dengan milik browser
        } catch (Throwable) {
            $this->markTestSkipped('PHP tidak menemukan openssl.cnf. Atur OPENSSL_CONF dulu, lihat jalankan.bat.');
        }
        config(['langit.vapid' => ['subject' => 'https://contoh.test', 'public' => $vapid['publicKey'], 'private' => $vapid['privateKey']]]);

        [$member] = $this->pasangan();
        foreach (['aktif', 'mati'] as $nama) {
            $url = "https://fcm.googleapis.com/fcm/send/$nama";
            PushSubscription::create(['user_id' => $member->id, 'endpoint' => $url, 'endpoint_hash' => hash('sha256', $url), 'p256dh' => $hp['publicKey'], 'auth' => 'MDEyMzQ1Njc4OWFiY2RlZg']);
        }

        $server = new MockHandler([new Response(201), new Response(410)]);
        $terkirim = (new Push(new Client(['handler' => $server, 'http_errors' => false])))->kirim($member, 'Judul', 'Isi');

        $this->assertSame(1, $terkirim);
        $this->assertSame(['https://fcm.googleapis.com/fcm/send/aktif'], $member->pushSubscriptions()->pluck('endpoint')->all());
    }

    public function test_klien_bawaan_bisa_dibuat(): void
    {
        config(['langit.vapid.public' => null]);
        [$member] = $this->pasangan();
        $this->assertSame(0, app(Push::class)->kirim($member, 'x', 'y'));
    }
}
