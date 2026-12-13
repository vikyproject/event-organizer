<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LiveSession;
use App\Models\PollVote;
use App\Models\Question;
use Illuminate\Http\Request;

class LivePublicController extends Controller
{
    // Join session via kode
    public function join(Request $request)
    {
        $request->validate(['code' => 'required|string']);

        $session = LiveSession::where('session_code', strtoupper($request->code))
            ->where('status', '!=', 'ended')
            ->with(['polls' => fn($q) => $q->where('is_active', true)])
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'Kode sesi tidak valid atau sesi sudah berakhir'
            ], 404);
        }

        return response()->json(['success' => true, 'data' => $session]);
    }

    // Vote di poll
    public function vote(Request $request, int $pollId)
    {
        $poll = \App\Models\Poll::findOrFail($pollId);

        if (!$poll->is_active) {
            return response()->json(['success' => false, 'message' => 'Poll tidak aktif'], 422);
        }

        $request->validate([
            'selected_options' => 'required|array',
            'voter_name'       => 'nullable|string|max:100',
            'voter_identifier' => 'required|string',
        ]);

        // Cek sudah vote belum
        $exists = PollVote::where('poll_id', $pollId)
            ->where('voter_identifier', $request->voter_identifier)
            ->exists();

        if ($exists) {
            return response()->json(['success' => false, 'message' => 'Kamu sudah voting di poll ini'], 422);
        }

        // Validasi opsi yang dipilih
        $maxOptions = count($poll->options) - 1;
        foreach ($request->selected_options as $opt) {
            if ($opt < 0 || $opt > $maxOptions) {
                return response()->json(['success' => false, 'message' => 'Opsi tidak valid'], 422);
            }
        }

        PollVote::create([
            'poll_id'          => $pollId,
            'voter_name'       => $request->voter_name,
            'voter_identifier' => $request->voter_identifier,
            'selected_options' => $request->selected_options,
        ]);

        $results = $poll->show_results ? $poll->results : null;

        return response()->json([
            'success' => true,
            'message' => 'Vote berhasil!',
            'results' => $results,
        ]);
    }

    // Kirim pertanyaan
    public function askQuestion(Request $request, LiveSession $liveSession)
    {
        if ($liveSession->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'Sesi tidak aktif'], 422);
        }

        $request->validate([
            'content'    => 'required|string|max:500',
            'asker_name' => 'nullable|string|max:100',
        ]);

        $question = $liveSession->questions()->create([
            'content'    => $request->content,
            'asker_name' => $request->asker_name ?? ($liveSession->allow_anonymous ? 'Anonim' : null),
        ]);

        return response()->json(['success' => true, 'message' => 'Pertanyaan terkirim!', 'data' => $question]);
    }

    // Upvote pertanyaan
    public function upvoteQuestion(Request $request, Question $question)
    {
        $request->validate(['voter_identifier' => 'required|string']);

        $upvotedBy = $question->upvoted_by ?? [];

        if (in_array($request->voter_identifier, $upvotedBy)) {
            return response()->json(['success' => false, 'message' => 'Sudah diupvote'], 422);
        }

        $upvotedBy[] = $request->voter_identifier;
        $question->update([
            'upvotes'    => $question->upvotes + 1,
            'upvoted_by' => $upvotedBy,
        ]);

        return response()->json(['success' => true, 'upvotes' => $question->upvotes]);
    }

    // SSE stream untuk peserta
    public function participantStream(LiveSession $liveSession)
    {
        return response()->stream(function () use ($liveSession) {
            while (true) {
                if (connection_aborted()) break;

                $liveSession->refresh();

                $activePoll = $liveSession->polls()
                    ->where('is_active', true)
                    ->with('votes')
                    ->first();

                $data = json_encode([
                    'status'      => $liveSession->status,
                    'active_poll' => $activePoll ? [
                        'id'             => $activePoll->id,
                        'question'       => $activePoll->question,
                        'options'        => $activePoll->options,
                        'multiple_choice'=> $activePoll->multiple_choice,
                        'show_results'   => $activePoll->show_results,
                        'results'        => $activePoll->show_results ? $activePoll->results : null,
                        'total_votes'    => $activePoll->votes()->count(),
                    ] : null,
                    'questions' => $liveSession->questions()
                        ->where('is_highlighted', true)
                        ->orWhere('is_answered', true)
                        ->orderByDesc('upvotes')
                        ->take(5)
                        ->get(['id','content','asker_name','answer','is_answered','is_highlighted','upvotes']),
                    'timestamp' => now()->toISOString(),
                ]);

                echo "data: {$data}\n\n";

                if (ob_get_length() !== false) {
                    @ob_flush();
                }
                flush();

                sleep(3);
            }
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection'        => 'keep-alive',
        ]);
    }
}