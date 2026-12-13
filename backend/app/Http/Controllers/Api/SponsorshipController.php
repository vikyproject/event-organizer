<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SponsorshipProspect;
use App\Models\Event;
use App\Services\GeminiService;
use Illuminate\Http\Request;

class SponsorshipController extends Controller
{
    protected GeminiService $gemini;

    public function __construct(GeminiService $gemini)
    {
        $this->gemini = $gemini;
    }

    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $prospects = SponsorshipProspect::where('event_id', $request->event_id)
            ->latest()
            ->get();

        return response()->json(['data' => $prospects]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id'        => 'required|exists:events,id',
            'company_name'    => 'required|string|max:255',
            'industry'        => 'nullable|string',
            'contact_person'  => 'nullable|string',
            'contact_email'   => 'nullable|email',
            'contact_phone'   => 'nullable|string',
            'notes'           => 'nullable|string',
            'package'         => 'nullable|in:platinum,gold,silver,bronze,custom',
            'offered_amount'  => 'nullable|numeric|min:0',
            'status'          => 'nullable|in:prospect,contacted,negotiating,proposal_sent,confirmed,rejected',
        ]);

        $prospect = SponsorshipProspect::create($validated);

        return response()->json([
            'message' => 'Prospek sponsor berhasil ditambahkan',
            'data'    => $prospect
        ], 201);
    }

    public function update(Request $request, SponsorshipProspect $sponsorshipProspect)
    {
        $validated = $request->validate([
            'company_name'   => 'sometimes|string|max:255',
            'industry'       => 'nullable|string',
            'contact_person' => 'nullable|string',
            'contact_email'  => 'nullable|email',
            'contact_phone'  => 'nullable|string',
            'notes'          => 'nullable|string',
            'package'        => 'nullable|in:platinum,gold,silver,bronze,custom',
            'offered_amount' => 'nullable|numeric|min:0',
            'status'         => 'sometimes|in:prospect,contacted,negotiating,proposal_sent,confirmed,rejected',
        ]);

        $sponsorshipProspect->update($validated);

        return response()->json([
            'message' => 'Prospek sponsor berhasil diupdate',
            'data'    => $sponsorshipProspect
        ]);
    }

    public function destroy(SponsorshipProspect $sponsorshipProspect)
    {
        $sponsorshipProspect->delete();
        return response()->json(['message' => 'Prospek sponsor berhasil dihapus']);
    }

    // AI Sponsor Recommendation Engine
    public function recommend(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $event = Event::find($request->event_id);

        $prompt = "
Kamu adalah konsultan sponsorship event profesional dengan pengetahuan luas tentang brand-brand di Indonesia.
Berikan rekomendasi sponsor potensial untuk event berikut:

Event: {$event->name}
Kategori: {$event->category}
Tema: {$event->theme}
Lokasi: {$event->location}
Target Peserta: {$event->target_participants}
Kuota: {$event->quota} orang

Berikan rekomendasi dalam format markdown:

## 💼 Rekomendasi Sponsor

### Kategori Brand yang Sesuai
[jelaskan 3-4 kategori industri yang relevan dengan target audiens event ini]

### Daftar Brand Potensial

[Untuk setiap kategori, sebutkan 3-5 contoh brand riil yang ada di Indonesia yang relevan, format:]
#### [Kategori]
- **[Nama Brand]** — [alasan kecocokan singkat]

### Strategi Pendekatan
[berikan 3-4 tips cara approach sponsor untuk event seperti ini]

### Paket Sponsorship yang Disarankan
[berikan struktur paket: Platinum, Gold, Silver dengan benefit masing-masing]

Berikan rekomendasi yang realistis dan sesuai skala event ini.
";

        try {
            $result = $this->gemini->generate($prompt);
            return response()->json(['success' => true, 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // AI Acceptance Prediction & Proposal Scoring
    public function predictAcceptance(Request $request, SponsorshipProspect $sponsorshipProspect)
    {
        $event = $sponsorshipProspect->event;

        $prompt = "
Kamu adalah analis sponsorship profesional.
Analisis peluang penerimaan sponsorship berikut dan berikan skor prediksi:

DATA EVENT:
- Nama: {$event->name}
- Kategori: {$event->category}
- Kuota Peserta: {$event->quota}
- Target: {$event->target_participants}

DATA PROSPEK SPONSOR:
- Perusahaan: {$sponsorshipProspect->company_name}
- Industri: {$sponsorshipProspect->industry}
- Paket Ditawarkan: {$sponsorshipProspect->package}
- Nilai Ditawarkan: Rp " . number_format($sponsorshipProspect->offered_amount ?? 0) . "
- Status Saat Ini: {$sponsorshipProspect->status}
- Catatan: {$sponsorshipProspect->notes}

Berikan analisis dalam format markdown:

## 📊 Analisis Peluang Sponsorship

### Skor Prediksi Penerimaan
**[ANGKA 0-100]/100**

### Faktor Pendukung
[poin-poin yang meningkatkan peluang]

### Faktor Penghambat
[poin-poin yang menurunkan peluang]

### Rekomendasi Tindak Lanjut
[langkah konkret untuk meningkatkan peluang diterima]

### Saran Negosiasi
[tips negosiasi nilai/paket sponsorship]

PENTING: Di baris pertama setelah '### Skor Prediksi Penerimaan', tulis HANYA angka skornya dalam format **XX/100** di mana XX adalah angka 0-100.
";

        try {
            $result = $this->gemini->generate($prompt);

            // Extract skor dari hasil AI
            preg_match('/\*\*(\d+)\/100\*\*/', $result, $matches);
            $score = isset($matches[1]) ? (int) $matches[1] : null;

            $sponsorshipProspect->update([
                'ai_analysis'      => $result,
                'acceptance_score' => $score,
            ]);

            return response()->json([
                'success' => true,
                'data'    => $result,
                'score'   => $score,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Kanban board view (group by status)
    public function kanban(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $prospects = SponsorshipProspect::where('event_id', $request->event_id)->get();

        $grouped = $prospects->groupBy('status');

        return response()->json([
            'data' => [
                'prospect'      => $grouped->get('prospect', collect())->values(),
                'contacted'     => $grouped->get('contacted', collect())->values(),
                'negotiating'   => $grouped->get('negotiating', collect())->values(),
                'proposal_sent' => $grouped->get('proposal_sent', collect())->values(),
                'confirmed'     => $grouped->get('confirmed', collect())->values(),
                'rejected'      => $grouped->get('rejected', collect())->values(),
            ]
        ]);
    }
}