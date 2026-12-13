<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Committee;
use App\Models\Event;
use App\Services\GeminiService;
use Illuminate\Http\Request;

class CommitteeController extends Controller
{
    protected GeminiService $gemini;

    public function __construct(GeminiService $gemini)
    {
        $this->gemini = $gemini;
    }

    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $committees = Committee::where('event_id', $request->event_id)
            ->orderBy('division')
            ->get();

        return response()->json(['data' => $committees]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id'  => 'required|exists:events,id',
            'user_id'   => 'nullable|exists:users,id',
            'name'      => 'required|string|max:255',
            'email'     => 'nullable|email',
            'phone'     => 'nullable|string',
            'division'  => 'required|string|max:100',
            'position'  => 'required|string|max:100',
            'tasks'     => 'nullable|string',
        ]);

        // Cek duplikat
        $query = Committee::where('event_id', $validated['event_id']);
        if (!empty($validated['user_id'])) {
            $exists = $query->where('user_id', $validated['user_id'])->exists();
        } else {
            $exists = $query->where('email', $validated['email'])->exists();
        }

        if ($exists) {
            return response()->json([
                'message' => 'Panitia sudah terdaftar di event ini'
            ], 422);
        }

        $committee = Committee::create($validated);

        return response()->json([
            'message' => 'Panitia berhasil ditambahkan',
            'data'    => $committee->load('user:id,name,email')
        ], 201);
    }

    public function update(Request $request, Committee $committee)
    {
        $validated = $request->validate([
            'name'     => 'sometimes|string|max:255',
            'email'    => 'nullable|email',
            'phone'    => 'nullable|string',
            'division' => 'sometimes|string|max:100',
            'position' => 'sometimes|string|max:100',
            'tasks'    => 'nullable|string',
        ]);

        $committee->update($validated);

        return response()->json([
            'message' => 'Panitia berhasil diupdate',
            'data'    => $committee
        ]);
    }

    public function destroy(Committee $committee)
    {
        $committee->delete();
        return response()->json(['message' => 'Panitia berhasil dihapus']);
    }

    // AI Job Assignment
    public function aiAssignment(Request $request)
    {
        $request->validate([
        'event_id' => 'required|exists:events,id',
    ]);

    $event      = Event::find($request->event_id);
    $committees = Committee::where('event_id', $request->event_id)->get();

    if ($committees->count() === 0) {
        return response()->json([
            'success' => false,
            'message' => 'Tambahkan panitia dulu sebelum generate assignment'
        ], 422);
    }

    $committeeList = $committees->map(fn($c) =>
        "- {$c->name} ({$c->division} — {$c->position})"
    )->join("\n");

        $prompt = "
Kamu adalah event organizer profesional.
Buatkan pembagian tugas yang detail dan adil untuk panitia event berikut:

Event: {$event->name}
Kategori: {$event->category}
Lokasi: {$event->location}
Tanggal: " . ($event->start_date ? $event->start_date->format('d F Y') : '-') . "

Daftar Panitia:
{$committeeList}

Buatkan job assignment dalam format markdown:

## 📋 Job Assignment — {$event->name}

### Ketentuan Umum
[tuliskan ketentuan umum panitia]

### Pembagian Tugas per Divisi

[untuk setiap divisi yang ada, tuliskan:]
#### Divisi [Nama Divisi]
**Tugas Utama:**
- [tugas 1]
- [tugas 2]
- [tugas 3]

**Timeline:**
- H-30: [kegiatan]
- H-7: [kegiatan]
- H-1: [kegiatan]
- Hari H: [kegiatan]
- H+1: [kegiatan]

### Koordinasi Antar Divisi
[jelaskan mekanisme koordinasi]

### SOP Darurat
[tuliskan SOP jika terjadi masalah]

Buat assignment yang detail, realistis, dan sesuai jenis event.
";

        try {
            $result = $this->gemini->generate($prompt);
            return response()->json(['success' => true, 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // AI Committee Recommendation
    public function aiRecommendation(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id',
        ]);

        $event = Event::find($request->event_id);

        $prompt = "
Kamu adalah konsultan event organizer profesional.
Berikan rekomendasi struktur panitia yang ideal untuk event berikut:

Event: {$event->name}
Kategori: {$event->category}
Lokasi: {$event->location}
Kuota Peserta: {$event->quota} orang
Tanggal: " . ($event->start_date ? $event->start_date->format('d F Y') : '-') . "

Berikan rekomendasi dalam format markdown:

## 👥 Rekomendasi Struktur Panitia

### Jumlah Panitia yang Dibutuhkan
[jelaskan total dan alasannya]

### Struktur Organisasi

#### Steering Committee
- [jabatan dan jumlah]

#### Organizing Committee
[untuk setiap divisi:]
**Divisi [Nama]** ([jumlah orang])
- Ketua Divisi: 1 orang
- Anggota: [jumlah] orang
- Tanggung jawab: [deskripsi singkat]

### Rekomendasi Kualifikasi
[jelaskan kualifikasi yang dibutuhkan per divisi]

### Tips Rekrutmen
[berikan 3-5 tips rekrutmen panitia]

Sesuaikan dengan skala dan jenis event.
";

        try {
            $result = $this->gemini->generate($prompt);
            return response()->json(['success' => true, 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}