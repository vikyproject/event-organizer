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
            $table->string('custom_design_path')->nullable()->after('signature_path'); // file desain upload
            $table->json('text_positions')->nullable()->after('custom_design_path');   // koordinat X,Y tiap teks
            // contoh text_positions:
            // {
            //   "name":    {"x": 50, "y": 45, "size": 32, "color": "#1f2937", "align": "center"},
            //   "number":  {"x": 50, "y": 65, "size": 12, "color": "#6b7280", "align": "center"},
            //   "date":    {"x": 50, "y": 72, "size": 12, "color": "#6b7280", "align": "center"}
            // }
            // x,y dalam persen (%) dari ukuran desain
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
