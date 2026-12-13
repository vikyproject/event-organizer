<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index()
    {
        $events = Event::with('organization')
            ->latest()
            ->get();

        return response()->json([
            'data' => $events
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'name'            => 'required|string|max:255',
            'theme'           => 'nullable|string|max:255',
            'description'     => 'nullable|string',
            'category'        => 'required|in:festival,seminar,workshop,turnamen,konser,lainnya',
            'location'        => 'required|string|max:255',
            'start_date'      => 'required|date',
            'end_date'        => 'required|date|after_or_equal:start_date',
            'quota'           => 'nullable|integer|min:0',
            'target_participants' => 'nullable|string',
            'status'          => 'nullable|in:draft,published,ongoing,completed,cancelled',
        ]);

        $event = Event::create($validated);

        return response()->json([
            'message' => 'Event berhasil dibuat',
            'data'    => $event->load('organization')
        ], 201);
    }

    public function show(Event $event)
    {
        return response()->json([
            'data' => $event->load('organization')
        ]);
    }

    public function update(Request $request, Event $event)
    {
        $validated = $request->validate([
            'name'            => 'sometimes|string|max:255',
            'theme'           => 'nullable|string|max:255',
            'description'     => 'nullable|string',
            'category'        => 'sometimes|in:festival,seminar,workshop,turnamen,konser,lainnya',
            'location'        => 'sometimes|string|max:255',
            'start_date'      => 'sometimes|date',
            'end_date'        => 'sometimes|date|after_or_equal:start_date',
            'quota'           => 'nullable|integer|min:0',
            'target_participants' => 'nullable|string',
            'status'          => 'nullable|in:draft,published,ongoing,completed,cancelled',
        ]);

        $event->update($validated);

        return response()->json([
            'message' => 'Event berhasil diupdate',
            'data'    => $event->load('organization')
        ]);
    }

    public function destroy(Event $event)
    {
        $event->delete();

        return response()->json([
            'message' => 'Event berhasil dihapus'
        ]);
    }
}