<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ScheduleItem;
use App\Models\Event;
use App\Models\CommitteeTask;
use App\Models\VendorContract;
use App\Models\LogisticsItem;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    // === MANUAL SCHEDULE ITEMS ===

    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $items = ScheduleItem::where('event_id', $request->event_id)
            ->orderBy('start_at')
            ->get();

        return response()->json(['data' => $items]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id'    => 'required|exists:events,id',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'type'        => 'required|in:session,meeting,milestone,custom',
            'start_at'    => 'required|date',
            'end_at'      => 'nullable|date|after_or_equal:start_at',
            'location'    => 'nullable|string',
            'pic'         => 'nullable|string',
            'color'       => 'nullable|string',
            'all_day'     => 'boolean',
        ]);

        $item = ScheduleItem::create($validated);

        return response()->json(['message' => 'Jadwal ditambahkan', 'data' => $item], 201);
    }

    public function update(Request $request, ScheduleItem $scheduleItem)
    {
        $validated = $request->validate([
            'title'       => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'type'        => 'sometimes|in:session,meeting,milestone,custom',
            'start_at'    => 'sometimes|date',
            'end_at'      => 'nullable|date',
            'location'    => 'nullable|string',
            'pic'         => 'nullable|string',
            'color'       => 'nullable|string',
            'all_day'     => 'boolean',
        ]);

        $scheduleItem->update($validated);

        return response()->json(['message' => 'Jadwal diupdate', 'data' => $scheduleItem]);
    }

    public function destroy(ScheduleItem $scheduleItem)
    {
        $scheduleItem->delete();
        return response()->json(['message' => 'Jadwal dihapus']);
    }

    // === KALENDER GABUNGAN — lintas semua sumber data ===

    public function calendar(Request $request)
    {
        $request->validate([
            'month'    => 'required|integer|min:1|max:12',
            'year'     => 'required|integer|min:2020',
            'event_id' => 'nullable|exists:events,id', // filter opsional, kalau kosong = semua event
        ]);

        $startOfMonth = \Carbon\Carbon::create($request->year, $request->month, 1)->startOfMonth();
        $endOfMonth   = $startOfMonth->copy()->endOfMonth();

        $events = collect();

        // 1. Manual Schedule Items
        $scheduleQuery = ScheduleItem::whereBetween('start_at', [$startOfMonth, $endOfMonth]);
        if ($request->event_id) $scheduleQuery->where('event_id', $request->event_id);

        foreach ($scheduleQuery->with('event:id,name')->get() as $item) {
            $events->push([
                'id'          => 'schedule-' . $item->id,
                'source'      => 'schedule',
                'title'       => $item->title,
                'type'        => $item->type,
                'date'        => $item->start_at->format('Y-m-d'),
                'time'        => $item->all_day ? null : $item->start_at->format('H:i'),
                'event_name'  => $item->event->name ?? null,
                'event_id'    => $item->event_id,
                'color'       => $item->color ?? '#6366f1',
                'icon'        => match($item->type) {
                    'session' => '🎤', 'meeting' => '👥', 'milestone' => '🎯', default => '📌'
                },
                'meta'        => ['location' => $item->location, 'pic' => $item->pic],
            ]);
        }

        // 2. Tanggal Mulai/Selesai Event
        $eventQuery = Event::where(function ($q) use ($startOfMonth, $endOfMonth) {
            $q->whereBetween('start_date', [$startOfMonth, $endOfMonth])
              ->orWhereBetween('end_date', [$startOfMonth, $endOfMonth]);
        });
        if ($request->event_id) $eventQuery->where('id', $request->event_id);

        foreach ($eventQuery->get() as $event) {
            if ($event->start_date && $event->start_date->between($startOfMonth, $endOfMonth)) {
                $events->push([
                    'id' => 'event-start-' . $event->id, 'source' => 'event',
                    'title' => $event->name . ' (Mulai)', 'type' => 'event_start',
                    'date' => $event->start_date->format('Y-m-d'), 'time' => null,
                    'event_name' => $event->name, 'event_id' => $event->id,
                    'color' => '#10b981', 'icon' => '🎪', 'meta' => [],
                ]);
            }
            if ($event->end_date && $event->end_date->between($startOfMonth, $endOfMonth)) {
                $events->push([
                    'id' => 'event-end-' . $event->id, 'source' => 'event',
                    'title' => $event->name . ' (Selesai)', 'type' => 'event_end',
                    'date' => $event->end_date->format('Y-m-d'), 'time' => null,
                    'event_name' => $event->name, 'event_id' => $event->id,
                    'color' => '#f59e0b', 'icon' => '🏁', 'meta' => [],
                ]);
            }
        }

        // 3. Deadline Tugas Panitia
        $taskQuery = CommitteeTask::whereBetween('deadline', [$startOfMonth, $endOfMonth])
            ->whereNotIn('status', ['completed'])
            ->with('committee.event:id,name');
        if ($request->event_id) {
            $taskQuery->whereHas('committee', fn($q) => $q->where('event_id', $request->event_id));
        }

        foreach ($taskQuery->get() as $task) {
            $events->push([
                'id' => 'task-' . $task->id, 'source' => 'task',
                'title' => '📋 ' . $task->title, 'type' => 'task_deadline',
                'date' => $task->deadline->format('Y-m-d'), 'time' => null,
                'event_name' => $task->committee->event->name ?? null,
                'event_id'   => $task->committee->event_id ?? null,
                'color' => '#ef4444', 'icon' => '📋',
                'meta' => ['assignee' => $task->committee->name ?? '-', 'status' => $task->status],
            ]);
        }

        // 4. Jatuh Tempo Kontrak Vendor
        $contractQuery = VendorContract::whereBetween('due_date', [$startOfMonth, $endOfMonth])
            ->where('payment_status', '!=', 'paid')
            ->with('vendor.event:id,name');
        if ($request->event_id) {
            $contractQuery->whereHas('vendor', fn($q) => $q->where('event_id', $request->event_id));
        }

        foreach ($contractQuery->get() as $contract) {
            $events->push([
                'id' => 'contract-' . $contract->id, 'source' => 'contract',
                'title' => '💰 ' . $contract->title, 'type' => 'payment_due',
                'date' => $contract->due_date->format('Y-m-d'), 'time' => null,
                'event_name' => $contract->vendor->event->name ?? null,
                'event_id'   => $contract->vendor->event_id ?? null,
                'color' => '#f97316', 'icon' => '💰',
                'meta' => ['vendor' => $contract->vendor->name ?? '-', 'amount' => $contract->total_amount - $contract->paid_amount],
            ]);
        }

        // 5. Deadline Pengembalian Logistik
        $logisticsQuery = LogisticsItem::whereBetween('return_due_date', [$startOfMonth, $endOfMonth])
            ->where('status', '!=', 'returned')
            ->with('event:id,name');
        if ($request->event_id) $logisticsQuery->where('event_id', $request->event_id);

        foreach ($logisticsQuery->get() as $item) {
            $events->push([
                'id' => 'logistics-' . $item->id, 'source' => 'logistics',
                'title' => '📦 Kembalikan: ' . $item->item_name, 'type' => 'return_due',
                'date' => $item->return_due_date->format('Y-m-d'), 'time' => null,
                'event_name' => $item->event->name ?? null,
                'event_id'   => $item->event_id,
                'color' => '#8b5cf6', 'icon' => '📦',
                'meta' => ['quantity' => $item->quantity],
            ]);
        }

        // Group by date untuk memudahkan render kalender
        $grouped = $events->groupBy('date');

        return response()->json([
            'data' => [
                'events_by_date' => $grouped,
                'total_items'    => $events->count(),
            ]
        ]);
    }

    // Detail untuk 1 hari tertentu (saat klik tanggal di kalender)
    public function dayDetail(Request $request)
    {
        $request->validate([
            'date'     => 'required|date',
            'event_id' => 'nullable|exists:events,id',
        ]);

        $date = \Carbon\Carbon::parse($request->date);

        // Re-use logic calendar tapi untuk range 1 hari
        $monthData = $this->calendar(new Request([
            'month'    => $date->month,
            'year'     => $date->year,
            'event_id' => $request->event_id,
        ]));

        $allEvents = collect($monthData->getData(true)['data']['events_by_date']);
        $dayEvents = $allEvents->get($date->format('Y-m-d'), []);

        return response()->json(['data' => $dayEvents]);
    }
}