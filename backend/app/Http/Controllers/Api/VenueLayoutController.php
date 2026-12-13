<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VenueLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VenueLayoutController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $layouts = VenueLayout::where('event_id', $request->event_id)->latest()->get();

        return response()->json(['data' => $layouts]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id' => 'required|exists:events,id',
            'title'    => 'required|string|max:255',
            'file'     => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
        ]);

        $file      = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        $fileType  = $extension === 'pdf' ? 'pdf' : 'image';

        $fileName = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $extension;
        $path     = $file->storeAs('venue-layouts', $fileName, 'public');

        $layout = VenueLayout::create([
            'event_id'          => $validated['event_id'],
            'title'             => $validated['title'],
            'file_path'         => $path,
            'file_type'         => $fileType,
            'original_filename' => $file->getClientOriginalName(),
        ]);

        return response()->json([
            'message' => 'Layout venue berhasil diupload',
            'data'    => $layout
        ], 201);
    }

    public function update(Request $request, VenueLayout $venueLayout)
    {
        $validated = $request->validate([
            'title'        => 'sometimes|string|max:255',
            'is_published' => 'sometimes|boolean',
        ]);

        $venueLayout->update($validated);

        return response()->json(['message' => 'Layout diupdate', 'data' => $venueLayout]);
    }

    public function destroy(VenueLayout $venueLayout)
    {
        \Illuminate\Support\Facades\Storage::disk('public')->delete($venueLayout->file_path);
        $venueLayout->delete();

        return response()->json(['message' => 'Layout dihapus']);
    }
}