<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use GuzzleHttp\Client;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;
use Throwable;

class Push
{
    /** Server notifikasi resmi milik browser. Alamat lain ditolak. */
    private const HOSTS = [
        'fcm.googleapis.com',
        'updates.push.services.mozilla.com',
        '.push.apple.com',
        '.notify.windows.com',
    ];

    // Batas waktu dipasang supaya server notifikasi yang lambat tidak membuat halaman menggantung.
    public function __construct(private ?ClientInterface $http = null) {}

    public static function hostDiizinkan(string $endpoint): bool
    {
        $url = parse_url($endpoint);
        if (($url['scheme'] ?? '') !== 'https' || isset($url['port']) || isset($url['user'])) {
            return false;
        }
        $host = strtolower($url['host'] ?? '');

        foreach (self::HOSTS as $allowed) {
            if ($host === $allowed || ($allowed[0] === '.' && str_ends_with($host, $allowed))) {
                return true;
            }
        }

        return false;
    }

    public function siap(): bool
    {
        return filled(config('langit.vapid.public')) && filled(config('langit.vapid.private'));
    }

    /**
     * Kirim ke semua perangkat orang ini. Mengembalikan jumlah perangkat yang berhasil.
     *
     * @param  array{tag?: string, alarm?: bool, aksi?: array, ttl?: int}  $lain
     */
    public function kirim(?User $to, string $title, string $body, string $url = '/', array $lain = []): int
    {
        $subscriptions = $to?->pushSubscriptions()->get() ?? collect();
        if (! $this->siap() || $subscriptions->isEmpty()) {
            return 0;
        }

        $terkirim = 0;
        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => config('langit.vapid.subject'),
                    'publicKey' => config('langit.vapid.public'),
                    'privateKey' => config('langit.vapid.private'),
                ],
            ], ['TTL' => $lain['ttl'] ?? 4 * 3600, 'urgency' => 'high'], client: $this->http ?? new Client(['timeout' => 10, 'connect_timeout' => 5]));

            $payload = json_encode(['title' => $title, 'body' => $body, 'url' => $url] + array_diff_key($lain, ['ttl' => 1]), JSON_UNESCAPED_UNICODE);
            foreach ($subscriptions as $sub) {
                $webPush->queueNotification(new Subscription($sub->endpoint, $sub->p256dh, $sub->auth, 'aes128gcm'), $payload);
            }

            foreach ($webPush->flush() as $report) {
                if ($report->isSuccess()) {
                    $terkirim++;
                } elseif ($report->isSubscriptionExpired()) {
                    PushSubscription::where('endpoint_hash', hash('sha256', $report->getEndpoint()))->delete();
                } else {
                    logger()->warning('Push gagal', ['alasan' => $report->getReason()]);
                }
            }
        } catch (Throwable $e) {
            // Pesannya tetap tersimpan di aplikasi, jadi jangan gagalkan permintaan ini.
            report($e);
        }

        return $terkirim;
    }
}
