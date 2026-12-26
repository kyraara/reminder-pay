<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class Gemini
{
    private const URL = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    public function siap(): bool
    {
        return filled(config('langit.gemini.key'));
    }

    /** Minta jawaban JSON sesuai skema. */
    public function json(string $system, string $prompt, array $schema): array
    {
        $text = $this->minta($system, $prompt, [
            'responseFormat' => ['text' => ['mimeType' => 'APPLICATION_JSON', 'schema' => $schema]],
        ]);
        $data = json_decode($text, true);
        if (! is_array($data)) {
            throw new GeminiException('Jawaban AI tidak lengkap. Coba sekali lagi.');
        }

        return $data;
    }

    private function minta(string $system, string $prompt, array $config): string
    {
        if (! $this->siap()) {
            throw new GeminiException('AI belum aktif karena kunci Gemini belum diisi.');
        }

        $models = array_unique(array_filter([config('langit.gemini.model'), config('langit.gemini.model_cadangan')]));
        $response = null;
        foreach ($models as $model) {
            $response = $this->kirim($model, $system, $prompt, $config);
            // Kuota habis, model dipensiunkan, atau server sibuk: coba model cadangan.
            if (! in_array($response?->status(), [null, 404, 429, 500, 503], true)) {
                break;
            }
        }

        if ($response === null) {
            throw new GeminiException('AI tidak bisa dihubungi. Cek koneksi internet, lalu coba lagi.');
        }
        if ($response->failed()) {
            logger()->warning('Gemini gagal', ['status' => $response->status(), 'pesan' => $response->json('error.message')]);
            throw new GeminiException(match ($response->status()) {
                429 => 'Kuota gratis AI sedang habis. Coba lagi nanti, atau pakai menu simpanan dulu.',
                400, 401, 403 => 'Kunci Gemini ditolak. Cek lagi GEMINI_API_KEY di file .env.',
                default => 'AI sedang sibuk. Coba lagi beberapa menit lagi.',
            });
        }

        $text = collect($response->json('candidates.0.content.parts', []))
            ->reject(fn ($part) => $part['thought'] ?? false)
            ->pluck('text')->implode('');
        if ($text === '') {
            throw new GeminiException('AI tidak bisa menjawab yang ini. Coba tulis dengan cara lain.');
        }

        return $text;
    }

    private function kirim(string $model, string $system, string $prompt, array $config): ?Response
    {
        try {
            return Http::withHeaders(['x-goog-api-key' => config('langit.gemini.key')])
                ->timeout(25)
                ->post(sprintf(self::URL, $model), [
                    'systemInstruction' => ['parts' => [['text' => $system]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => $config,
                ]);
        } catch (ConnectionException) {
            return null;
        }
    }
}
