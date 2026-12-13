<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VenueMap;
use App\Models\VenueElement;
use Illuminate\Http\Request;

class VenueMapController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $maps = VenueMap::where('event_id', $request->event_id)
            ->withCount('elements')
            ->latest()
            ->get();

        return response()->json(['data' => $maps]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id'      => 'required|exists:events,id',
            'name'          => 'required|string|max:255',
            'template'      => 'required|in:blank,theater,banquet,classroom,u_shape',
            'canvas_width'  => 'nullable|integer|min:400|max:3000',
            'canvas_height' => 'nullable|integer|min:300|max:3000',
            'rows'          => 'nullable|integer|min:1|max:30',   // dipakai untuk generate template
            'cols'          => 'nullable|integer|min:1|max:30',
        ]);

        $map = VenueMap::create([
            'event_id'      => $validated['event_id'],
            'name'          => $validated['name'],
            'template'      => $validated['template'],
            'canvas_width'  => $validated['canvas_width'] ?? 1000,
            'canvas_height' => $validated['canvas_height'] ?? 700,
        ]);

        // Generate elemen otomatis kalau bukan blank
        if ($validated['template'] !== 'blank') {
            $this->generateFromTemplate($map, $validated['template'], $validated['rows'] ?? 5, $validated['cols'] ?? 8);
        }

        return response()->json([
            'message' => 'Venue map berhasil dibuat',
            'data'    => $map->load('elements')
        ], 201);
    }


    private function generateFromTemplate(VenueMap $map, string $template, int $rows, int $cols): void
    {
        $chairSize = 36;
        $gap       = 12;
        $startX    = 60;
        $startY    = 150;

        switch ($template) {
            case 'theater':
                // Baris kursi lurus menghadap stage
                VenueElement::create([
                    'venue_map_id' => $map->id, 'type' => 'stage', 'label' => 'STAGE',
                    'pos_x' => $startX, 'pos_y' => 30, 'width' => $cols * ($chairSize + $gap), 'height' => 80,
                    'color' => '#6366f1',
                ]);

                for ($r = 0; $r < $rows; $r++) {
                    for ($c = 0; $c < $cols; $c++) {
                        VenueElement::create([
                            'venue_map_id' => $map->id, 'type' => 'chair',
                            'label' => chr(65 + $r) . ($c + 1),
                            'pos_x' => $startX + $c * ($chairSize + $gap),
                            'pos_y' => $startY + $r * ($chairSize + $gap),
                            'width' => $chairSize, 'height' => $chairSize,
                        ]);
                    }
                }
                break;

            case 'classroom':
                // Meja + 2 kursi per meja, berbaris
                VenueElement::create([
                    'venue_map_id' => $map->id, 'type' => 'stage', 'label' => 'PEMATERI',
                    'pos_x' => $startX, 'pos_y' => 30, 'width' => 200, 'height' => 60, 'color' => '#6366f1',
                ]);

                $tableWidth = 90;
                for ($r = 0; $r < $rows; $r++) {
                    for ($c = 0; $c < $cols; $c++) {
                        $x = $startX + $c * ($tableWidth + $gap);
                        $y = $startY + $r * ($chairSize * 2 + 30);
                        VenueElement::create([
                            'venue_map_id' => $map->id, 'type' => 'table',
                            'label' => "Meja " . chr(65 + $r) . ($c + 1),
                            'pos_x' => $x, 'pos_y' => $y, 'width' => $tableWidth, 'height' => $chairSize,
                        ]);
                        VenueElement::create([
                            'venue_map_id' => $map->id, 'type' => 'chair', 'label' => '',
                            'pos_x' => $x, 'pos_y' => $y + $chairSize + 8, 'width' => $chairSize, 'height' => $chairSize,
                        ]);
                        VenueElement::create([
                            'venue_map_id' => $map->id, 'type' => 'chair', 'label' => '',
                            'pos_x' => $x + $chairSize + 4, 'pos_y' => $y + $chairSize + 8, 'width' => $chairSize, 'height' => $chairSize,
                        ]);
                    }
                }
                break;

            case 'banquet':
                // Meja bundar dengan kursi mengelilingi (disimulasikan dengan meja kotak + kursi sekitar)
                $perTable = 8;
                $tableSize = 100;
                $tablesPerRow = $cols;

                for ($i = 0; $i < $rows * $cols; $i++) {
                    $row = intdiv($i, $tablesPerRow);
                    $col = $i % $tablesPerRow;
                    $cx  = $startX + $col * ($tableSize + 60) + $tableSize / 2;
                    $cy  = $startY + $row * ($tableSize + 60) + $tableSize / 2;

                    VenueElement::create([
                        'venue_map_id' => $map->id, 'type' => 'table',
                        'label' => 'Meja ' . ($i + 1),
                        'pos_x' => (int)($cx - $tableSize/2), 'pos_y' => (int)($cy - $tableSize/2),
                        'width' => $tableSize, 'height' => $tableSize,
                    ]);

                    for ($s = 0; $s < $perTable; $s++) {
                        $angle = (2 * M_PI / $perTable) * $s;
                        $radius = $tableSize / 2 + 28;
                        $chairX = $cx + cos($angle) * $radius - $chairSize / 2;
                        $chairY = $cy + sin($angle) * $radius - $chairSize / 2;

                        VenueElement::create([
                            'venue_map_id' => $map->id, 'type' => 'chair', 'label' => '',
                            'pos_x' => (int) $chairX, 'pos_y' => (int) $chairY,
                            'width' => $chairSize, 'height' => $chairSize,
                        ]);
                    }
                }
                break;

            case 'u_shape':
                // Meja berbentuk U
                $tableSize = 80;
                $totalSide = $rows;

                // Bagian bawah (horizontal)
                for ($c = 0; $c < $cols; $c++) {
                    VenueElement::create([
                        'venue_map_id' => $map->id, 'type' => 'table', 'label' => 'M' . ($c + 1),
                        'pos_x' => $startX + $c * ($tableSize + $gap), 'pos_y' => $startY + $totalSide * ($tableSize + $gap),
                        'width' => $tableSize, 'height' => $chairSize,
                    ]);
                }
                // Sisi kiri (vertikal)
                for ($r = 0; $r < $totalSide; $r++) {
                    VenueElement::create([
                        'venue_map_id' => $map->id, 'type' => 'table', 'label' => 'L' . ($r + 1),
                        'pos_x' => $startX, 'pos_y' => $startY + $r * ($tableSize + $gap),
                        'width' => $chairSize, 'height' => $tableSize,
                    ]);
                }
                // Sisi kanan (vertikal)
                for ($r = 0; $r < $totalSide; $r++) {
                    VenueElement::create([
                        'venue_map_id' => $map->id, 'type' => 'table', 'label' => 'R' . ($r + 1),
                        'pos_x' => $startX + ($cols - 1) * ($tableSize + $gap),
                        'pos_y' => $startY + $r * ($tableSize + $gap),
                        'width' => $chairSize, 'height' => $tableSize,
                    ]);
                }
                break;
        }
    }

    public function update(Request $request, VenueMap $venueMap)
    {
        $validated = $request->validate([
            'name'          => 'sometimes|string|max:255',
            'is_published'  => 'sometimes|boolean',
            'canvas_width'  => 'sometimes|integer',
            'canvas_height' => 'sometimes|integer',
        ]);

        $venueMap->update($validated);

        return response()->json(['message' => 'Venue map diupdate', 'data' => $venueMap]);
    }

    public function destroy(VenueMap $venueMap)
    {
        $venueMap->delete();
        return response()->json(['message' => 'Venue map dihapus']);
    }

    public function show(VenueMap $venueMap)
    {
        $venueMap->load(['elements.participant:id,name', 'elements.team:id,name']);
        return response()->json(['data' => $venueMap]);
    }

    // === ELEMENTS ===

    public function addElement(Request $request, VenueMap $venueMap)
    {
        $validated = $request->validate([
            'type'   => 'required|in:chair,table,booth,stage,entrance,exit,wall,label',
            'label'  => 'nullable|string|max:50',
            'pos_x'  => 'required|integer',
            'pos_y'  => 'required|integer',
            'width'  => 'nullable|integer|min:10',
            'height' => 'nullable|integer|min:10',
            'color'  => 'nullable|string',
        ]);

        $element = $venueMap->elements()->create($validated);

        return response()->json(['message' => 'Elemen ditambahkan', 'data' => $element], 201);
    }

    public function updateElement(Request $request, VenueElement $element)
    {
        $validated = $request->validate([
            'label'          => 'nullable|string|max:50',
            'pos_x'          => 'sometimes|integer',
            'pos_y'          => 'sometimes|integer',
            'width'          => 'sometimes|integer|min:10',
            'height'         => 'sometimes|integer|min:10',
            'rotation'       => 'sometimes|integer',
            'color'          => 'nullable|string',
            'participant_id' => 'nullable|exists:participants,id',
            'team_id'        => 'nullable|exists:teams,id',
        ]);

        $element->update($validated);

        return response()->json(['message' => 'Elemen diupdate', 'data' => $element->load(['participant:id,name', 'team:id,name'])]);
    }

    // Bulk update posisi (dipanggil saat drag & drop selesai, banyak elemen sekaligus)
    public function bulkUpdatePositions(Request $request)
    {
        $request->validate([
            'elements'         => 'required|array',
            'elements.*.id'    => 'required|exists:venue_elements,id',
            'elements.*.pos_x' => 'required|integer',
            'elements.*.pos_y' => 'required|integer',
        ]);

        foreach ($request->elements as $el) {
            VenueElement::where('id', $el['id'])->update([
                'pos_x' => $el['pos_x'],
                'pos_y' => $el['pos_y'],
            ]);
        }

        return response()->json(['message' => 'Posisi berhasil disimpan']);
    }

    public function deleteElement(VenueElement $element)
    {
        $element->delete();
        return response()->json(['message' => 'Elemen dihapus']);
    }

    // Assign peserta/tim ke elemen
    public function assign(Request $request, VenueElement $element)
    {
        $validated = $request->validate([
            'participant_id' => 'nullable|exists:participants,id',
            'team_id'        => 'nullable|exists:teams,id',
        ]);

        $element->update($validated);

        return response()->json([
            'message' => 'Berhasil di-assign',
            'data'    => $element->load(['participant:id,name', 'team:id,name'])
        ]);
    }
    public function uploadBackground(Request $request, VenueMap $venueMap)
    {
        $request->validate([
            'background' => 'required|file|image|max:5120', // max 5MB
        ]);

        // Hapus background lama kalau ada
        if ($venueMap->background_image) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($venueMap->background_image);
        }

        $file     = $request->file('background');
        $fileName = 'venue_bg_' . $venueMap->id . '_' . time() . '.' . $file->getClientOriginalExtension();
        $path     = $file->storeAs('venue-backgrounds', $fileName, 'public');

        $venueMap->update(['background_image' => $path]);

        return response()->json([
            'message' => 'Background berhasil diupload',
            'data'    => $venueMap
        ]);
    }

    public function removeBackground(VenueMap $venueMap)
    {
        if ($venueMap->background_image) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($venueMap->background_image);
            $venueMap->update(['background_image' => null]);
        }

        return response()->json(['message' => 'Background dihapus']);
    }
}