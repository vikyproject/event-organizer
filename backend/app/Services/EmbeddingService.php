<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class EmbeddingService
{
    protected string $apiKey;
    protected string $model = 'gemini-embedding-001';
    protected string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta';

    public function __construct()
    {
        $this->apiKey = config('services.gemini.key');
    }

    // Generate embedding vector dari teks
    public function embed(string $text): array
    {
        $text = mb_substr($text, 0, 8000);

        $response = Http::timeout(30)->post(
            "{$this->baseUrl}/models/{$this->model}:embedContent?key={$this->apiKey}",
            [
                'model'   => "models/{$this->model}",
                'content' => [
                    'parts' => [['text' => $text]]
                ]
            ]
        );

        if ($response->failed()) {
            throw new \Exception('Embedding API error: ' . $response->body());
        }

        return $response->json('embedding.values') ?? [];
    }

    // Hitung cosine similarity antara 2 vector
    public function cosineSimilarity(array $vecA, array $vecB): float
    {
        if (empty($vecA) || empty($vecB) || count($vecA) !== count($vecB)) {
            return 0.0;
        }

        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        for ($i = 0; $i < count($vecA); $i++) {
            $dotProduct += $vecA[$i] * $vecB[$i];
            $normA += $vecA[$i] ** 2;
            $normB += $vecB[$i] ** 2;
        }

        if ($normA == 0 || $normB == 0) return 0.0;

        return $dotProduct / (sqrt($normA) * sqrt($normB));
    }
}