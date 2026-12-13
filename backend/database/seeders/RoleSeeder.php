<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Buat semua role
        $roles = [
            'super_admin',
            'organization_admin',
            'event_manager',
            'committee',
            'participant',
            'sponsor',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        // Buat akun Super Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@eventorganizer.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password123'),
            ]
        );

        $admin->assignRole('super_admin');

        echo "✅ Roles dan Super Admin berhasil dibuat!\n";
        echo "📧 Email: admin@eventorganizer.com\n";
        echo "🔑 Password: password123\n";
    }
}