<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('roles')
            ->when($request->search, function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
            })
            ->latest()
            ->get();

        return response()->json(['data' => $users]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role'     => 'required|exists:roles,name',
        ]);

        $user = User::create([
            'name'      => $validated['name'],
            'email'     => $validated['email'],
            'password'  => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        $user->assignRole($validated['role']);

        return response()->json([
            'message' => 'User berhasil dibuat',
            'data'    => $user->load('roles')
        ], 201);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name'      => 'sometimes|string|max:255',
            'email'     => 'sometimes|email|unique:users,email,' . $user->id,
            'password'  => 'nullable|string|min:8',
            'role'      => 'sometimes|exists:roles,name',
            'is_active' => 'sometimes|boolean',
        ]);

        $user->update([
            'name'      => $validated['name']      ?? $user->name,
            'email'     => $validated['email']     ?? $user->email,
            'is_active' => $validated['is_active'] ?? $user->is_active,
            ...( isset($validated['password'])
                ? ['password' => Hash::make($validated['password'])]
                : []
            ),
        ]);

        if (isset($validated['role'])) {
            $user->syncRoles([$validated['role']]);
        }

        return response()->json([
            'message' => 'User berhasil diupdate',
            'data'    => $user->load('roles')
        ]);
    }

    public function destroy(User $user)
    {
        // Jangan hapus super admin
        if ($user->hasRole('super_admin')) {
            return response()->json([
                'message' => 'Super admin tidak bisa dihapus'
            ], 422);
        }

        $user->delete();

        return response()->json(['message' => 'User berhasil dihapus']);
    }

    public function roles()
    {
        $roles = Role::all(['id', 'name']);
        return response()->json(['data' => $roles]);
    }
}