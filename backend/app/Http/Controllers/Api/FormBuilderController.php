<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EventForm;
use App\Models\FormField;
use App\Models\FormSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FormBuilderController extends Controller
{
    // List forms per event
    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $forms = EventForm::where('event_id', $request->event_id)
            ->withCount('submissions')
            ->with('fields')
            ->get();

        return response()->json(['data' => $forms]);
    }

    // Buat form baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id'    => 'required|exists:events,id',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'type'        => 'required|in:participant,visitor,volunteer,sponsor,custom',
            'generate_qr' => 'boolean',
            'quota'       => 'integer|min:0',
            'closes_at'   => 'nullable|date',
        ]);

        $form = EventForm::create($validated);

        // Auto-tambah field default (nama & email)
        FormField::create([
            'event_form_id' => $form->id,
            'label'         => 'Nama Lengkap',
            'field_key'     => 'nama_lengkap',
            'type'          => 'text',
            'required'      => true,
            'placeholder'   => 'Masukkan nama lengkap kamu',
            'order'         => 0,
        ]);

        FormField::create([
            'event_form_id' => $form->id,
            'label'         => 'Email',
            'field_key'     => 'email',
            'type'          => 'email',
            'required'      => true,
            'placeholder'   => 'Masukkan email kamu',
            'order'         => 1,
        ]);

        return response()->json([
            'message' => 'Form berhasil dibuat',
            'data'    => $form->load('fields')
        ], 201);
    }

    // Update form info
    public function update(Request $request, EventForm $eventForm)
    {
        $validated = $request->validate([
            'title'       => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'is_active'   => 'sometimes|boolean',
            'generate_qr' => 'sometimes|boolean',
            'quota'       => 'sometimes|integer|min:0',
            'closes_at'   => 'nullable|date',
        ]);

        $eventForm->update($validated);

        return response()->json([
            'message' => 'Form berhasil diupdate',
            'data'    => $eventForm
        ]);
    }

    // Hapus form
    public function destroy(EventForm $eventForm)
    {
        $eventForm->delete();
        return response()->json(['message' => 'Form berhasil dihapus']);
    }

    // Simpan fields (save semua field sekaligus)
    public function saveFields(Request $request, EventForm $eventForm)
    {
        $request->validate([
            'fields'              => 'required|array',
            'fields.*.label'      => 'required|string',
            'fields.*.type'       => 'required|string',
            'fields.*.required'   => 'boolean',
            'fields.*.options'    => 'nullable|array',
            'fields.*.placeholder'=> 'nullable|string',
            'fields.*.helper_text'=> 'nullable|string',
            'fields.*.order'      => 'integer',
        ]);

        // Hapus fields lama dan replace dengan yang baru
        $eventForm->fields()->delete();

        foreach ($request->fields as $index => $field) {
            FormField::create([
                'event_form_id' => $eventForm->id,
                'label'         => $field['label'],
                'field_key'     => Str::slug($field['label'], '_') . '_' . $index,
                'type'          => $field['type'],
                'required'      => $field['required'] ?? false,
                'options'       => $field['options'] ?? null,
                'placeholder'   => $field['placeholder'] ?? null,
                'helper_text'   => $field['helper_text'] ?? null,
                'order'         => $field['order'] ?? $index,
            ]);
        }

        return response()->json([
            'message' => 'Fields berhasil disimpan',
            'data'    => $eventForm->load('fields')
        ]);
    }

    // List submissions
    public function submissions(Request $request, EventForm $eventForm)
    {
        $submissions = $eventForm->submissions()
            ->latest()
            ->get();

        return response()->json(['data' => $submissions]);
    }

    // Verifikasi submission via QR atau manual
    public function verify(Request $request)
    {
        $request->validate([
            'type'    => 'required|in:qr,manual',
            'qr_code' => 'required_if:type,qr',
            'name'    => 'required_if:type,manual',
            'form_id' => 'required_if:type,manual|exists:event_forms,id',
        ]);

        if ($request->type === 'qr') {
            $submission = FormSubmission::where('qr_code', $request->qr_code)->first();
        } else {
            // Manual — cari berdasarkan nama di form tertentu
            $submission = FormSubmission::where('event_form_id', $request->form_id)
                ->where('submitted_name', 'like', '%' . $request->name . '%')
                ->first();
        }

        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => $request->type === 'qr'
                    ? 'QR Code tidak valid'
                    : 'Nama tidak ditemukan di form ini'
            ], 404);
        }

        if ($submission->status === 'verified') {
            return response()->json([
                'success' => false,
                'message' => 'Sudah diverifikasi sebelumnya',
                'data'    => $submission
            ], 422);
        }

        $submission->update([
            'status'      => 'verified',
            'verified_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Verifikasi berhasil! ✅',
            'data'    => $submission
        ]);
    }

    // Export submissions ke CSV
    public function exportSubmissions(EventForm $eventForm)
    {
        $submissions = $eventForm->submissions()->get();
        $fields      = $eventForm->fields()->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="submissions_' . $eventForm->id . '.csv"',
        ];

        $callback = function () use ($submissions, $fields) {
            $file = fopen('php://output', 'w');

            // Header CSV
            $headerRow = ['No', 'Status', 'Tanggal Submit', 'QR Code'];
            foreach ($fields as $field) {
                $headerRow[] = $field->label;
            }
            fputcsv($file, $headerRow);

            // Data
            foreach ($submissions as $i => $sub) {
                $row = [
                    $i + 1,
                    $sub->status,
                    $sub->created_at->format('d/m/Y H:i'),
                    $sub->qr_code ?? '-',
                ];
                foreach ($fields as $field) {
                    $row[] = $sub->data[$field->field_key] ?? '-';
                }
                fputcsv($file, $row);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}