<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Document;
use App\Models\Transaction;
use App\Models\Participant;
use App\Models\Tournament;
use App\Models\KnowledgeChunk;

class KnowledgeIndexService
{
    protected EmbeddingService $embedding;

    public function __construct(EmbeddingService $embedding)
    {
        $this->embedding = $embedding;
    }

    // Index satu event beserta semua data terkaitnya
    public function indexEvent(Event $event): array
    {
        $indexed = ['event' => 0, 'documents' => 0, 'transactions' => 0, 'tournaments' => 0, 'participants_summary' => 0];

        // 1. Index info event
        $this->indexChunk(
            'event',
            $event->id,
            $event->id,
            "Event: {$event->name}. Tema: {$event->theme}. Kategori: {$event->category}. " .
            "Lokasi: {$event->location}. Tanggal: " . ($event->start_date?->format('d F Y')) . " sampai " . ($event->end_date?->format('d F Y')) . ". " .
            "Kuota: {$event->quota} peserta. Status: {$event->status}. Deskripsi: {$event->description}",
            ['name' => $event->name, 'category' => $event->category, 'date' => $event->start_date?->format('Y-m-d')]
        );
        $indexed['event']++;

        // 2. Index dokumen (proposal, LPJ, rundown, surat)
        $documents = Document::where('event_id', $event->id)
            ->whereNotIn('category', ['form_upload'])
            ->get();

        foreach ($documents as $doc) {
            $content = $doc->content ?: "Dokumen {$doc->category}: {$doc->title}";
            $this->indexChunk(
                'document', $doc->id, $event->id,
                "Dokumen [{$doc->category}] untuk event {$event->name}: {$doc->title}. " . mb_substr($content, 0, 2000),
                ['title' => $doc->title, 'category' => $doc->category]
            );
            $indexed['documents']++;
        }

        // 3. Index ringkasan keuangan
        $income  = Transaction::where('event_id', $event->id)->where('type', 'income')->where('status', 'completed')->sum('amount');
        $expense = Transaction::where('event_id', $event->id)->where('type', 'expense')->where('status', 'completed')->sum('amount');

        if ($income > 0 || $expense > 0) {
            $this->indexChunk(
                'financial_summary', $event->id, $event->id,
                "Ringkasan keuangan event {$event->name}: Total pemasukan Rp " . number_format($income) .
                ", Total pengeluaran Rp " . number_format($expense) .
                ", Saldo Rp " . number_format($income - $expense) . ".",
                ['income' => $income, 'expense' => $expense]
            );
            $indexed['transactions']++;
        }

        // 4. Index tournament
        $tournaments = Tournament::where('event_id', $event->id)->withCount('teams')->get();
        foreach ($tournaments as $t) {
            $this->indexChunk(
                'tournament', $t->id, $event->id,
                "Tournament {$t->name} ({$t->game}) di event {$event->name}. Format: {$t->format}. " .
                "Jumlah tim: {$t->teams_count}. Prize pool: Rp " . number_format($t->prize_pool ?? 0) . ". Status: {$t->status}.",
                ['name' => $t->name, 'game' => $t->game]
            );
            $indexed['tournaments']++;
        }

        // 5. Index ringkasan peserta
        $totalParticipants = Participant::where('event_id', $event->id)->count();
        $attended           = Participant::where('event_id', $event->id)->where('status', 'attended')->count();

        if ($totalParticipants > 0) {
            $this->indexChunk(
                'participant_summary', $event->id, $event->id,
                "Ringkasan peserta event {$event->name}: Total terdaftar {$totalParticipants} orang, " .
                "yang hadir {$attended} orang. Tingkat kehadiran " .
                round(($attended / $totalParticipants) * 100, 1) . "%.",
                ['total' => $totalParticipants, 'attended' => $attended]
            );
            $indexed['participants_summary']++;
        }

        return $indexed;
    }

    // Buat 1 chunk + generate embedding-nya, simpan/update ke DB
    private function indexChunk(string $sourceType, int $sourceId, ?int $eventId, string $content, array $metadata = []): void
    {
        try {
            $vector = $this->embedding->embed($content);

            KnowledgeChunk::updateOrCreate(
                ['source_type' => $sourceType, 'source_id' => $sourceId],
                [
                    'event_id'  => $eventId,
                    'content'   => $content,
                    'embedding' => $vector,
                    'metadata'  => $metadata,
                ]
            );
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to index {$sourceType}#{$sourceId}: " . $e->getMessage());
        }
    }

    // Index semua event sekaligus
    public function indexAllEvents(): array
    {
        $events = Event::all();
        $results = [];

        foreach ($events as $event) {
            $results[$event->name] = $this->indexEvent($event);
        }

        return $results;
    }
}