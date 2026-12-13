<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Event;
use App\Services\GeminiService;
use Illuminate\Http\Request;

class FinancialController extends Controller
{
    protected GeminiService $gemini;

    public function __construct(GeminiService $gemini)
    {
        $this->gemini = $gemini;
    }

    // List semua transaksi per event
    public function index(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id'
        ]);

        $transactions = Transaction::where('event_id', $request->event_id)
            ->orderBy('date', 'desc')
            ->get();

        return response()->json(['data' => $transactions]);
    }

    // Tambah transaksi
    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id'    => 'required|exists:events,id',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'type'        => 'required|in:income,expense',
            'category'    => 'required|string',
            'amount'      => 'required|numeric|min:0',
            'date'        => 'required|date',
            'status'      => 'nullable|in:planned,completed,cancelled',
        ]);

        $transaction = Transaction::create($validated);

        return response()->json([
            'message' => 'Transaksi berhasil ditambahkan',
            'data'    => $transaction
        ], 201);
    }

    // Update transaksi
    public function update(Request $request, Transaction $transaction)
    {
        $validated = $request->validate([
            'title'       => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'type'        => 'sometimes|in:income,expense',
            'category'    => 'sometimes|string',
            'amount'      => 'sometimes|numeric|min:0',
            'date'        => 'sometimes|date',
            'status'      => 'nullable|in:planned,completed,cancelled',
        ]);

        $transaction->update($validated);

        return response()->json([
            'message' => 'Transaksi berhasil diupdate',
            'data'    => $transaction
        ]);
    }

    // Hapus transaksi
    public function destroy(Transaction $transaction)
    {
        $transaction->delete();
        return response()->json(['message' => 'Transaksi berhasil dihapus']);
    }

    // Summary & cash flow
    public function summary(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id'
        ]);

        $eventId = $request->event_id;

        $totalIncome = Transaction::where('event_id', $eventId)
            ->where('type', 'income')
            ->where('status', 'completed')
            ->sum('amount');

        $totalExpense = Transaction::where('event_id', $eventId)
            ->where('type', 'expense')
            ->where('status', 'completed')
            ->sum('amount');

        $plannedExpense = Transaction::where('event_id', $eventId)
            ->where('type', 'expense')
            ->where('status', 'planned')
            ->sum('amount');

        $plannedIncome = Transaction::where('event_id', $eventId)
            ->where('type', 'income')
            ->where('status', 'planned')
            ->sum('amount');

        // Per kategori
        $byCategory = Transaction::where('event_id', $eventId)
            ->selectRaw('category, type, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('category', 'type')
            ->get();

        // Cash flow per tanggal
        $cashFlow = Transaction::where('event_id', $eventId)
            ->where('status', 'completed')
            ->selectRaw('date, type, SUM(amount) as total')
            ->groupBy('date', 'type')
            ->orderBy('date')
            ->get();

        return response()->json([
            'data' => [
                'total_income'    => (float) $totalIncome,
                'total_expense'   => (float) $totalExpense,
                'balance'         => (float) ($totalIncome - $totalExpense),
                'planned_expense' => (float) $plannedExpense,
                'planned_income'  => (float) $plannedIncome,
                'by_category'     => $byCategory,
                'cash_flow'       => $cashFlow,
            ]
        ]);
    }

    // AI Financial Analysis
    public function aiAnalysis(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id'
        ]);

        $event = Event::find($request->event_id);

        $transactions = Transaction::where('event_id', $request->event_id)->get();

        $totalIncome  = $transactions->where('type', 'income')->where('status', 'completed')->sum('amount');
        $totalExpense = $transactions->where('type', 'expense')->where('status', 'completed')->sum('amount');
        $planned      = $transactions->where('status', 'planned')->sum('amount');

        $transactionList = $transactions->map(fn($t) =>
            "[{$t->type}] {$t->title} - Rp " . number_format($t->amount) . " ({$t->status})"
        )->join("\n");

        $prompt = "
Kamu adalah analis keuangan event profesional.
Analisis keuangan event berikut dan berikan insight serta rekomendasi:

Event: {$event->name}
Total Pemasukan: Rp " . number_format($totalIncome) . "
Total Pengeluaran: Rp " . number_format($totalExpense) . "
Saldo: Rp " . number_format($totalIncome - $totalExpense) . "
Rencana Pengeluaran Belum Terealisasi: Rp " . number_format($planned) . "

Daftar Transaksi:
{$transactionList}

Berikan analisis dalam format markdown:

## 📊 Analisis Keuangan Event

### Ringkasan Kondisi Keuangan
[analisis kondisi keuangan saat ini]

### ⚠️ Potensi Risiko Keuangan
[identifikasi risiko]

### 💡 Rekomendasi Penghematan
[minimal 3 rekomendasi konkret]

### 📈 Proyeksi Akhir Event
[prediksi kondisi keuangan di akhir event]

### ✅ Action Items
[daftar tindakan yang harus segera dilakukan]
";

        try {
            $result = $this->gemini->generate($prompt);
            return response()->json(['success' => true, 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}