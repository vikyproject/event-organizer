<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TaskTemplate;
use Illuminate\Http\Request;

class TaskTemplateController extends Controller
{
    public function index(Request $request)
    {
        $templates = TaskTemplate::when($request->category, function ($q) use ($request) {
                $q->where('category', $request->category);
            })
            ->when($request->search, function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            })
            ->orderBy('category')
            ->orderBy('points')
            ->get();

        return response()->json(['data' => $templates]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'category'    => 'required|string|max:100',
            'difficulty'  => 'required|in:mudah,sedang,sulit,sangat_sulit',
            'points'      => 'required|integer|min:1|max:100',
        ]);

        $template = TaskTemplate::create($validated);

        return response()->json([
            'message' => 'Template tugas berhasil dibuat',
            'data'    => $template
        ], 201);
    }

    public function update(Request $request, TaskTemplate $taskTemplate)
    {
        $validated = $request->validate([
            'title'       => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'category'    => 'sometimes|string|max:100',
            'difficulty'  => 'sometimes|in:mudah,sedang,sulit,sangat_sulit',
            'points'      => 'sometimes|integer|min:1|max:100',
            'is_active'   => 'sometimes|boolean',
        ]);

        $taskTemplate->update($validated);

        return response()->json([
            'message' => 'Template tugas berhasil diupdate',
            'data'    => $taskTemplate
        ]);
    }

    public function destroy(TaskTemplate $taskTemplate)
    {
        $taskTemplate->delete();
        return response()->json(['message' => 'Template tugas berhasil dihapus']);
    }

    // Get daftar kategori unik (untuk filter)
    public function categories()
    {
        $categories = TaskTemplate::distinct()->pluck('category');
        return response()->json(['data' => $categories]);
    }
}