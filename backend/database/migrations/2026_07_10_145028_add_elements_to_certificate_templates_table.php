<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('certificate_templates', function (Blueprint $table) {
            // Ganti text_positions yang fixed jadi elements yang fleksibel
            $table->json('elements')->nullable()->after('text_positions');
            // Contoh elements:
            // [
            //   { "id": "name", "type": "text", "label": "Nama Penerima",
            //     "value": "{{name}}", "x": 50, "y": 45, "size": 32,
            //     "color": "#1f2937", "align": "center", "bold": true },
            //   { "id": "ttd_ketua", "type": "image", "label": "TTD Ketua",
            //     "image_path": "signatures/ttd_ketua.png",
            //     "x": 25, "y": 75, "width": 15, "height": 8 },
            //   { "id": "nama_ketua", "type": "text", "label": "Nama Ketua",
            //     "value": "Budi Santoso", "x": 25, "y": 85, "size": 12,
            //     "color": "#1f2937", "align": "center" }
            // ]
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('certificate_templates', function (Blueprint $table) {
            //
        });
    }
};
