<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CertificateTemplate;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Committee;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;

class CertificateController extends Controller
{
    // === TEMPLATES ===

    public function templates(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $templates = CertificateTemplate::where('event_id', $request->event_id)->get();

        return response()->json(['data' => $templates]);
    }

    public function storeTemplate(Request $request)
    {
        $validated = $request->validate([
            'event_id'         => 'required|exists:events,id',
            'type'             => 'required|in:participant,committee',
            'title'            => 'required|string|max:255',
            'body_text'        => 'required|string',
            'signer_name'      => 'nullable|string',
            'signer_position'  => 'nullable|string',
            'background_color' => 'nullable|string',
            'accent_color'     => 'nullable|string',
        ]);

        $template = CertificateTemplate::updateOrCreate(
            ['event_id' => $validated['event_id'], 'type' => $validated['type']],
            $validated
        );

        return response()->json(['message' => 'Template tersimpan', 'data' => $template], 201);
    }

    public function uploadLogo(Request $request, CertificateTemplate $certificateTemplate)
    {
        $request->validate(['logo' => 'required|image|max:2048']);

        $path = $request->file('logo')->store('certificate-assets', 'public');
        $certificateTemplate->update(['logo_path' => $path]);

        return response()->json(['message' => 'Logo diupload', 'data' => $certificateTemplate]);
    }

    // === GENERATE CERTIFICATES ===

    // Generate untuk semua peserta yang hadir
    public function generateForParticipants(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $event    = Event::find($request->event_id);

        // Tambahkan fresh() supaya ambil data terbaru dari DB
        $template = CertificateTemplate::where('event_id', $event->id)
            ->where('type', 'participant')
            ->first();

        if (!$template) {
            return response()->json(['message' => 'Buat template sertifikat peserta dulu'], 422);
        }

        // Refresh dari database untuk pastikan data terbaru
        $template = $template->fresh();

        // Debug — cek apakah custom_design_path ada
        \Illuminate\Support\Facades\Log::info('Template data:', [
            'id'                  => $template->id,
            'custom_design_path'  => $template->custom_design_path,
            'text_positions'      => $template->text_positions,
        ]);

        $participants = Participant::where('event_id', $event->id)
            ->where('status', 'attended')
            ->get();

        $generated = 0;
        foreach ($participants as $p) {
            $exists = Certificate::where('event_id', $event->id)
                ->where('recipient_type', 'participant')
                ->where('recipient_id', $p->id)
                ->exists();

            if ($exists) continue;

            $this->createCertificate($event, $template, 'participant', $p->id, $p->name);
            $generated++;
        }

        return response()->json([
            'message'         => "{$generated} sertifikat peserta berhasil digenerate",
            'total_eligible'  => $participants->count(),
        ]);
    }

    // Generate untuk panitia (semua, atau filter minimal score tertentu)
    public function generateForCommittees(Request $request)
    {
        $request->validate([
            'event_id'  => 'required|exists:events,id',
            'min_score' => 'nullable|integer',
        ]);

        $event    = Event::find($request->event_id);
        $template = CertificateTemplate::where('event_id', $event->id)->where('type', 'committee')->first();

        if (!$template) {
            return response()->json(['message' => 'Buat template sertifikat panitia dulu'], 422);
        }

        $committees = Committee::where('event_id', $event->id)->with('performanceScore')->get();

        if ($request->min_score) {
            $committees = $committees->filter(fn($c) => ($c->performanceScore?->total_score ?? 0) >= $request->min_score);
        }

        $generated = 0;
        foreach ($committees as $c) {
            $exists = Certificate::where('event_id', $event->id)
                ->where('recipient_type', 'committee')
                ->where('recipient_id', $c->id)
                ->exists();

            if ($exists) continue;

            $this->createCertificate($event, $template, 'committee', $c->id, $c->name);
            $generated++;
        }

        return response()->json([
            'message' => "{$generated} sertifikat panitia berhasil digenerate",
            'total_eligible' => $committees->count(),
        ]);
    }

    private function createCertificate(Event $event, CertificateTemplate $template, string $type, int $recipientId, string $name): Certificate
    {
        $certNumber = sprintf(
            '%03d/%s/%s/%s',
            Certificate::where('event_id', $event->id)->count() + 1,
            strtoupper(Str::substr($event->category, 0, 3)),
            now()->format('m'),
            now()->format('Y')
        );

        $verificationCode = strtoupper(Str::random(10));

        $bodyText = str_replace(
            ['{{name}}', '{{event_name}}', '{{event_date}}', '{{location}}'],
            [$name, $event->name, $event->start_date?->format('d F Y'), $event->location],
            $template->body_text
        );

        $certificate = Certificate::create([
            'event_id'                => $event->id,
            'certificate_template_id' => $template->id,
            'recipient_type'          => $type,
            'recipient_id'            => $recipientId,
            'recipient_name'          => $name,
            'certificate_number'      => $certNumber,
            'verification_code'       => $verificationCode,
        ]);

        // Cek apakah pakai desain custom atau template HTML
        if ($template->custom_design_path) {
            $pdf = $this->generateWithCustomDesign($template, $name, $certNumber, $event);
        } else {
            $pdf = Pdf::loadView('certificates.template', [
                'template'           => $template,
                'event'              => $event->load('organization'),
                'recipient_name'     => $name,
                'body_text'          => $bodyText,
                'certificate_number' => $certNumber,
                'verification_code'  => $verificationCode,
            ])->setPaper('a4', 'landscape');
        }

        $fileName = 'certificate_' . $certificate->id . '_' . Str::slug($name) . '.pdf';
        $path     = 'certificates/' . $fileName;

        \Illuminate\Support\Facades\Storage::disk('public')->put($path, $pdf->output());

        $certificate->update(['file_path' => $path, 'generated_at' => now()]);

        return $certificate;
    }

    private function generateWithCustomDesign(CertificateTemplate $template, string $name, string $certNumber, Event $event): \Barryvdh\DomPDF\PDF
    {
        $designPath = storage_path('app/public/' . $template->custom_design_path);

        if (!file_exists($designPath)) {
            \Illuminate\Support\Facades\Log::error('Design file not found: ' . $designPath);
            return Pdf::loadView('certificates.template', [
                'template'           => $template,
                'event'              => $event,
                'recipient_name'     => $name,
                'body_text'          => $name,
                'certificate_number' => $certNumber,
                'verification_code'  => '',
            ])->setPaper('a4', 'landscape');
        }

        // Encode background ke base64
        $bgData      = base64_encode(file_get_contents($designPath));
        $bgExtension = strtolower(pathinfo($designPath, PATHINFO_EXTENSION));
        $bgMime      = in_array($bgExtension, ['jpg', 'jpeg']) ? 'image/jpeg' : 'image/png';
        $bgBase64    = "data:{$bgMime};base64,{$bgData}";

        // Placeholder values
        $placeholders = [
            '{{name}}'        => htmlspecialchars($name),
            '{{event_name}}'  => htmlspecialchars($event->name),
            '{{event_date}}'  => $event->start_date?->format('d F Y') ?? '-',
            '{{location}}'    => htmlspecialchars($event->location ?? '-'),
            '{{cert_number}}' => htmlspecialchars($certNumber),
            '{{date}}'        => now()->format('d F Y'),
        ];

        // Gunakan elements baru kalau ada, fallback ke text_positions lama
        $elements = $template->elements ?? null;

        if (!$elements) {
            $positions = $template->text_positions ?? [];
            $namePos   = $positions['name']   ?? ['x' => 50, 'y' => 45, 'size' => 32, 'color' => '#1f2937', 'align' => 'center'];
            $numberPos = $positions['number'] ?? ['x' => 50, 'y' => 78, 'size' => 11, 'color' => '#6b7280', 'align' => 'center'];
            $datePos   = $positions['date']   ?? ['x' => 50, 'y' => 84, 'size' => 11, 'color' => '#6b7280', 'align' => 'center'];

            $elements = [
                ['id' => 'name',   'type' => 'text', 'value' => '{{name}}',             'x' => $namePos['x'],   'y' => $namePos['y'],   'size' => $namePos['size'] ?? 32,   'color' => $namePos['color'] ?? '#1f2937', 'align' => $namePos['align'] ?? 'center', 'bold' => true],
                ['id' => 'number', 'type' => 'text', 'value' => 'No. {{cert_number}}',  'x' => $numberPos['x'], 'y' => $numberPos['y'], 'size' => $numberPos['size'] ?? 11, 'color' => $numberPos['color'] ?? '#6b7280', 'align' => $numberPos['align'] ?? 'center', 'bold' => false],
                ['id' => 'date',   'type' => 'text', 'value' => '{{date}}',              'x' => $datePos['x'],   'y' => $datePos['y'],   'size' => $datePos['size'] ?? 11,   'color' => $datePos['color'] ?? '#6b7280', 'align' => $datePos['align'] ?? 'center', 'bold' => false],
            ];
        }

        // Build HTML elements
        $elementsHtml = '';
        foreach ($elements as $el) {
            $x   = $el['x'] ?? 50;
            $y   = $el['y'] ?? 50;
            $xMm = round(297 * $x / 100, 1);
            $yMm = round(210 * $y / 100, 1);

            if ($el['type'] === 'text') {
            $value    = str_replace(array_keys($placeholders), array_values($placeholders), $el['value'] ?? '');
            $align    = $el['align'] ?? 'center';
            $fontSize = $el['size'] ?? 14;

            // Lebar container = 120mm, di-anchor dari titik x
            $containerWidth = 120;
            $halfContainer  = $containerWidth / 2;

            if ($align === 'center') {
                $leftMm   = max(0, round($xMm - $halfContainer, 1));
                $posStyle = "left: {$leftMm}mm; width: {$containerWidth}mm; text-align: center;";
            } elseif ($align === 'left') {
                $posStyle = "left: {$xMm}mm; width: {$containerWidth}mm; text-align: left;";
            } else {
                $rightMm  = round(297 - $xMm, 1);
                $posStyle = "right: {$rightMm}mm; width: {$containerWidth}mm; text-align: right;";
            }

            $elementsHtml .= '
            <div style="
                position: absolute;
                top: ' . $yMm . 'mm;
                ' . $posStyle . '
                font-size: ' . $fontSize . 'px;
                color: ' . ($el['color'] ?? '#1f2937') . ';
                font-weight: ' . (($el['bold'] ?? false) ? 'bold' : 'normal') . ';
                white-space: nowrap;
                overflow: visible;
            ">' . $value . '</div>';

            } elseif ($el['type'] === 'image' && !empty($el['image_path'])) {
                $imgPath = storage_path('app/public/' . $el['image_path']);
                if (file_exists($imgPath)) {
                    $imgData   = base64_encode(file_get_contents($imgPath));
                    $imgBase64 = 'data:image/png;base64,' . $imgData;
                    $widthMm   = round(297 * ($el['width']  ?? 15) / 100, 1);
                    $heightMm  = round(210 * ($el['height'] ?? 8)  / 100, 1);
                    $xOffsetMm = round($xMm - $widthMm / 2, 1);

                    $elementsHtml .= '
                    <img src="' . $imgBase64 . '" style="
                        position: absolute;
                        top: ' . $yMm . 'mm;
                        left: ' . $xOffsetMm . 'mm;
                        width: ' . $widthMm . 'mm;
                        height: ' . $heightMm . 'mm;
                        object-fit: contain;
                    " />';
                }
            }
        }

        $html = '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <style>
                @page { margin: 0; size: A4 landscape; }
                body  { margin: 0; padding: 0; font-family: "DejaVu Sans", sans-serif; }
                .wrapper {
                    position: relative;
                    width: 297mm;
                    height: 210mm;
                    overflow: hidden;
                }
                .bg {
                    position: absolute;
                    top: 0; left: 0;
                    width: 297mm;
                    height: 210mm;
                }
            </style>
        </head>
        <body>
            <div class="wrapper">
                <img class="bg" src="' . $bgBase64 . '" />
                ' . $elementsHtml . '
            </div>
        </body>
        </html>';

        return Pdf::loadHTML($html)->setPaper('a4', 'landscape');
    }

    // List semua sertifikat
    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $certificates = Certificate::where('event_id', $request->event_id)->latest()->get();

        return response()->json(['data' => $certificates]);
    }

    public function destroy(Certificate $certificate)
    {
        if ($certificate->file_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($certificate->file_path);
        }
        $certificate->delete();

        return response()->json(['message' => 'Sertifikat dihapus']);
    }

    // Verifikasi publik
    public function verify(string $code)
    {
        $certificate = Certificate::where('verification_code', $code)->with('event')->first();

        if (!$certificate) {
            return response()->json(['valid' => false, 'message' => 'Sertifikat tidak ditemukan'], 404);
        }

        return response()->json([
            'valid' => true,
            'data'  => [
                'recipient_name'     => $certificate->recipient_name,
                'certificate_number' => $certificate->certificate_number,
                'event_name'         => $certificate->event->name,
                'issued_at'          => $certificate->generated_at,
                'type'               => $certificate->recipient_type,
            ]
        ]);
    }
    // Upload desain custom
    public function uploadDesign(Request $request, CertificateTemplate $certificateTemplate)
    {
        $request->validate([
            'design' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        // Hapus desain lama
        if ($certificateTemplate->custom_design_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($certificateTemplate->custom_design_path);
        }

        $file      = $request->file('design');
        $extension = $file->getClientOriginalExtension();
        $fileName  = 'cert_design_' . $certificateTemplate->id . '_' . time() . '.' . $extension;
        $path      = $file->storeAs('certificate-designs', $fileName, 'public');

        $certificateTemplate->update(['custom_design_path' => $path]);

        return response()->json([
            'message' => 'Desain berhasil diupload',
            'data'    => $certificateTemplate,
            'url'     => asset('storage/' . $path),
        ]);
    }

    // Simpan posisi teks
    public function saveTextPositions(Request $request, CertificateTemplate $certificateTemplate)
    {
        $request->validate([
            'text_positions'              => 'required|array',
            'text_positions.name.x'       => 'required|numeric',
            'text_positions.name.y'       => 'required|numeric',
            'text_positions.name.size'    => 'nullable|integer',
            'text_positions.name.color'   => 'nullable|string',
            'text_positions.name.align'   => 'nullable|in:left,center,right',
            'text_positions.number.x'     => 'nullable|numeric',
            'text_positions.number.y'     => 'nullable|numeric',
            'text_positions.date.x'       => 'nullable|numeric',
            'text_positions.date.y'       => 'nullable|numeric',
        ]);

        $certificateTemplate->update([
            'text_positions' => $request->text_positions
        ]);

        return response()->json([
            'message' => 'Posisi teks tersimpan',
            'data'    => $certificateTemplate,
        ]);
    }

    // Simpan semua elements (teks + gambar TTD)
    public function saveElements(Request $request, CertificateTemplate $certificateTemplate)
    {
        $request->validate([
            'elements'          => 'required|array',
            'elements.*.id'     => 'required|string',
            'elements.*.type'   => 'required|in:text,image',
            'elements.*.label'  => 'required|string',
            'elements.*.x'      => 'required|numeric',
            'elements.*.y'      => 'required|numeric',
        ]);

        $certificateTemplate->update(['elements' => $request->elements]);

        return response()->json(['message' => 'Elements tersimpan', 'data' => $certificateTemplate]);
    }

    // Upload gambar TTD / logo (image element)
    public function uploadElementImage(Request $request, CertificateTemplate $certificateTemplate)
    {
        $request->validate([
            'image'      => 'required|file|mimes:png|max:2048', // PNG only
            'element_id' => 'required|string',
        ]);

        $file     = $request->file('image');
        $fileName = 'sig_' . $certificateTemplate->id . '_' . $request->element_id . '_' . time() . '.png';
        $path     = $file->storeAs('certificate-signatures', $fileName, 'public');

        // Update element yang sesuai dengan image_path baru
        $elements = $certificateTemplate->elements ?? [];
        foreach ($elements as &$el) {
            if ($el['id'] === $request->element_id) {
                // Hapus file lama kalau ada
                if (!empty($el['image_path'])) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($el['image_path']);
                }
                $el['image_path'] = $path;
                break;
            }
        }

        $certificateTemplate->update(['elements' => $elements]);

        return response()->json([
            'message'    => 'Gambar TTD berhasil diupload',
            'path'       => $path,
            'url'        => asset('storage/' . $path),
            'element_id' => $request->element_id,
        ]);
    }
}