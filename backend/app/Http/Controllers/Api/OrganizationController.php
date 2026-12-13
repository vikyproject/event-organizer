<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    public function index()
    {
        $organizations = Organization::withCount('events')->get();

        return response()->json([
            'data' => $organizations
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'type'        => 'required|in:kampus,komunitas,eo,institusi',
            'description' => 'nullable|string',
            'email'       => 'nullable|email',
            'phone'       => 'nullable|string',
            'address'     => 'nullable|string',
        ]);

        $organization = Organization::create($validated);

        return response()->json([
            'message' => 'Organisasi berhasil dibuat',
            'data'    => $organization
        ], 201);
    }

    public function show(Organization $organization)
    {
        return response()->json([
            'data' => $organization->load('events')
        ]);
    }

    public function update(Request $request, Organization $organization)
    {
        $validated = $request->validate([
            'name'        => 'sometimes|string|max:255',
            'type'        => 'sometimes|in:kampus,komunitas,eo,institusi',
            'description' => 'nullable|string',
            'email'       => 'nullable|email',
            'phone'       => 'nullable|string',
            'address'     => 'nullable|string',
            'is_active'   => 'sometimes|boolean',
        ]);

        $organization->update($validated);

        return response()->json([
            'message' => 'Organisasi berhasil diupdate',
            'data'    => $organization
        ]);
    }

    public function destroy(Organization $organization)
    {
        $organization->delete();

        return response()->json([
            'message' => 'Organisasi berhasil dihapus'
        ]);
    }
}