<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Committee;
use App\Models\CommitteeTask;
use App\Models\PerformanceScore;
use Illuminate\Http\Request;
use App\Models\TaskTemplate;

class PerformanceController extends Controller
{
    // List tugas per panitia
    public function tasks(Request $request)
    {
        $request->validate(['committee_id' => 'required|exists:committees,id']);

        $tasks = CommitteeTask::where('committee_id', $request->committee_id)
            ->orderBy('deadline')
            ->get();

        return response()->json(['data' => $tasks]);
    }

    // Buat tugas baru
    public function storeTask(Request $request)
    {
        $validated = $request->validate([
            'committee_id' => 'required|exists:committees,id',
            'title'        => 'required|string|max:255',
            'description'  => 'nullable|string',
            'deadline'     => 'nullable|date',
        ]);

        $task = CommitteeTask::create($validated);

        return response()->json([
            'message' => 'Tugas berhasil dibuat',
            'data'    => $task
        ], 201);
    }

    // Update status tugas
    public function updateTask(Request $request, CommitteeTask $committeeTask)
    {
        $validated = $request->validate([
            'status'      => 'sometimes|in:pending,in_progress,completed,late',
            'rating'      => 'nullable|integer|min:1|max:5',
            'title'       => 'sometimes|string',
            'description' => 'nullable|string',
            'deadline'    => 'nullable|date',
        ]);

        if (isset($validated['status']) && $validated['status'] === 'completed') {
            $validated['completed_at'] = now();

            if ($committeeTask->deadline && now()->isAfter($committeeTask->deadline)) {
                $validated['status'] = 'late';
            }

            // Hitung poin yang didapat
            $template = $committeeTask->template;
            if ($template) {
                $basePoints = $template->points;
                // Kalau telat, poin dikurangi 30%
                $validated['points_earned'] = $validated['status'] === 'late'
                    ? (int) round($basePoints * 0.7)
                    : $basePoints;
            }
        }

        $committeeTask->update($validated);

        return response()->json([
            'message' => 'Tugas berhasil diupdate',
            'data'    => $committeeTask->load('template')
        ]);
    }

    public function deleteTask(CommitteeTask $committeeTask)
    {
        $committeeTask->delete();
        return response()->json(['message' => 'Tugas berhasil dihapus']);
    }

    // Hitung & generate performance score otomatis
    public function calculateScore(Request $request)
    {
        $request->validate([
            'committee_id' => 'required|exists:committees,id',
            'notes'         => 'nullable|string',
        ]);

        $committee = Committee::find($request->committee_id);
        $tasks     = $committee->committeeTasks()->where('status', 'completed')->orWhere('status', 'late')->get();

        // Total poin yang sudah dikumpulkan dari tugas selesai
        $totalPoints = $tasks->sum('points_earned');

        // Badge ditentukan dari total poin
        $badge = match (true) {
            $totalPoints >= 500 => 'Gold',
            $totalPoints >= 300  => 'Silver',
            $totalPoints >= 150  => 'Bronze',
            default              => 'Standard',
        };

        $score = PerformanceScore::updateOrCreate(
            ['committee_id' => $request->committee_id],
            [
                'total_score' => $totalPoints,
                'badge'       => $badge,
                'notes'       => $request->notes,
            ]
        );

        return response()->json([
            'message' => 'Score berhasil dihitung',
            'data'    => $score
        ]);
    }

    // Leaderboard / ranking per event
    public function leaderboard(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $committees = Committee::where('event_id', $request->event_id)
            ->with(['performanceScore', 'committeeTasks'])
            ->get()
            ->map(function ($c) {
                return [
                    'id'              => $c->id,
                    'name'            => $c->name,
                    'division'        => $c->division,
                    'position'        => $c->position,
                    'total_tasks'     => $c->committeeTasks->count(),
                    'completed_tasks' => $c->committeeTasks->where('status', 'completed')->count(),
                    'score'           => $c->performanceScore?->total_score ?? 0,
                    'badge'           => $c->performanceScore?->badge ?? 'Belum dinilai',
                ];
            })
            ->sortByDesc('score')
            ->values();

        return response()->json(['data' => $committees]);
    }

    // Get detail performance 1 panitia
    public function detail(Committee $committee)
    {
        $committee->load(['committeeTasks', 'performanceScore']);
        return response()->json(['data' => $committee]);
    }

    // Tambah tugas dari template
    public function storeFromTemplate(Request $request)
    {
        $validated = $request->validate([
            'committee_id'     => 'required|exists:committees,id',
            'task_template_id' => 'required|exists:task_templates,id',
            'deadline'         => 'nullable|date',
        ]);

        $template = TaskTemplate::find($validated['task_template_id']);

        $task = CommitteeTask::create([
            'committee_id'     => $validated['committee_id'],
            'task_template_id' => $template->id,
            'title'            => $template->title,
            'description'      => $template->description,
            'deadline'         => $validated['deadline'] ?? null,
            'status'           => 'pending',
        ]);

        return response()->json([
            'message' => 'Tugas berhasil ditambahkan dari template',
            'data'    => $task->load('template')
        ], 201);
    }
}