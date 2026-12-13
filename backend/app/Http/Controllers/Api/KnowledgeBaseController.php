<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\KnowledgeChunk;
use App\Services\KnowledgeIndexService;
use App\Services\RagService;
use Illuminate\Http\Request;

class KnowledgeBaseController extends Controller
{
    protected KnowledgeIndexService $indexer;
    protected RagService $rag;

    public function __construct(KnowledgeIndexService $indexer, RagService $rag)
    {
        $this->indexer = $indexer;
        $this->rag     = $rag;
    }

    // Index 1 event tertentu
    public function indexEvent(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $event  = Event::find($request->event_id);
        $result = $this->indexer->indexEvent($event);

        return response()->json([
            'message' => "Event \"{$event->name}\" berhasil diindex",
            'data'    => $result,
        ]);
    }

    // Index semua event
    public function indexAll()
    {
        $results = $this->indexer->indexAllEvents();

        return response()->json([
            'message' => 'Semua event berhasil diindex ke knowledge base',
            'data'    => $results,
        ]);
    }

    // Tanya AI berdasarkan knowledge base
    public function ask(Request $request)
    {
        $request->validate(['question' => 'required|string|max:5000']);

        $result = $this->rag->answer($request->question);

        return response()->json([
            'success' => true,
            'data'    => $result,
        ]);
    }

    // Status knowledge base (berapa banyak data terindex)
    public function status()
    {
        $stats = [
            'total_chunks'  => KnowledgeChunk::count(),
            'by_type'       => KnowledgeChunk::selectRaw('source_type, COUNT(*) as total')
                                  ->groupBy('source_type')->pluck('total', 'source_type'),
            'events_indexed' => KnowledgeChunk::distinct('event_id')->count('event_id'),
            'last_indexed'  => KnowledgeChunk::latest('updated_at')->first()?->updated_at,
        ];

        return response()->json(['data' => $stats]);
    }
}