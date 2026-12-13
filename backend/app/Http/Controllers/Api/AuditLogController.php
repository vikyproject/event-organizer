<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user:id,name,email')
            ->when($request->user_id, fn($q) => $q->where('user_id', $request->user_id))
            ->when($request->action, fn($q) => $q->where('action', $request->action))
            ->when($request->model_type, fn($q) => $q->where('model_type', $request->model_type))
            ->when($request->date_from, fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->when($request->search, function ($q) use ($request) {
                $q->where('description', 'like', '%' . $request->search . '%');
            })
            ->latest()
            ->paginate($request->per_page ?? 30);

        return response()->json($logs);
    }

    public function stats()
    {
        $stats = [
            'total_logs'      => AuditLog::count(),
            'today_logs'      => AuditLog::whereDate('created_at', today())->count(),
            'by_action'       => AuditLog::selectRaw('action, COUNT(*) as total')
                                    ->groupBy('action')->pluck('total', 'action'),
            'most_active_users' => AuditLog::selectRaw('user_name, COUNT(*) as total')
                                    ->whereNotNull('user_name')
                                    ->groupBy('user_name')
                                    ->orderByDesc('total')
                                    ->limit(5)
                                    ->get(),
            'model_types'     => AuditLog::whereNotNull('model_type')
                                    ->distinct()->pluck('model_type'),
        ];

        return response()->json(['data' => $stats]);
    }

    public function show(AuditLog $auditLog)
    {
        $newValues = $auditLog->new_values;
        $oldValues = $auditLog->old_values;

        if ($newValues && isset($newValues['event_id'])) {
            if ($event = \App\Models\Event::find($newValues['event_id'])) {
                $newValues['event_id'] = $event->name;
            }
        }

        if ($oldValues && isset($oldValues['event_id'])) {
            if ($event = \App\Models\Event::find($oldValues['event_id'])) {
                $oldValues['event_id'] = $event->name;
            }
        }

        $auditLog->new_values = $newValues;
        $auditLog->old_values = $oldValues;

        return response()->json(['data' => $auditLog]);
    }
}