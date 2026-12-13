<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Imports\ParticipantImport;
use Maatwebsite\Excel\Facades\Excel;

class ParticipantController extends Controller
{
    // List peserta per event
    public function index(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id'
        ]);

        $participants = Participant::where('event_id', $request->event_id)
            ->latest()
            ->get();

        return response()->json([
            'data' => $participants
        ]);
    }

    //import peserta via Excel
    public function import(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id',
            'file'     => 'required|file|mimes:xlsx,xls,csv|max:2048',
        ]);

        $import = new ParticipantImport((int) $request->event_id);

        Excel::import($import, $request->file('file'));

        return response()->json([
            'message'  => 'Import selesai',
            'imported' => count($import->getImported()),
            'skipped'  => count($import->getSkipped()),
            'details'  => [
                'imported_emails' => $import->getImported(),
                'skipped_emails'  => $import->getSkipped(),
            ]
        ]);
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template_peserta.csv"',
        ];

        $rows = [
            ['nama', 'email', 'no_hp', 'institusi'],
            ['John Doe', 'john@email.com', '081234567890', 'Universitas ABC'],
            ['Jane Doe', 'jane@email.com', '089876543210', 'Universitas XYZ'],
        ];

        $callback = function () use ($rows) {
            $file = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // Daftarkan peserta baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id'    => 'required|exists:events,id',
            'name'        => 'required|string|max:255',
            'email'       => 'required|email',
            'phone'       => 'nullable|string',
            'institution' => 'nullable|string',
        ]);

        // Cek apakah email sudah terdaftar di event ini
        $exists = Participant::where('event_id', $validated['event_id'])
            ->where('email', $validated['email'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Email sudah terdaftar di event ini'
            ], 422);
        }

        // Generate QR code unik
        $qrCode = 'EVT-' . strtoupper(Str::random(10));

        $participant = Participant::create([
            ...$validated,
            'qr_code' => $qrCode,
            'status'  => 'registered',
        ]);

        // Generate QR image sebagai base64
        $qrImage = base64_encode(
            QrCode::format('png')->size(300)->generate($qrCode)
        );

        return response()->json([
            'message' => 'Peserta berhasil didaftarkan',
            'data'    => $participant,
            'qr_image' => 'data:image/png;base64,' . $qrImage
        ], 201);
    }

    // Get QR code peserta
    public function getQr(Participant $participant)
    {
        $qrImage = base64_encode(
            QrCode::format('png')->size(300)->generate($participant->qr_code)
        );

        return response()->json([
            'data'     => $participant,
            'qr_image' => 'data:image/png;base64,' . $qrImage
        ]);
    }

    // Check In via scan QR
    public function checkIn(Request $request)
    {
        $request->validate([
            'qr_code' => 'required|string'
        ]);

        $participant = Participant::where('qr_code', $request->qr_code)->first();

        if (!$participant) {
            return response()->json([
                'success' => false,
                'message' => 'QR Code tidak valid'
            ], 404);
        }

        if ($participant->status === 'attended') {
            return response()->json([
                'success' => false,
                'message' => 'Peserta sudah check-in sebelumnya',
                'data'    => $participant
            ], 422);
        }

        $participant->update([
            'status'       => 'attended',
            'checked_in_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Check-in berhasil! Selamat datang ' . $participant->name,
            'data'    => $participant
        ]);
    }

    // Statistik kehadiran
    public function stats(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id'
        ]);

        $eventId = $request->event_id;

        $total      = Participant::where('event_id', $eventId)->count();
        $attended   = Participant::where('event_id', $eventId)->where('status', 'attended')->count();
        $registered = Participant::where('event_id', $eventId)->where('status', 'registered')->count();
        $cancelled  = Participant::where('event_id', $eventId)->where('status', 'cancelled')->count();

        // Jam ramai — group by jam check-in
        $busyHours = Participant::where('event_id', $eventId)
            ->whereNotNull('checked_in_at')
            ->selectRaw('HOUR(checked_in_at) as hour, COUNT(*) as count')
            ->groupBy('hour')
            ->orderBy('hour')
            ->get();

        return response()->json([
            'data' => [
                'total'      => $total,
                'attended'   => $attended,
                'registered' => $registered,
                'cancelled'  => $cancelled,
                'percentage' => $total > 0 ? round(($attended / $total) * 100, 1) : 0,
                'busy_hours' => $busyHours,
            ]
        ]);
    }

    public function destroy(Participant $participant)
    {
        $participant->delete();
        return response()->json(['message' => 'Peserta berhasil dihapus']);
    }
}