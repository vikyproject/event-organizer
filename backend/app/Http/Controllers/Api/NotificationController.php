<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Committee;
use App\Mail\EventNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class NotificationController extends Controller
{
    // List log notifikasi
    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $logs = NotificationLog::where('event_id', $request->event_id)
            ->latest()
            ->get();

        return response()->json(['data' => $logs]);
    }

    // Get daftar penerima (peserta/panitia) untuk dipilih
    public function recipients(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $participants = Participant::where('event_id', $request->event_id)
            ->whereNotNull('email')
            ->get(['id', 'name', 'email'])
            ->map(fn($p) => ['id' => $p->id, 'name' => $p->name, 'email' => $p->email, 'type' => 'participant']);

        $committees = Committee::where('event_id', $request->event_id)
            ->whereNotNull('email')
            ->get(['id', 'name', 'email'])
            ->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'email' => $c->email, 'type' => 'committee']);

        return response()->json([
            'data' => [
                'participants' => $participants,
                'committees'   => $committees,
            ]
        ]);
    }

    // Kirim notifikasi manual
    public function send(Request $request)
    {
        $validated = $request->validate([
            'event_id'  => 'required|exists:events,id',
            'type'      => 'required|in:reminder_meeting,deadline_task,payment_reminder,announcement,custom',
            'recipients'=> 'required|array|min:1',
            'recipients.*.email' => 'required|email',
            'recipients.*.name'  => 'nullable|string',
            'subject'   => 'required|string|max:255',
            'message'   => 'required|string',
        ]);

        $sent   = 0;
        $failed = 0;

        foreach ($validated['recipients'] as $recipient) {
            $log = NotificationLog::create([
                'event_id'        => $validated['event_id'],
                'type'            => $validated['type'],
                'channel'         => 'email',
                'recipient_email' => $recipient['email'],
                'recipient_name'  => $recipient['name'] ?? null,
                'subject'         => $validated['subject'],
                'message'         => $validated['message'],
                'status'          => 'pending',
            ]);

            try {
                Mail::to($recipient['email'])->send(
                    new EventNotification(
                        $validated['subject'],
                        $validated['message'],
                        $recipient['name'] ?? ''
                    )
                );

                $log->update(['status' => 'sent', 'sent_at' => now()]);
                $sent++;
            } catch (\Exception $e) {
                $log->update([
                    'status'        => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
                Log::error('Notification send failed', ['error' => $e->getMessage()]);
                $failed++;
            }
        }

        return response()->json([
            'message' => "Notifikasi terkirim ke {$sent} penerima" . ($failed > 0 ? ", {$failed} gagal" : ""),
            'sent'    => $sent,
            'failed'  => $failed,
        ]);
    }

    // Resend notifikasi yang failed
    public function resend(NotificationLog $notificationLog)
    {
        try {
            Mail::to($notificationLog->recipient_email)->send(
                new EventNotification(
                    $notificationLog->subject,
                    $notificationLog->message,
                    $notificationLog->recipient_name ?? ''
                )
            );

            $notificationLog->update(['status' => 'sent', 'sent_at' => now(), 'error_message' => null]);

            return response()->json(['message' => 'Berhasil dikirim ulang']);
        } catch (\Exception $e) {
            $notificationLog->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
            return response()->json(['message' => 'Gagal: ' . $e->getMessage()], 500);
        }
    }
}