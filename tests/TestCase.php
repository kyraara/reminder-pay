<?php

namespace Tests;

use App\Http\Controllers\AuthController;
use App\Models\User;
use App\Services\Push;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** @return array{0: User, 1: User} Pay Pay dan pendampingnya */
    protected function pasangan(array $profile = []): array
    {
        $member = User::factory()->create(['name' => 'Pay Pay', 'username' => 'paypay']);
        $coach = User::factory()->create(['name' => 'Rangga', 'username' => 'rangga', 'role' => 'coach', 'partner_id' => $member->id]);
        $member->update(['partner_id' => $coach->id]);
        $member->profile()->create($profile + ['birth_year' => 1998, 'height_cm' => 160, 'goal' => 'turun', 'onboarded_at' => now()]);
        AuthController::jadwalAwal($member);

        return [$member->fresh(), $coach->fresh()];
    }

    /** Ganti orang di sesi baru. Sesi yang sama ditolak oleh auth.session, dan itu memang seharusnya. */
    protected function sebagai(User $user): static
    {
        $this->flushSession();

        return $this->actingAs($user);
    }

    /** Ganti pengirim notifikasi dengan pencatat, supaya isinya bisa diperiksa. */
    protected function catatNotifikasi(): object
    {
        $push = new class extends Push
        {
            /** @var array<array{ke: ?string, judul: string, isi: string, url: string, lain: array}> */
            public array $kiriman = [];

            public function __construct() {}

            public function kirim(?User $to, string $title, string $body, string $url = '/', array $lain = []): int
            {
                $this->kiriman[] = ['ke' => $to?->role, 'judul' => $title, 'isi' => $body, 'url' => $url, 'lain' => $lain];

                return 1;
            }
        };
        $this->app->instance(Push::class, $push);

        return $push;
    }
}
