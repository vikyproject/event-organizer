<?php

namespace App\Services;

use App\Models\KnowledgeChunk;

class RagService
{
    protected EmbeddingService $embedding;
    protected GeminiService $gemini;

    public function __construct(EmbeddingService $embedding, GeminiService $gemini)
    {
        $this->embedding = $embedding;
        $this->gemini    = $gemini;
    }

    // Cari chunk paling relevan dengan pertanyaan
    public function search(string $query, int $topK = 5): array
    {
        $queryVector = $this->embedding->embed($query);

        $chunks = KnowledgeChunk::all();

        if ($chunks->isEmpty()) {
            return [];
        }

        $scored = $chunks->map(function ($chunk) use ($queryVector) {
            return [
                'chunk' => $chunk,
                'score' => $this->embedding->cosineSimilarity($queryVector, $chunk->embedding),
            ];
        });

        return $scored->sortByDesc('score')
            ->take($topK)
            ->filter(fn($item) => $item['score'] > 0.5) // threshold relevansi
            ->values()
            ->toArray();
    }

    // Jawab pertanyaan berdasarkan hasil retrieval (RAG)
    public function answer(string $query): array
    {
        $results = $this->search($query, 6);

        if (empty($results)) {
            return [
                'answer'  => 'Maaf, saya tidak menemukan informasi yang relevan untuk pertanyaan ini di data historis event yang ada.',
                'sources' => [],
            ];
        }

        $context = "";
        $sources = [];

        foreach ($results as $item) {
            $chunk = $item['chunk'];
            $context .= "- {$chunk->content}\n\n";
            $sources[] = [
                'type'  => $chunk->source_type,
                'event_id' => $chunk->event_id,
                'score' => round($item['score'] * 100, 1),
                'preview' => mb_substr($chunk->content, 0, 100) . '...',
            ];
        }

        $prompt = "
Kamu adalah asisten AI knowledge base untuk sistem manajemen event.
Jawab pertanyaan berikut HANYA berdasarkan informasi yang tersedia di bawah ini.
Jika informasi tidak cukup untuk menjawab, katakan dengan jujur bahwa data tidak tersedia.

=== INFORMASI RELEVAN ===
{$context}

=== PERTANYAAN ===
{$query}

Jawab dengan jelas, ringkas, dan berdasarkan data di atas. Sertakan angka/fakta spesifik jika ada.
Gunakan Bahasa Indonesia.
";

        try {
            $answer = $this->gemini->generate($prompt);
        } catch (\Exception $e) {
            $answer = 'Terjadi kesalahan saat menghasilkan jawaban: ' . $e->getMessage();
        }

        return [
            'answer'  => $answer,
            'sources' => $sources,
        ];
    }
}
