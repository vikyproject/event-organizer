<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SurveyQuestion;
use App\Models\SurveyResponse;
use App\Models\Event;
use App\Services\GeminiService;
use Illuminate\Http\Request;

class SurveyController extends Controller
{
    protected GeminiService $gemini;

    public function __construct(GeminiService $gemini)
    {
        $this->gemini = $gemini;
    }

    // === QUESTIONS (Admin) ===

    public function questions(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $questions = SurveyQuestion::where('event_id', $request->event_id)->orderBy('order')->get();

        return response()->json(['data' => $questions]);
    }

    public function saveQuestions(Request $request)
    {
        $validated = $request->validate([
            'event_id'             => 'required|exists:events,id',
            'questions'            => 'required|array',
            'questions.*.question' => 'required|string',
            'questions.*.type'     => 'required|in:rating,text,yes_no,multiple_choice',
            'questions.*.options'  => 'nullable|array',
            'questions.*.required' => 'boolean',
        ]);

        SurveyQuestion::where('event_id', $validated['event_id'])->delete();

        foreach ($validated['questions'] as $i => $q) {
            SurveyQuestion::create([
                'event_id' => $validated['event_id'],
                'question' => $q['question'],
                'type'     => $q['type'],
                'options'  => $q['options'] ?? null,
                'required' => $q['required'] ?? true,
                'order'    => $i,
            ]);
        }

        return response()->json(['message' => 'Pertanyaan survey berhasil disimpan']);
    }

    // Generate default questions otomatis (template umum)
    public function generateDefaultQuestions(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        SurveyQuestion::where('event_id', $request->event_id)->delete();

        $defaults = [
            ['question' => 'Bagaimana kepuasan Anda secara keseluruhan terhadap event ini?', 'type' => 'rating'],
            ['question' => 'Bagaimana kualitas materi/acara yang disampaikan?', 'type' => 'rating'],
            ['question' => 'Bagaimana penilaian Anda terhadap panitia penyelenggara?', 'type' => 'rating'],
            ['question' => 'Apakah lokasi/venue event ini nyaman?', 'type' => 'rating'],
            ['question' => 'Apakah Anda akan merekomendasikan event ini ke orang lain?', 'type' => 'yes_no'],
            ['question' => 'Apa yang paling Anda sukai dari event ini?', 'type' => 'text', 'required' => false],
            ['question' => 'Apa saran perbaikan untuk event berikutnya?', 'type' => 'text', 'required' => false],
        ];

        foreach ($defaults as $i => $q) {
            SurveyQuestion::create([
                'event_id' => $request->event_id,
                'question' => $q['question'],
                'type'     => $q['type'],
                'required' => $q['required'] ?? true,
                'order'    => $i,
            ]);
        }

        return response()->json(['message' => 'Pertanyaan default berhasil dibuat']);
    }

    // === RESPONSES (Public submit) ===

    public function submitResponse(Request $request, int $eventId)
    {
        $event = Event::findOrFail($eventId);

        $validated = $request->validate([
            'respondent_name'  => 'nullable|string',
            'respondent_email' => 'nullable|email',
            'answers'          => 'required|array',
        ]);

        // Hitung overall rating dari pertanyaan tipe rating
        $questions = SurveyQuestion::where('event_id', $eventId)->where('type', 'rating')->pluck('id');
        $ratings = [];
        foreach ($questions as $qid) {
            if (isset($validated['answers'][$qid]) && is_numeric($validated['answers'][$qid])) {
                $ratings[] = (int) $validated['answers'][$qid];
            }
        }
        $overallRating = count($ratings) > 0 ? round(array_sum($ratings) / count($ratings)) : null;

        $response = SurveyResponse::create([
            'event_id'         => $eventId,
            'respondent_name'  => $validated['respondent_name'] ?? 'Anonim',
            'respondent_email' => $validated['respondent_email'] ?? null,
            'answers'          => $validated['answers'],
            'overall_rating'   => $overallRating,
        ]);

        // Analisis sentimen otomatis kalau ada jawaban teks
        $this->analyzeSingleResponse($response);

        return response()->json([
            'success' => true,
            'message' => 'Terima kasih atas feedback Anda!',
            'data'    => $response
        ], 201);
    }

    private function analyzeSingleResponse(SurveyResponse $response): void
    {
        $textAnswers = collect($response->answers)
            ->filter(fn($a) => is_string($a) && strlen($a) > 5)
            ->implode(' ');

        if (empty($textAnswers)) {
            // Tanpa teks, sentimen berdasarkan rating saja
            $response->update([
                'sentiment' => $response->overall_rating >= 4 ? 'positive' : ($response->overall_rating <= 2 ? 'negative' : 'neutral'),
                'sentiment_score' => $response->overall_rating ? ($response->overall_rating - 3) / 2 : 0,
            ]);
            return;
        }

        try {
            $prompt = "Analisis sentimen dari teks berikut (Bahasa Indonesia). Balas HANYA dengan format JSON tanpa markdown: {\"sentiment\": \"positive/neutral/negative\", \"score\": angka -1 sampai 1}\n\nTeks: \"{$textAnswers}\"";

            $result = $this->gemini->generate($prompt);
            $clean  = preg_replace('/```json|```/', '', $result);
            $parsed = json_decode(trim($clean), true);

            if ($parsed && isset($parsed['sentiment'])) {
                $response->update([
                    'sentiment'       => $parsed['sentiment'],
                    'sentiment_score' => $parsed['score'] ?? 0,
                ]);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Sentiment analysis failed: ' . $e->getMessage());
        }
    }

    // === ADMIN: Lihat hasil ===

    public function responses(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $responses = SurveyResponse::where('event_id', $request->event_id)->latest()->get();

        return response()->json(['data' => $responses]);
    }

    public function summary(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $responses = SurveyResponse::where('event_id', $request->event_id)->get();

        $sentimentCounts = $responses->groupBy('sentiment')->map->count();
        $avgRating       = $responses->whereNotNull('overall_rating')->avg('overall_rating');

        return response()->json([
            'data' => [
                'total_responses' => $responses->count(),
                'avg_rating'      => round($avgRating ?? 0, 1),
                'sentiment_counts'=> [
                    'positive' => $sentimentCounts->get('positive', 0),
                    'neutral'  => $sentimentCounts->get('neutral', 0),
                    'negative' => $sentimentCounts->get('negative', 0),
                ],
            ]
        ]);
    }

    // AI Insight — analisis keseluruhan semua respons
    public function generateInsight(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $event     = Event::find($request->event_id);
        $responses = SurveyResponse::where('event_id', $request->event_id)->get();
        $questions = SurveyQuestion::where('event_id', $request->event_id)->get();

        if ($responses->count() === 0) {
            return response()->json(['success' => false, 'message' => 'Belum ada respons survey'], 422);
        }

        $avgRating = round($responses->whereNotNull('overall_rating')->avg('overall_rating'), 1);
        $sentimentCounts = $responses->groupBy('sentiment')->map->count();

        $textFeedback = $responses->flatMap(function ($r) use ($questions) {
            return collect($r->answers)
                ->filter(fn($a) => is_string($a) && strlen($a) > 5)
                ->values();
        })->take(50)->implode("\n- ");

        $prompt = "
Kamu adalah analis customer experience profesional.
Analisis hasil survey kepuasan peserta event berikut:

Event: {$event->name}
Total Responden: {$responses->count()}
Rata-rata Rating: {$avgRating}/5
Sentimen: Positif {$sentimentCounts->get('positive', 0)}, Netral {$sentimentCounts->get('neutral', 0)}, Negatif {$sentimentCounts->get('negative', 0)}

Feedback Tertulis dari Peserta:
- {$textFeedback}

Buatlah analisis dalam format markdown:

## 📊 Insight Survey Kepuasan Peserta

### Ringkasan Umum
[analisis singkat kondisi kepuasan peserta]

### 👍 Hal Positif yang Disebutkan
[poin-poin yang sering dipuji peserta]

### 👎 Area yang Perlu Diperbaiki
[poin-poin kritik/saran yang sering muncul]

### 🎯 Rekomendasi untuk Event Berikutnya
[3-5 rekomendasi konkret berdasarkan feedback]

Berikan analisis yang jujur dan actionable.
";

        try {
            $insight = $this->gemini->generate($prompt);
            return response()->json(['success' => true, 'data' => $insight]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}