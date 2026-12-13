<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Transaction;
use App\Models\Tournament;
use App\Services\GeminiService;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    protected GeminiService $gemini;

    public function __construct(GeminiService $gemini)
    {
        $this->gemini = $gemini;
    }

    public function publicChat(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id',
            'message'  => 'required|string|max:1000',
            'history'  => 'nullable|array',
        ]);

        $event = Event::with([
            'organization',
            'participants',
        ])->find($request->event_id);

        // Ambil data tournament
        $tournaments = Tournament::where('event_id', $event->id)
            ->with('teams')
            ->get();

        // Ambil data keuangan (hanya info publik)
        $totalBudget = Transaction::where('event_id', $event->id)
            ->where('type', 'income')
            ->where('status', 'completed')
            ->sum('amount');

        // Ambil sponsor
        $sponsors = Transaction::where('event_id', $event->id)
            ->where('category', 'sponsor')
            ->where('status', 'completed')
            ->get();

        // Build context dari database
        $theme = $event->theme ?? '-';
        $orgName = $event->organization->name ?? '-';
        $description = $event->description ?? '-';
        $startDate = $event->start_date ? $event->start_date->format('d F Y, H:i') : '-';
        $endDate = $event->end_date ? $event->end_date->format('d F Y, H:i') : '-';

        $context = "
Kamu adalah asisten AI untuk event \"{$event->name}\".
Jawab pertanyaan peserta dengan ramah, informatif, dan dalam Bahasa Indonesia.
Hanya jawab berdasarkan informasi yang tersedia. Jika tidak tahu, sarankan menghubungi panitia.

=== INFORMASI EVENT ===
Nama Event    : {$event->name}
Tema          : {$theme}
Kategori      : {$event->category}
Penyelenggara : {$orgName}
Lokasi        : {$event->location}
Tanggal Mulai : {$startDate}
Tanggal Selesai: {$endDate}
Kuota Peserta : {$event->quota} orang
Status        : {$event->status}
Deskripsi     : {$description}

=== STATISTIK PESERTA ===
Total Terdaftar : {$event->participants->count()} peserta
Total Hadir     : {$event->participants->where('status', 'attended')->count()} peserta
";

        // Tambahkan info tournament kalau ada
        if ($tournaments->count() > 0) {
            $context .= "\n=== TOURNAMENT ===\n";
            foreach ($tournaments as $tournament) {
                $context .= "- {$tournament->name} ({$tournament->game}): {$tournament->teams->count()} tim terdaftar, status: {$tournament->status}\n";
            }
        }

        // Tambahkan info sponsor kalau ada
        if ($sponsors->count() > 0) {
            $context .= "\n=== SPONSOR ===\n";
            foreach ($sponsors as $sponsor) {
                $context .= "- {$sponsor->title}: Rp " . number_format($sponsor->amount) . "\n";
            }
        }

        $context .= "\n=== INSTRUKSI ===
- Jawab dengan ramah dan profesional
- Gunakan emoji yang relevan
- Jika ditanya hal di luar event, arahkan kembali ke topik event
- Jika tidak ada informasi, katakan 'Silakan hubungi panitia untuk informasi lebih lanjut'
- Jawaban maksimal 3 paragraf
";

        // Build conversation history
        $messages = [];

        // Tambahkan history percakapan sebelumnya
        if ($request->history && count($request->history) > 0) {
            foreach ($request->history as $h) {
                $messages[] = [
                    'role'  => $h['role'] === 'user' ? 'user' : 'model',
                    'parts' => [['text' => $h['content']]]
                ];
            }
        }

        // Tambahkan pesan user sekarang
        $messages[] = [
            'role'  => 'user',
            'parts' => [['text' => $request->message]]
        ];

        try {
            $response = $this->geminiChat($context, $messages);

            return response()->json([
                'success' => true,
                'message' => $response,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Maaf, asisten sedang tidak tersedia. Silakan coba lagi.'
            ], 500);
        }
    }

    private function geminiChat(string $systemContext, array $messages): string
    {
        $apiKey  = config('services.gemini.key');
        $model   = config('services.gemini.model');
        $baseUrl = 'https://generativelanguage.googleapis.com/v1beta';

        // Sisipkan system context ke pesan pertama
        $contents = [];

        // System instruction sebagai pesan pertama dari user
        $contents[] = [
            'role'  => 'user',
            'parts' => [['text' => $systemContext]]
        ];
        $contents[] = [
            'role'  => 'model',
            'parts' => [['text' => 'Siap! Saya adalah asisten AI untuk event ini. Silakan tanyakan apa saja tentang event! 😊']]
        ];

        // Tambahkan semua history + pesan baru
        foreach ($messages as $msg) {
            $contents[] = $msg;
        }

        $response = \Illuminate\Support\Facades\Http::timeout(60)->post(
            "{$baseUrl}/models/{$model}:generateContent?key={$apiKey}",
            [
                'contents'         => $contents,
                'generationConfig' => [
                    'temperature'     => 0.8,
                    'maxOutputTokens' => 1024,
                ]
            ]
        );

        if ($response->failed()) {
            throw new \Exception('Gemini API error: ' . $response->body());
        }

        return $response->json('candidates.0.content.parts.0.text') ?? 'Maaf, tidak ada respons.';
    }
}