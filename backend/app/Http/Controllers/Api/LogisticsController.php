<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LogisticsItem;
use Illuminate\Http\Request;

class LogisticsController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $items = LogisticsItem::where('event_id', $request->event_id)
            ->with('vendor:id,name')
            ->latest()
            ->get()
            ->map(function ($item) {
                // Auto-detect overdue
                if ($item->status !== 'returned' && $item->return_due_date && $item->return_due_date->isPast()) {
                    $item->status = 'overdue';
                }
                return $item;
            });

        return response()->json(['data' => $items]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id'        => 'required|exists:events,id',
            'vendor_id'       => 'nullable|exists:vendors,id',
            'item_name'       => 'required|string|max:255',
            'source'          => 'required|in:rental,borrowed,owned,purchased',
            'quantity'        => 'required|integer|min:1',
            'rental_cost'     => 'nullable|numeric|min:0',
            'pickup_date'     => 'nullable|date',
            'return_due_date' => 'nullable|date',
            'condition_out'   => 'nullable|in:baik,rusak_ringan,rusak_berat',
            'notes'           => 'nullable|string',
        ]);

        $validated['status'] = 'planned';

        $item = LogisticsItem::create($validated);

        return response()->json(['message' => 'Item logistik ditambahkan', 'data' => $item], 201);
    }

    public function update(Request $request, LogisticsItem $logisticsItem)
    {
        $validated = $request->validate([
            'item_name'        => 'sometimes|string|max:255',
            'quantity'         => 'sometimes|integer|min:1',
            'rental_cost'      => 'nullable|numeric|min:0',
            'pickup_date'      => 'nullable|date',
            'return_due_date'  => 'nullable|date',
            'status'           => 'sometimes|in:planned,picked_up,in_use,returned,overdue',
            'condition_out'    => 'nullable|in:baik,rusak_ringan,rusak_berat',
            'condition_return' => 'nullable|in:baik,rusak_ringan,rusak_berat',
            'notes'            => 'nullable|string',
        ]);

        // Kalau status diubah jadi returned, set tanggal kembali
        if (isset($validated['status']) && $validated['status'] === 'returned') {
            $validated['returned_at'] = now();
        }

        $logisticsItem->update($validated);

        return response()->json(['message' => 'Item diupdate', 'data' => $logisticsItem]);
    }

    public function destroy(LogisticsItem $logisticsItem)
    {
        $logisticsItem->delete();
        return response()->json(['message' => 'Item dihapus']);
    }

    // Daftar item yang overdue / mendekati deadline (untuk dashboard/reminder)
    public function alerts(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $items = LogisticsItem::where('event_id', $request->event_id)
            ->whereNotIn('status', ['returned'])
            ->whereNotNull('return_due_date')
            ->get()
            ->filter(function ($item) {
                $daysLeft = now()->diffInDays($item->return_due_date, false);
                return $daysLeft <= 3; // overdue atau mendekati 3 hari
            })
            ->map(function ($item) {
                $item->days_left = now()->diffInDays($item->return_due_date, false);
                return $item;
            })
            ->values();

        return response()->json(['data' => $items]);
    }
}