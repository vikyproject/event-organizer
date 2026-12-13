<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    protected string $apiKey;
    protected string $model;
    protected string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta';

    public function __construct()
    {
        // Prioritas: settings dari DB, fallback ke .env
        $this->apiKey = \App\Models\Setting::get('gemini_api_key')
            ?: config('services.gemini.key');
        $this->model  = \App\Models\Setting::get('gemini_model')
            ?: config('services.gemini.model');
    }

    public function generate(string $prompt): string
    {
    $maxRetries = 3;
    $attempt = 0;

    while ($attempt < $maxRetries) {
        try {
            $response = Http::timeout(120)->post(
                "{$this->baseUrl}/models/{$this->model}:generateContent?key={$this->apiKey}",
                [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'temperature'     => 0.7,
                        'maxOutputTokens' => 65536,
                    ]
                ]
            );

            if ($response->successful()) {
                return $response->json('candidates.0.content.parts.0.text') ?? '';
            }

            $errorCode = $response->json('error.code');

            // Kalau 429 (rate limit) atau 503 (server sibuk), retry
            if (in_array($errorCode, [429, 503])) {
                $attempt++;
                $waitSeconds = pow(2, $attempt); // 2s, 4s, 8s
                Log::warning("Gemini rate limit/busy, retry {$attempt}/{$maxRetries} dalam {$waitSeconds}s");
                sleep($waitSeconds);
                continue;
            }

            // Error lain langsung throw
            Log::error('Gemini API error', ['response' => $response->body()]);
            throw new \Exception('Gemini API gagal: ' . $response->body());

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $attempt++;
            if ($attempt >= $maxRetries) {
                throw new \Exception('Koneksi ke Gemini timeout. Coba lagi beberapa saat.');
            }
            sleep(pow(2, $attempt));
        }
    }

    throw new \Exception('Gemini API gagal setelah ' . $maxRetries . ' percobaan. Coba lagi nanti.');
    }
}