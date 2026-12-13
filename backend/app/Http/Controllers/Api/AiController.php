<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GeminiService;
use Illuminate\Http\Request;

class AiController extends Controller
{
    protected GeminiService $gemini;

    public function __construct(GeminiService $gemini)
    {
        $this->gemini = $gemini;
    }

    // ==========================================
    // AI PROPOSAL GENERATOR
    // ==========================================
    public function generateProposal(Request $request)
    {
        $request->validate([
            'event_name'    => 'required|string',
            'theme'         => 'required|string',
            'category'      => 'required|string',
            'location'      => 'required|string',
            'start_date'    => 'required|string',
            'end_date'      => 'required|string',
            'quota'         => 'required|integer',
            'target'        => 'required|string',
            'organization'  => 'required|string',
        ]);

        $prompt = "
Kamu adalah asisten profesional pembuat proposal kegiatan.
Buatlah proposal kegiatan lengkap dan profesional dalam Bahasa Indonesia berdasarkan informasi berikut:

- Nama Event: {$request->event_name}
- Tema: {$request->theme}
- Kategori: {$request->category}
- Penyelenggara: {$request->organization}
- Lokasi: {$request->location}
- Tanggal: {$request->start_date} s/d {$request->end_date}
- Kuota Peserta: {$request->quota} orang
- Target Peserta: {$request->target}

Format proposal dengan struktur berikut (gunakan markdown):

# PROPOSAL KEGIATAN
## [NAMA EVENT]

### I. LATAR BELAKANG
[isi minimal 2 paragraf yang relevan]

### II. NAMA KEGIATAN
[isi]

### III. TEMA KEGIATAN
[isi]

### IV. TUJUAN KEGIATAN
[minimal 4 poin tujuan]

### V. SASARAN PESERTA
[isi]

### VI. WAKTU DAN TEMPAT
[isi]

### VII. SUSUNAN ACARA
[buat rundown singkat]

### VIII. RENCANA ANGGARAN BIAYA (RAB)
[buat estimasi RAB dalam tabel markdown dengan kolom: No, Item, Qty, Harga Satuan, Total]

### IX. PENUTUP
[isi 1 paragraf penutup yang profesional]

Buatlah proposal yang detail, profesional, dan meyakinkan.
";

        try {
            $result = $this->gemini->generate($prompt);
            return response()->json([
                'success' => true,
                'data'    => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // ==========================================
    // AI RUNDOWN GENERATOR
    // ==========================================
    public function generateRundown(Request $request)
    {
        $request->validate([
            'event_name' => 'required|string',
            'category'   => 'required|string',
            'duration'   => 'required|string',
            'sessions'   => 'required|integer',
            'theme'      => 'nullable|string',
        ]);

        $prompt = "
Kamu adalah asisten profesional event organizer.
Buatlah rundown acara yang detail dan terstruktur dalam Bahasa Indonesia:

- Nama Event: {$request->event_name}
- Tema: {$request->theme}
- Kategori: {$request->category}
- Durasi Total: {$request->duration}
- Jumlah Sesi: {$request->sessions} sesi

Buat rundown dalam format tabel markdown:
| Waktu | Durasi | Sesi/Acara | Penanggung Jawab | Keterangan |
|-------|--------|------------|------------------|------------|

Setelah tabel, tambahkan:
### Catatan Penting
[tuliskan hal-hal yang perlu diperhatikan]

### Potensi Risiko
[tuliskan potensi masalah dan solusinya]

Pastikan rundown realistis, detail, dan sesuai jenis acara.
";

        try {
            $result = $this->gemini->generate($prompt);
            return response()->json([
                'success' => true,
                'data'    => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // ==========================================
    // AI SURAT GENERATOR
    // ==========================================
    public function generateLetter(Request $request)
    {
        $request->validate([
            'type'         => 'required|in:undangan,sponsor,tugas,kerjasama,izin,peminjaman',
            'event_name'   => 'required|string',
            'organization' => 'required|string',
            'recipient'    => 'required|string',
            'details'      => 'nullable|string',
        ]);

        $typeLabel = [
            'undangan'   => 'Surat Undangan',
            'sponsor'    => 'Surat Permohonan Sponsor',
            'tugas'      => 'Surat Tugas',
            'kerjasama'  => 'Surat Kerjasama',
            'izin'       => 'Surat Izin Kegiatan',
            'peminjaman' => 'Surat Peminjaman Tempat/Barang',
        ][$request->type];

        $prompt = "
Kamu adalah asisten profesional pembuat surat resmi.
Buatlah {$typeLabel} yang formal dan profesional dalam Bahasa Indonesia:

- Jenis Surat: {$typeLabel}
- Nama Event: {$request->event_name}
- Pengirim/Organisasi: {$request->organization}
- Penerima: {$request->recipient}
- Detail Tambahan: {$request->details}

Format surat resmi lengkap dengan:
- Kop surat (nama organisasi)
- Nomor surat: [Nomor]/[Kode Org]/[Bulan Romawi]/[Tahun]
- Tanggal surat
- Perihal
- Lampiran
- Pembuka yang sopan
- Isi surat yang jelas dan profesional
- Penutup
- Tanda tangan (nama jabatan)

Gunakan bahasa formal dan sopan sesuai standar surat resmi Indonesia.
";

        try {
            $result = $this->gemini->generate($prompt);
            return response()->json([
                'success' => true,
                'data'    => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // ==========================================
    // AI EVENT CONCEPT GENERATOR
    // ==========================================
    public function generateConcept(Request $request)
    {
        $request->validate([
            'theme'    => 'required|string',
            'category' => 'required|string',
            'target'   => 'required|string',
        ]);

        $prompt = "
Kamu adalah konsultan kreatif event organizer profesional.
Buatlah konsep event yang kreatif dan menarik dalam Bahasa Indonesia:

- Tema: {$request->theme}
- Jenis Acara: {$request->category}
- Target Peserta: {$request->target}

Hasilkan konsep lengkap dengan format markdown:

## 🎯 KONSEP EVENT

### Branding
- **Nama Event yang Disarankan:** [3 pilihan nama kreatif]
- **Tagline:** [tagline yang catchy]
- **Slogan:** [slogan pendek]

### Konsep Utama
- **Tujuan Acara:** [jelaskan]
- **Value Proposition:** [apa yang membuat event ini unik]
- **Suasana yang Diinginkan:** [jelaskan]

### Ide Aktivitas
- **Aktivitas Utama:** [daftar 5 aktivitas]
- **Ide Booth/Stand:** [daftar 4 ide booth]
- **Ide Dekorasi:** [daftar 4 ide dekorasi]
- **Ide Merchandise:** [daftar 4 ide merchandise]

### Strategi Marketing
- **Platform Media Sosial:** [rekomendasi]
- **Ide Konten:** [5 ide konten]
- **Hashtag Saran:** [5 hashtag]

Buat konsep yang kreatif, modern, dan sesuai target peserta.
";

        try {
            $result = $this->gemini->generate($prompt);
            return response()->json([
                'success' => true,
                'data'    => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}