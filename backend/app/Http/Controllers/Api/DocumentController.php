<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Event;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use Smalot\PdfParser\Parser as PdfParser;
use PhpOffice\PhpWord\IOFactory;

class DocumentController extends Controller
{
    protected GeminiService $gemini;

    public function __construct(GeminiService $gemini)
    {
        $this->gemini = $gemini;
    }

    // List dokumen per event
    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $documents = Document::where('event_id', $request->event_id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['data' => $documents]);
    }

    // Import dokumen dari file (PDF/DOCX)
    public function importFile(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id',
            'title'    => 'required|string|max:255',
            'category' => 'required|in:proposal,proposal_sponsorship,rundown,surat,lpj,tor,lainnya',
            'file'     => 'required|file|mimes:pdf|max:10240', //hanya PDF
        ]);

        $file          = $request->file('file');
        $extension     = strtolower($file->getClientOriginalExtension());
        $originalName  = $file->getClientOriginalName();

        // Simpan file ke storage
        $fileName  = time() . '_' . \Illuminate\Support\Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $extension;
        $filePath  = $file->storeAs('documents', $fileName, 'public');

        $document = Document::create([
            'event_id'          => $request->event_id,
            'title'             => $request->title,
            'category'          => $request->category,
            'content'           => '',
            'generated_by'      => 'import',
            'file_path'         => $filePath,
            'file_type'         => $extension,
            'original_filename' => $originalName,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Dokumen berhasil diimport',
            'data'    => $document
        ], 201);
    }

    // Serve file
    public function serveFile(Document $document)
    {
        if (!$document->file_path) abort(404);

        $path = storage_path('app/public/' . $document->file_path);

        if (!file_exists($path)) {
            abort(404, 'File tidak ditemukan di: ' . $path);
        }

        $mimeTypes = [
            'pdf'   => 'application/pdf',
            'docx'  => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc'   => 'application/msword',
            'jpg'   => 'image/jpeg',
            'jpeg'  => 'image/jpeg',
            'png'   => 'image/png',
            'gif'   => 'image/gif',
            'webp'  => 'image/webp',
            'mp4'   => 'video/mp4',
            'mp3'   => 'audio/mpeg',
            'wav'   => 'audio/wav',
            'ogg'   => 'audio/ogg',
        ];

        // Ambil ekstensi dari original_filename kalau file_type tidak ada di map
        $ext  = strtolower(pathinfo($document->original_filename ?? '', PATHINFO_EXTENSION));
        $mime = $mimeTypes[$ext] ?? mime_content_type($path);

        $disposition = request()->query('download') ? 'attachment' : 'inline';

        return response()->file($path, [
            'Content-Type'        => $mime,
            'Content-Disposition' => $disposition . '; filename="' . ($document->original_filename ?? 'file') . '"',
        ]);
    }

    // Simpan dokumen
    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id'     => 'required|exists:events,id',
            'title'        => 'required|string|max:255',
            'category'     => 'required|in:proposal,proposal_sponsorship,rundown,surat,lpj,tor,lainnya',
            'content'      => 'required|string',
            'generated_by' => 'nullable|string',
        ]);

        $document = Document::create($validated);

        return response()->json([
            'message' => 'Dokumen berhasil disimpan',
            'data'    => $document
        ], 201);
    }

    // Update dokumen
    public function update(Request $request, Document $document)
    {
        $validated = $request->validate([
            'title'    => 'sometimes|string|max:255',
            'content'  => 'sometimes|string',
            'category' => 'sometimes|in:proposal,proposal_sponsorship,rundown,surat,lpj,tor,lainnya',
        ]);

        $document->update($validated);

        return response()->json([
            'message' => 'Dokumen berhasil diupdate',
            'data'    => $document
        ]);
    }

    // Hapus dokumen
    public function destroy(Document $document)
    {
        $document->delete();
        return response()->json(['message' => 'Dokumen berhasil dihapus']);
    }

    // Generate LPJ otomatis
    public function generateLpj(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $event        = Event::find($request->event_id);
        $participants = $event->participants()->count();
        $attended     = $event->participants()->where('status', 'attended')->count();
        $income       = $event->transactions()->where('type', 'income')->where('status', 'completed')->sum('amount');
        $expense      = $event->transactions()->where('type', 'expense')->where('status', 'completed')->sum('amount');
        $tournaments  = $event->tournaments()->count();
        $theme        = $event->theme ?? '-';

        $prompt = "
Buatlah Laporan Pertanggungjawaban (LPJ) yang lengkap dan profesional dalam Bahasa Indonesia:

Event: {$event->name}
Tema: {$theme}
Kategori: {$event->category}
Lokasi: {$event->location}
Tanggal: " . ($event->start_date ? $event->start_date->format('d F Y') : '-') . " s/d " . ($event->end_date ? $event->end_date->format('d F Y') : '-') . "

Data Pelaksanaan:
- Total Peserta Terdaftar: {$participants} orang
- Total Hadir: {$attended} orang
- Tingkat Kehadiran: " . ($participants > 0 ? round(($attended/$participants)*100, 1) : 0) . "%
- Total Pemasukan: Rp " . number_format($income) . "
- Total Pengeluaran: Rp " . number_format($expense) . "
- Saldo: Rp " . number_format($income - $expense) . "
- Jumlah Tournament: {$tournaments}

Buat LPJ dalam format markdown:

# LAPORAN PERTANGGUNGJAWABAN
## {$event->name}

### I. PENDAHULUAN
#### A. Latar Belakang
#### B. Tujuan Kegiatan

### II. PELAKSANAAN KEGIATAN
#### A. Waktu dan Tempat
#### B. Susunan Panitia
#### C. Peserta
#### D. Rangkaian Acara

### III. LAPORAN KEUANGAN
#### A. Pemasukan
#### B. Pengeluaran
#### C. Rekapitulasi

### IV. EVALUASI
#### A. Keberhasilan
#### B. Kendala dan Solusi
#### C. Rekomendasi

### V. PENUTUP

Buat LPJ yang detail dan profesional sesuai standar organisasi.
";

        try {
            $result = $this->gemini->generate($prompt);

            // Auto simpan ke document center
            $document = Document::create([
                'event_id'     => $event->id,
                'title'        => 'LPJ ' . $event->name,
                'category'     => 'lpj',
                'content'      => $result,
                'generated_by' => 'ai',
            ]);

            return response()->json([
                'success' => true,
                'data'    => $result,
                'document' => $document
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}