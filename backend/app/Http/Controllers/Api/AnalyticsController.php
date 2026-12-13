<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Transaction;
use App\Models\Tournament;
use App\Models\Team;
use App\Models\Organization;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    // Dashboard utama — semua statistik
    public function overview(Request $request)
    {
        $organizationId = $request->organization_id;

        $eventsQuery = Event::query();
        if ($organizationId) {
            $eventsQuery->where('organization_id', $organizationId);
        }

        $events     = $eventsQuery->get();
        $eventIds   = $events->pluck('id');

        // Event stats
        $totalEvents     = $events->count();
        $eventsByStatus  = $events->groupBy('status')->map->count();
        $eventsByCategory = $events->groupBy('category')->map->count();

        // Participant stats
        $totalParticipants = Participant::whereIn('event_id', $eventIds)->count();
        $attendedParticipants = Participant::whereIn('event_id', $eventIds)
            ->where('status', 'attended')->count();

        // Financial stats
        $totalIncome = Transaction::whereIn('event_id', $eventIds)
            ->where('type', 'income')
            ->where('status', 'completed')
            ->sum('amount');

        $totalExpense = Transaction::whereIn('event_id', $eventIds)
            ->where('type', 'expense')
            ->where('status', 'completed')
            ->sum('amount');

        // Tournament stats
        $totalTournaments = Tournament::whereIn('event_id', $eventIds)->count();
        $totalTeams       = Team::whereHas('tournament', function ($q) use ($eventIds) {
            $q->whereIn('event_id', $eventIds);
        })->count();

        // Events per bulan (12 bulan terakhir)
        $eventsPerMonth = Event::whereIn('id', $eventIds)
            ->selectRaw('MONTH(start_date) as month, YEAR(start_date) as year, COUNT(*) as total')
            ->groupBy('year', 'month')
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        // Participant per event (top 5)
        $participantsPerEvent = Participant::whereIn('event_id', $eventIds)
            ->selectRaw('event_id, COUNT(*) as total')
            ->groupBy('event_id')
            ->orderByDesc('total')
            ->limit(5)
            ->with('event:id,name')
            ->get();

        // Income vs Expense per bulan
        $financialPerMonth = Transaction::whereIn('event_id', $eventIds)
            ->where('status', 'completed')
            ->selectRaw('MONTH(date) as month, YEAR(date) as year, type, SUM(amount) as total')
            ->groupBy('year', 'month', 'type')
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        return response()->json([
            'data' => [
                'summary' => [
                    'total_events'        => $totalEvents,
                    'total_participants'  => $totalParticipants,
                    'attended_participants' => $attendedParticipants,
                    'attendance_rate'     => $totalParticipants > 0
                        ? round(($attendedParticipants / $totalParticipants) * 100, 1)
                        : 0,
                    'total_income'        => (float) $totalIncome,
                    'total_expense'       => (float) $totalExpense,
                    'balance'             => (float) ($totalIncome - $totalExpense),
                    'total_tournaments'   => $totalTournaments,
                    'total_teams'         => $totalTeams,
                ],
                'events_by_status'       => $eventsByStatus,
                'events_by_category'     => $eventsByCategory,
                'events_per_month'       => $eventsPerMonth,
                'participants_per_event' => $participantsPerEvent,
                'financial_per_month'    => $financialPerMonth,
            ]
        ]);
    }

    // Analytics per event
    public function eventDetail(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id'
        ]);

        $eventId = $request->event_id;
        $event   = Event::find($eventId);

        // Participant trend per hari
        $participantTrend = Participant::where('event_id', $eventId)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Check-in per jam
        $checkinPerHour = Participant::where('event_id', $eventId)
            ->whereNotNull('checked_in_at')
            ->selectRaw('HOUR(checked_in_at) as hour, COUNT(*) as total')
            ->groupBy('hour')
            ->orderBy('hour')
            ->get();

        // Financial breakdown
        $incomeByCategory = Transaction::where('event_id', $eventId)
            ->where('type', 'income')
            ->where('status', 'completed')
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->get();

        $expenseByCategory = Transaction::where('event_id', $eventId)
            ->where('type', 'expense')
            ->where('status', 'completed')
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->get();

        return response()->json([
            'data' => [
                'event'              => $event,
                'participant_trend'  => $participantTrend,
                'checkin_per_hour'   => $checkinPerHour,
                'income_by_category' => $incomeByCategory,
                'expense_by_category' => $expenseByCategory,
            ]
        ]);
    }
}