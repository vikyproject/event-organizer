<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Event;
use App\Models\Committee;
use App\Models\NotificationLog;
use App\Mail\EventNotification;
use Illuminate\Support\Facades\Mail;

class SendEventReminders extends Command
{
    protected $signature = 'reminders:send';
    protected $description = 'Kirim reminder otomatis untuk event H-1 dan deadline lainnya';

    public function handle()
    {
        $this->sendEventStartReminders();
        $this->info('Reminder check selesai.');
    }

    private function sendEventStartReminders()
    {
        // Event yang mulai besok
        $tomorrow = now()->addDay()->format('Y-m-d');

        $events = Event::whereDate('start_date', $tomorrow)
            ->where('status', 'published')
            ->get();

        foreach ($events as $event) {
            $committees = Committee::where('event_id', $event->id)
                ->whereNotNull('email')
                ->get();

            foreach ($committees as $committee) {
                // Cek supaya tidak kirim reminder dobel untuk event yang sama
                $alreadySent = NotificationLog::where('event_id', $event->id)
                    ->where('recipient_email', $committee->email)
                    ->where('type', 'reminder_meeting')
                    ->whereDate('created_at', now()->format('Y-m-d'))
                    ->exists();

                if ($alreadySent) continue;

                $subject = "Reminder: {$event->name} besok!";
                $message = "Halo {$committee->name},\n\nMengingatkan bahwa event \"{$event->name}\" akan berlangsung besok, " . $event->start_date->format('d F Y, H:i') . " di {$event->location}.\n\nSebagai {$committee->position} di divisi {$committee->division}, pastikan kamu sudah siap dengan tugas masing-masing.\n\nSampai jumpa besok!";

                $log = NotificationLog::create([
                    'event_id'        => $event->id,
                    'type'            => 'reminder_meeting',
                    'channel'         => 'email',
                    'recipient_email' => $committee->email,
                    'recipient_name'  => $committee->name,
                    'subject'         => $subject,
                    'message'         => $message,
                    'status'          => 'pending',
                ]);

                try {
                    Mail::to($committee->email)->send(
                        new EventNotification($subject, $message, $committee->name)
                    );
                    $log->update(['status' => 'sent', 'sent_at' => now()]);
                    $this->info("Reminder terkirim ke {$committee->email}");
                } catch (\Exception $e) {
                    $log->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
                    $this->error("Gagal kirim ke {$committee->email}: " . $e->getMessage());
                }
            }
        }
    }
}