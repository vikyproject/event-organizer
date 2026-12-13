<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Models\VendorContract;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $vendors = Vendor::where('event_id', $request->event_id)
            ->with('contracts')
            ->withCount('logisticsItems')
            ->latest()
            ->get();

        return response()->json(['data' => $vendors]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id'       => 'required|exists:events,id',
            'name'           => 'required|string|max:255',
            'category'       => 'required|in:catering,sound_system,dekorasi,transportasi,percetakan,fotografi,venue,keamanan,lainnya',
            'contact_person' => 'nullable|string',
            'phone'          => 'nullable|string',
            'email'          => 'nullable|email',
            'address'        => 'nullable|string',
            'status'         => 'nullable|in:prospect,negotiating,confirmed,completed,cancelled',
            'notes'          => 'nullable|string',
        ]);

        $vendor = Vendor::create($validated);

        return response()->json(['message' => 'Vendor berhasil ditambahkan', 'data' => $vendor], 201);
    }

    public function update(Request $request, Vendor $vendor)
    {
        $validated = $request->validate([
            'name'           => 'sometimes|string|max:255',
            'category'       => 'sometimes|in:catering,sound_system,dekorasi,transportasi,percetakan,fotografi,venue,keamanan,lainnya',
            'contact_person' => 'nullable|string',
            'phone'          => 'nullable|string',
            'email'          => 'nullable|email',
            'address'        => 'nullable|string',
            'status'         => 'sometimes|in:prospect,negotiating,confirmed,completed,cancelled',
            'notes'          => 'nullable|string',
        ]);

        $vendor->update($validated);

        return response()->json(['message' => 'Vendor diupdate', 'data' => $vendor]);
    }

    public function destroy(Vendor $vendor)
    {
        $vendor->delete();
        return response()->json(['message' => 'Vendor dihapus']);
    }

    // === CONTRACTS ===

    public function storeContract(Request $request, Vendor $vendor)
    {
        $validated = $request->validate([
            'title'         => 'required|string|max:255',
            'total_amount'  => 'required|numeric|min:0',
            'paid_amount'   => 'nullable|numeric|min:0',
            'due_date'      => 'nullable|date',
            'service_date'  => 'nullable|date',
            'terms'         => 'nullable|string',
        ]);

        $validated['payment_status'] = $this->calculatePaymentStatus(
            $validated['total_amount'],
            $validated['paid_amount'] ?? 0
        );

        $contract = $vendor->contracts()->create($validated);

        return response()->json(['message' => 'Kontrak ditambahkan', 'data' => $contract], 201);
    }

    public function updateContract(Request $request, VendorContract $contract)
    {
        $validated = $request->validate([
            'title'        => 'sometimes|string|max:255',
            'total_amount' => 'sometimes|numeric|min:0',
            'paid_amount'  => 'sometimes|numeric|min:0',
            'due_date'     => 'nullable|date',
            'service_date' => 'nullable|date',
            'terms'        => 'nullable|string',
        ]);

        $contract->update($validated);

        $contract->update([
            'payment_status' => $this->calculatePaymentStatus($contract->total_amount, $contract->paid_amount),
        ]);

        return response()->json(['message' => 'Kontrak diupdate', 'data' => $contract]);
    }

    private function calculatePaymentStatus($total, $paid): string
    {
        if ($paid <= 0) return 'unpaid';
        if ($paid >= $total) return 'paid';
        return 'partial';
    }

    public function deleteContract(VendorContract $contract)
    {
        $contract->delete();
        return response()->json(['message' => 'Kontrak dihapus']);
    }

    public function uploadContractDocument(Request $request, VendorContract $contract)
    {
        $request->validate(['document' => 'required|file|mimes:pdf|max:10240']);

        $file     = $request->file('document');
        $fileName = 'contract_' . $contract->id . '_' . time() . '.pdf';
        $path     = $file->storeAs('vendor-contracts', $fileName, 'public');

        $contract->update(['document_path' => $path]);

        return response()->json(['message' => 'Dokumen kontrak diupload', 'data' => $contract]);
    }

    // Dashboard summary
    public function summary(Request $request)
    {
        $request->validate(['event_id' => 'required|exists:events,id']);

        $vendors   = Vendor::where('event_id', $request->event_id)->with('contracts')->get();
        $contracts = $vendors->pluck('contracts')->flatten();

        return response()->json([
            'data' => [
                'total_vendors'    => $vendors->count(),
                'confirmed_vendors'=> $vendors->where('status', 'confirmed')->count(),
                'total_contract_value' => $contracts->sum('total_amount'),
                'total_paid'       => $contracts->sum('paid_amount'),
                'total_outstanding'=> $contracts->sum('total_amount') - $contracts->sum('paid_amount'),
                'overdue_payments' => $contracts->filter(function ($c) {
                    return $c->payment_status !== 'paid' && $c->due_date && $c->due_date->isPast();
                })->count(),
                'by_category'      => $vendors->groupBy('category')->map->count(),
            ]
        ]);
    }
}