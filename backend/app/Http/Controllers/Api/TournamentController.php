<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tournament;
use App\Models\Team;
use App\Models\TournamentMatch;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use App\Imports\TeamImport;
use Maatwebsite\Excel\Facades\Excel;

class TournamentController extends Controller
{
    protected GeminiService $gemini;

    public function __construct(GeminiService $gemini)
    {
        $this->gemini = $gemini;
    }

    // List tournament per event
    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $tournaments = Tournament::where('event_id', $request->event_id)
            ->withCount('teams')
            ->with('matches')
            ->get();

        return response()->json(['data' => $tournaments]);
    }

    // Buat tournament
    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id'    => 'required|exists:events,id',
            'name'        => 'required|string|max:255',
            'game'        => 'required|string|max:100',
            'format'      => 'required|in:single_elimination,double_elimination,round_robin',
            'max_teams'   => 'required|integer|min:2',
            'team_size'   => 'required|integer|min:1',
            'prize_pool'  => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $tournament = Tournament::create($validated);

        return response()->json([
            'message' => 'Tournament berhasil dibuat',
            'data'    => $tournament
        ], 201);
    }

    // Update tournament
    public function update(Request $request, Tournament $tournament)
    {
        $validated = $request->validate([
            'name'       => 'sometimes|string',
            'max_teams'  => 'sometimes|integer|min:2', // ← tambahkan ini
            'status'     => 'sometimes|in:registration,ongoing,completed',
            'rules'      => 'nullable|string',
            'prize_pool' => 'nullable|numeric',
        ]);

        $tournament->update($validated);

        return response()->json([
            'message' => 'Tournament berhasil diupdate',
            'data'    => $tournament
        ]);
    }

    // Hapus tournament
    public function destroy(Tournament $tournament)
    {
        $tournament->delete();
        return response()->json(['message' => 'Tournament berhasil dihapus']);
    }

    // Daftarkan tim
    public function registerTeam(Request $request, Tournament $tournament)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'contact_person' => 'required|string',
            'contact_phone' => 'nullable|string',
        ]);

        // Cek kapasitas
        if ($tournament->teams()->count() >= $tournament->max_teams) {
            return response()->json([
                'message' => 'Kuota tim sudah penuh'
            ], 422);
        }

        $team = $tournament->teams()->create([
            ...$validated,
            'seed' => $tournament->teams()->count() + 1,
        ]);

        return response()->json([
            'message' => 'Tim berhasil didaftarkan',
            'data'    => $team
        ], 201);
    }

    // Download template Excel untuk import tim
    public function importTeams(Request $request, Tournament $tournament)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:2048',
        ]);

        $import = new TeamImport($tournament->id, $tournament->max_teams);
        Excel::import($import, $request->file('file'));

        return response()->json([
            'message'  => 'Import tim selesai',
            'imported' => count($import->getImported()),
            'skipped'  => count($import->getSkipped()),
            'details'  => [
                'imported_teams' => $import->getImported(),
                'skipped_teams'  => $import->getSkipped(),
            ]
        ]);
    }

    public function downloadTeamTemplate()
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template_tim.csv"',
        ];

        $rows = [
            ['nama_tim', 'contact_person', 'no_hp'],
            ['Team Alpha', 'Budi Santoso', '081234567890'],
            ['Team Beta',  'Andi Wijaya',  '089876543210'],
            ['Team Gamma', 'Reza Pratama', '082345678901'],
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

    // Generate bracket otomatis
    public function generateBracket(Tournament $tournament)
    {
        // Pastikan hanya ambil tim dari tournament ini
        $teams = $tournament->teams()
            ->whereIn('status', ['registered', 'confirmed'])
            ->get()
            ->shuffle();

        if ($teams->count() < 2) {
            return response()->json([
                'message' => 'Minimal 2 tim untuk generate bracket'
            ], 422);
        }

        // Hapus matches lama milik tournament ini saja
        TournamentMatch::where('tournament_id', $tournament->id)->delete();

        if ($tournament->format === 'single_elimination') {
            $this->generateSingleElimination($tournament, $teams);
        } elseif ($tournament->format === 'round_robin') {
            $this->generateRoundRobin($tournament, $teams);
        }

        $tournament->update(['status' => 'ongoing']);

        return response()->json([
            'message' => 'Bracket berhasil di-generate',
            'data'    => $tournament->matches()
                ->with(['teamA', 'teamB'])
                ->orderBy('round')
                ->orderBy('match_number')
                ->get()
        ]);
    }

    private function generateSingleElimination(Tournament $tournament, $teams)
    {
        $teamList  = $teams->values();
        $teamCount = $teamList->count();

        // Round 1 — pasangkan semua tim
        $matchNum = 1;
        $round1Matches = [];

        for ($i = 0; $i < $teamCount - 1; $i += 2) {
            $match = TournamentMatch::create([
                'tournament_id' => $tournament->id,
                'team_a_id'     => $teamList[$i]->id,
                'team_b_id'     => isset($teamList[$i + 1]) ? $teamList[$i + 1]->id : null,
                'round'         => 1,
                'match_number'  => $matchNum++,
                'status'        => 'pending',
            ]);

            // Kalau hanya 1 tim (bye), langsung menang otomatis
            if (!isset($teamList[$i + 1])) {
                $match->update([
                    'winner_id' => $teamList[$i]->id,
                    'status'    => 'completed',
                ]);
            }

            $round1Matches[] = $match;
        }

        // Generate semua babak selanjutnya sebagai placeholder (TBD)
        $totalRounds  = (int) ceil(log($teamCount, 2));
        $matchesInRound = (int) ceil($teamCount / 2);

        for ($round = 2; $round <= $totalRounds; $round++) {
            $matchesInRound = (int) ceil($matchesInRound / 2);
            for ($m = 1; $m <= $matchesInRound; $m++) {
                TournamentMatch::create([
                    'tournament_id' => $tournament->id,
                    'team_a_id'     => null, // TBD
                    'team_b_id'     => null, // TBD
                    'round'         => $round,
                    'match_number'  => $m,
                    'status'        => 'pending',
                ]);
            }
        }
    }

    private function generateRoundRobin(Tournament $tournament, $teams)
    {
        $teamList = $teams->values();
        $matches  = [];
        $round    = 1;
        $matchNum = 1;

        for ($i = 0; $i < $teamList->count(); $i++) {
            for ($j = $i + 1; $j < $teamList->count(); $j++) {
                TournamentMatch::create([
                    'tournament_id' => $tournament->id,
                    'team_a_id'     => $teamList[$i]->id,
                    'team_b_id'     => $teamList[$j]->id,
                    'round'         => $round,
                    'match_number'  => $matchNum++,
                    'status'        => 'pending',
                ]);
            }
            $round++;
        }

        return $matches;
    }

    // Input hasil pertandingan
    public function updateMatch(Request $request, TournamentMatch $match)
    {
        $validated = $request->validate([
            'score_a'      => 'required|integer|min:0',
            'score_b'      => 'required|integer|min:0',
            'winner_id'    => 'required|integer|exists:teams,id',
            'scheduled_at' => 'nullable|date',
            'notes'        => 'nullable|string',
        ]);

        $match->update([
            ...$validated,
            'status' => 'completed',
        ]);

        $this->advanceWinner($match);

        return response()->json([
            'message' => 'Hasil pertandingan berhasil disimpan',
            'data'    => $match->load(['teamA', 'teamB', 'winner'])
        ]);
    }

    private function advanceWinner(TournamentMatch $match)
    {
        $nextRound    = $match->round + 1;
        $nextMatchNum = (int) ceil($match->match_number / 2);

        $nextMatch = TournamentMatch::where('tournament_id', $match->tournament_id)
            ->where('round', $nextRound)
            ->where('match_number', $nextMatchNum)
            ->first();

        if (!$nextMatch) return; // Sudah final, stop

        if ($match->match_number % 2 === 1) {
            $nextMatch->update(['team_a_id' => $match->winner_id]);
        } else {
            $nextMatch->update(['team_b_id' => $match->winner_id]);
        }
    }

    // Get bracket & matches
    public function getBracket(Tournament $tournament)
    {
        $matches = TournamentMatch::where('tournament_id', $tournament->id)
            ->with(['teamA', 'teamB', 'winner'])
            ->orderBy('round')
            ->orderBy('match_number')
            ->get()
            ->groupBy('round');

        return response()->json([
            'data' => [
                'tournament' => $tournament->load('teams'),
                'bracket'    => $matches,
            ]
        ]);
    }

    // AI Rulebook Generator
    public function generateRulebook(Request $request, Tournament $tournament)
    {
        $prompt = "
Buatlah rulebook turnamen esport yang lengkap dan profesional dalam Bahasa Indonesia:

- Nama Turnamen: {$tournament->name}
- Game: {$tournament->game}
- Format: {$tournament->format}
- Jumlah Tim: {$tournament->max_teams}
- Ukuran Tim: {$tournament->team_size} pemain

Format dalam markdown:

# RULEBOOK {$tournament->name}

## 1. KETENTUAN UMUM
## 2. PERSYARATAN PESERTA
## 3. FORMAT PERTANDINGAN
## 4. PERATURAN TEKNIS
## 5. LARANGAN & SANKSI
## 6. SISTEM POIN & HADIAH
## 7. JADWAL & PROSEDUR CHECK-IN
## 8. KONTAK PANITIA

Buat rulebook yang detail, fair, dan sesuai standar turnamen esport profesional.
";

        try {
            $result = $this->gemini->generate($prompt);

            // Simpan rules ke tournament
            $tournament->update(['rules' => $result]);

            return response()->json(['success' => true, 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}