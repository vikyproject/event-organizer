<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // AI Settings
            [
                'key'         => 'gemini_api_key',
                'value'       => env('GEMINI_API_KEY', ''),
                'type'        => 'string',
                'group'       => 'ai',
                'label'       => 'Gemini API Key',
                'description' => 'API Key untuk Gemini AI dari Google AI Studio',
            ],
            [
                'key'         => 'gemini_model',
                'value'       => env('GEMINI_MODEL', 'gemini-2.0-flash'),
                'type'        => 'string',
                'group'       => 'ai',
                'label'       => 'Gemini Model',
                'description' => 'Model Gemini yang digunakan untuk generate konten',
            ],
            [
                'key'         => 'ai_max_tokens',
                'value'       => '65536',
                'type'        => 'string',
                'group'       => 'ai',
                'label'       => 'Max Output Tokens',
                'description' => 'Maksimal token output dari AI',
            ],
            // General Settings
            [
                'key'         => 'app_name',
                'value'       => 'AI Event Organizer',
                'type'        => 'string',
                'group'       => 'general',
                'label'       => 'Nama Aplikasi',
                'description' => 'Nama aplikasi yang ditampilkan di seluruh sistem',
            ],
            [
                'key'         => 'app_description',
                'value'       => 'Platform manajemen event berbasis AI',
                'type'        => 'string',
                'group'       => 'general',
                'label'       => 'Deskripsi Aplikasi',
                'description' => 'Deskripsi singkat aplikasi',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }

        echo "✅ Default settings berhasil dibuat!\n";
    }
}