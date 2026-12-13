<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RiskAssessment;
use App\Models\Event;
use App\Services\GeminiService;
use Illuminate\Http\Request;

class RiskAssessmentController extends Controller
{
    protected GeminiService $gemini;

    public function __construct(GeminiService $gemini)
    {
        $this->gemini = $gemini;
    }

    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $assessments = RiskAssessment::where('event_id', $request->event_id)
            ->latest()
            ->get();

        return response()->json(['data' => $assessments]);
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'event_id'         => 'required|exists:events,id',
            'weather_concern'  => 'nullable|boolean',
            'security_level'   => 'nullable|in:rendah,sedang,tinggi',
            'parking_available'=> 'nullable|boolean',
            'expected_crowd'   => 'nullable|in:sedikit,sedang,padat,sangat_padat',
            'indoor_outdoor'   => 'nullable|in:indoor,outdoor,both',
            'additional_notes' => 'nullable|string',
        ]);

        $event = Event::find($validated['event_id']);

        $riskFactors = [
            'weather_concern'   => $validated['weather_concern'] ?? false,
            'security_level'    => $validated['security_level'] ?? 'sedang',
            'parking_available' => $validated['parking_available'] ?? true,
            'expected_crowd'    => $validated['expected_crowd'] ?? 'sedang',
            'indoor_outdoor'    => $validated['indoor_outdoor'] ?? 'indoor',
            'additional_notes'  => $validated['additional_notes'] ?? '',
        ];

        $prompt = "
Kamu adalah konsultan keamanan dan manajemen risiko event profesional.
Lakukan analisis risiko lengkap untuk event berikut dan berikan mitigation plan:

DATA EVENT:
- Nama Event: {$event->name}
- Kategori: {$event->category}
- Lokasi: {$event->location}
- Tanggal: " . ($event->start_date ? $event->start_date->format('d F Y') : '-') . "
- Kuota Peserta: {$event->quota} orang
- Tipe Venue: {$riskFactors['indoor_outdoor']}

FAKTOR RISIKO TAMBAHAN:
- Kekhawatiran Cuaca: " . ($riskFactors['weather_concern'] ? 'Ya' : 'Tidak') . "
- Level Keamanan yang Tersedia: {$riskFactors['security_level']}
- Ketersediaan Parkir: " . ($riskFactors['parking_available'] ? 'Tersedia' : 'Tidak tersedia/terbatas') . "
- Estimasi Kepadatan Pengunjung: {$riskFactors['expected_crowd']}
- Catatan Tambahan: {$riskFactors['additional_notes']}

Buatlah analisis risiko dalam format markdown:

# ANALISIS RISIKO EVENT
## {$event->name}

### 🎯 Tingkat Risiko Keseluruhan
[Tentukan: RENDAH / SEDANG / TINGGI / KRITIS — beri justifikasi singkat]

### ⚠️ Identifikasi Risiko

#### 1. Risiko Cuaca
[analisis dan dampak]

#### 2. Risiko Keamanan
[analisis dan dampak]

#### 3. Risiko Parkir & Transportasi
[analisis dan dampak]

#### 4. Risiko Kepadatan/Antrean
[analisis dan dampak]

#### 5. Risiko Lainnya
[risiko spesifik sesuai kategori event ini]

### 🛡️ Rencana Mitigasi

#### Sebelum Event (H-7 s/d H-1)
[langkah konkret]

#### Saat Event Berlangsung
[langkah konkret]

#### Jalur Evakuasi & Tanggap Darurat
[SOP evakuasi]

### 👥 Kebutuhan Personel Keamanan
[estimasi jumlah dan posisi]

### 📋 Checklist Kesiapan
[daftar checklist sebelum hari-H, minimal 8 poin]

Berikan analisis yang detail, realistis, dan actionable.
";

        try {
            $result = $this->gemini->generate($prompt);

            // Deteksi risk level dari hasil AI
            $riskLevel = 'medium';
            if (stripos($result, 'KRITIS') !== false) $riskLevel = 'critical';
            elseif (stripos($result, 'TINGGI') !== false) $riskLevel = 'high';
            elseif (stripos($result, 'RENDAH') !== false) $riskLevel = 'low';

            $assessment = RiskAssessment::create([
                'event_id'     => $event->id,
                'content'      => $result,
                'risk_factors' => $riskFactors,
                'risk_level'   => $riskLevel,
            ]);

            return response()->json([
                'success' => true,
                'data'    => $assessment
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(RiskAssessment $riskAssessment)
    {
        $riskAssessment->delete();
        return response()->json(['message' => 'Assessment berhasil dihapus']);
    }
}