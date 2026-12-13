<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    // Get semua settings per group
    public function index(Request $request)
    {
        $settings = Setting::when($request->group, function ($q) use ($request) {
                $q->where('group', $request->group);
            })
            ->get()
            ->map(function ($s) {
                // Sembunyikan API key kecuali 4 karakter terakhir
                if ($s->key === 'gemini_api_key' && strlen($s->value) > 4) {
                    $s->masked_value = str_repeat('*', strlen($s->value) - 4)
                        . substr($s->value, -4);
                }
                return $s;
            });

        return response()->json(['data' => $settings]);
    }

    // Update settings
    public function update(Request $request)
    {
        $request->validate([
            'settings'       => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'nullable|string',
        ]);

        foreach ($request->settings as $item) {
            Setting::set($item['key'], $item['value']);
        }

        // Reload config kalau ada perubahan AI settings
        $aiKeys = ['gemini_api_key', 'gemini_model', 'ai_max_tokens'];
        $hasAiChanges = collect($request->settings)
            ->pluck('key')
            ->intersect($aiKeys)
            ->isNotEmpty();

        return response()->json([
            'message'        => 'Settings berhasil disimpan',
            'reload_required' => $hasAiChanges,
        ]);
    }
}