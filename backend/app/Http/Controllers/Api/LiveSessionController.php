<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LiveSession;
use App\Models\Poll;
use App\Models\Question;
use Illuminate\Http\Request;

class LiveSessionController extends Controller
{
    // === SESSIONS ===

    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $sessions = LiveSession::where('event_id', $request->event_id)
            ->withCount(['polls', 'questions'])
            ->latest()
            ->get();

        return response()->json(['data' => $sessions]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id'        => 'required|exists:events,id',
            'title'           => 'required|string|max:255',
            'mode'            => 'required|in:poll,qna,both',
            'allow_anonymous' => 'boolean',
        ]);

        $session = LiveSession::create([
            ...$validated,
            'session_code' => LiveSession::generateCode(),
            'status'       => 'waiting',
        ]);

        return response()->json(['message' => 'Sesi dibuat', 'data' => $session], 201);
    }

    public function updateStatus(Request $request, LiveSession $liveSession)
    {
        $request->validate(['status' => 'required|in:waiting,active,ended']);
        $liveSession->update(['status' => $request->status]);

        return response()->json(['message' => 'Status diupdate', 'data' => $liveSession]);
    }

    public function destroy(LiveSession $liveSession)
    {
        $liveSession->delete();
        return response()->json(['message' => 'Sesi dihapus']);
    }

    // === POLLS (Admin manage) ===

    public function storePoll(Request $request, LiveSession $liveSession)
    {
        $validated = $request->validate([
            'question'        => 'required|string',
            'options'         => 'required|array|min:2',
            'multiple_choice' => 'boolean',
        ]);

        $poll = $liveSession->polls()->create($validated);

        return response()->json(['message' => 'Poll dibuat', 'data' => $poll], 201);
    }

    public function activatePoll(Request $request, Poll $poll)
    {
        // Nonaktifkan poll lain di sesi yang sama
        Poll::where('live_session_id', $poll->live_session_id)->update(['is_active' => false]);
        $poll->update(['is_active' => true]);

        return response()->json(['message' => 'Poll diaktifkan', 'data' => $poll]);
    }

    public function toggleResults(Poll $poll)
    {
        $poll->update(['show_results' => !$poll->show_results]);
        return response()->json(['message' => 'Hasil poll ' . ($poll->show_results ? 'ditampilkan' : 'disembunyikan')]);
    }

    public function destroyPoll(Poll $poll)
    {
        $poll->delete();
        return response()->json(['message' => 'Poll dihapus']);
    }

    public function pollResults(Poll $poll)
    {
        return response()->json([
            'data' => [
                'poll'         => $poll,
                'results'      => $poll->results,
                'total_votes'  => $poll->votes()->count(),
            ]
        ]);
    }

    // === Q&A (Admin manage) ===

    public function sessionDetail(LiveSession $liveSession)
    {
        $liveSession->load([
            'polls.votes',
            'questions' => fn($q) => $q->orderByDesc('is_highlighted')->orderByDesc('upvotes')->orderByDesc('created_at')
        ]);

        return response()->json(['data' => $liveSession]);
    }

    public function answerQuestion(Request $request, Question $question)
    {
        $request->validate(['answer' => 'required|string']);
        $question->update(['answer' => $request->answer, 'is_answered' => true]);
        return response()->json(['message' => 'Jawaban tersimpan', 'data' => $question]);
    }

    public function highlightQuestion(Question $question)
    {
        $question->update(['is_highlighted' => !$question->is_highlighted]);
        return response()->json(['message' => 'Pertanyaan di-highlight']);
    }

    public function destroyQuestion(Question $question)
    {
        $question->delete();
        return response()->json(['message' => 'Pertanyaan dihapus']);
    }

    // SSE — Stream update realtime ke admin
    public function stream(LiveSession $liveSession)
    {
        return response()->stream(function () use ($liveSession) {
            while (true) {
                if (connection_aborted()) break;

                $liveSession->refresh();
                $polls = $liveSession->polls()->with('votes')->get()->map(function ($poll) {
                    return [
                        'id'           => $poll->id,
                        'question'     => $poll->question,
                        'is_active'    => $poll->is_active,
                        'show_results' => $poll->show_results,
                        'results'      => $poll->results,
                        'total_votes'  => $poll->votes()->count(),
                    ];
                });

                $questions = $liveSession->questions()
                    ->orderByDesc('is_highlighted')
                    ->orderByDesc('upvotes')
                    ->latest()
                    ->get();

                $data = json_encode([
                    'status'    => $liveSession->status,
                    'polls'     => $polls,
                    'questions' => $questions,
                    'timestamp' => now()->toISOString(),
                ]);

                echo "data: {$data}\n\n";
                ob_flush();
                flush();

                sleep(3); // update setiap 3 detik
            }
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection'        => 'keep-alive',
        ]);
    }
}