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
        Schema::create('certificate_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['participant', 'committee']);
            $table->string('title'); // "Sertifikat Peserta", "Sertifikat Apresiasi Panitia"
            $table->text('body_text'); // template teks dengan placeholder {{name}}, {{event_name}}, dll
            $table->string('signer_name')->nullable();
            $table->string('signer_position')->nullable();
            $table->string('background_color')->default('#ffffff');
            $table->string('accent_color')->default('#6366f1');
            $table->string('logo_path')->nullable();
            $table->string('signature_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificate_templates');
    }
};
